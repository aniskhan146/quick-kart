<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Manage Categories';

// Handle form actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$success = '';
$error = '';

// Add/Edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $current_image = isset($_POST['current_image']) ? $_POST['current_image'] : '';
    
    // Validate inputs
    if (empty($name)) {
        $error = 'Category name is required';
    } else {
        // Handle image upload
        $image_name = $current_image;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($ext, $allowed_ext)) {
                $image_name = uniqid() . '.' . $ext;
                $target_path = '../../assets/uploads/categories/' . $image_name;
                
                if (!move_uploaded_file($file['tmp_name'], $target_path)) {
                    $error = 'Failed to upload image';
                }
            } else {
                $error = 'Invalid image format. Allowed: JPG, PNG, GIF';
            }
        }
        
        if (empty($error)) {
            if ($action === 'edit' && $id > 0) {
                // Update category
                $stmt = $conn->prepare("UPDATE categories SET name = ?, image = ? WHERE id = ?");
                $stmt->bind_param("ssi", $name, $image_name, $id);
            } else {
                // Add new category
                $stmt = $conn->prepare("INSERT INTO categories (name, image) VALUES (?, ?)");
                $stmt->bind_param("ss", $name, $image_name);
            }
            
            if ($stmt->execute()) {
                $success = $action === 'edit' ? 'Category updated successfully' : 'Category added successfully';
                // Redirect to avoid form resubmission
                header("Location: category.php?success=" . urlencode($success));
                exit();
            } else {
                $error = 'Failed to save category';
            }
        }
    }
}

// Delete category
if ($action === 'delete' && $id > 0) {
    // Check if category has products
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE cat_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_count = $result->fetch_assoc()['count'];
    
    if ($product_count > 0) {
        $error = 'Cannot delete category with products';
    } else {
        // Get category image to delete
        $stmt = $conn->prepare("SELECT image FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $category = $result->fetch_assoc();
        
        // Delete category
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Delete image file
            if (!empty($category['image'])) {
                $image_path = '../../assets/uploads/categories/' . $category['image'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            
            $success = 'Category deleted successfully';
            // Redirect to avoid duplicate deletion
            header("Location: category.php?success=" . urlencode($success));
            exit();
        } else {
            $error = 'Failed to delete category';
        }
    }
}

// Get category for editing
$edit_category = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_category = $result->fetch_assoc();
    
    if (!$edit_category) {
        $error = 'Category not found';
        $action = '';
    }
}

// Get success message from redirect
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all categories
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories_result = $stmt->get_result();
?>
<?php include 'common/header.php'; ?>
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Manage Categories</h1>
            <button onclick="toggleForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <?php echo $action === 'edit' ? 'Cancel Edit' : 'Add Category'; ?>
            </button>
        </div>
        
        <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded-lg mb-6">
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- Category Form -->
        <div id="category-form" class="bg-white rounded-lg shadow-md p-6 mb-8 <?php echo ($action === 'edit' || $action === 'add') ? '' : 'hidden'; ?>">
            <h2 class="text-lg font-bold mb-4">
                <?php echo $action === 'edit' ? 'Edit Category' : 'Add New Category'; ?>
            </h2>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if ($action === 'edit'): ?>
                <input type="hidden" name="current_image" value="<?php echo $edit_category['image']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label for="name" class="block text-gray-700 mb-2">Category Name</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo $edit_category['name'] ?? ''; ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label for="image" class="block text-gray-700 mb-2">Category Image</label>
                    <input type="file" id="image" name="image" accept="image/*"
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    
                    <?php if ($action === 'edit' && !empty($edit_category['image'])): ?>
                    <div class="mt-2">
                        <p class="text-sm text-gray-600 mb-1">Current Image:</p>
                        <img src="../../assets/uploads/categories/<?php echo $edit_category['image']; ?>" 
                             alt="<?php echo $edit_category['name']; ?>" 
                             class="w-20 h-20 object-cover rounded-lg">
                    </div>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <?php echo $action === 'edit' ? 'Update Category' : 'Add Category'; ?>
                </button>
            </form>
        </div>
        
        <!-- Categories List -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Products</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!empty($category['image'])): ?>
                                    <img src="../../assets/uploads/categories/<?php echo $category['image']; ?>" 
                                         alt="<?php echo $category['name']; ?>" 
                                         class="w-10 h-10 object-cover rounded-lg">
                                    <?php else: ?>
                                    <div class="w-10 h-10 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-tag text-gray-400"></i>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo $category['name']; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE cat_id = ?");
                                    $stmt->bind_param("i", $category['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $product_count = $result->fetch_assoc()['count'];
                                    ?>
                                    <span class="text-sm text-gray-600"><?php echo $product_count; ?> products</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="category.php?action=edit&id=<?php echo $category['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">Edit</a>
                                    <a href="#" onclick="confirmDelete(<?php echo $category['id']; ?>)" class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No categories found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
function toggleForm() {
    const form = document.getElementById('category-form');
    form.classList.toggle('hidden');
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this category?')) {
        window.location.href = 'category.php?action=delete&id=' + id;
    }
}
</script>

<?php include 'common/bottom.php'; ?>