<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Manage Products';

// Handle form actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$success = '';
$error = '';

// Add/Edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $cat_id = intval($_POST['cat_id']);
    $current_image = isset($_POST['current_image']) ? $_POST['current_image'] : '';
    
    // Validate inputs
    if (empty($name) || empty($description) || $price <= 0 || $stock < 0 || $cat_id <= 0) {
        $error = 'Please fill in all fields with valid values';
    } else {
        // Handle image upload
        $image_name = $current_image;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($ext, $allowed_ext)) {
                $image_name = uniqid() . '.' . $ext;
                $target_path = '../../assets/uploads/products/' . $image_name;
                
                if (!move_uploaded_file($file['tmp_name'], $target_path)) {
                    $error = 'Failed to upload image';
                }
            } else {
                $error = 'Invalid image format. Allowed: JPG, PNG, GIF';
            }
        }
        
        if (empty($error)) {
            if ($action === 'edit' && $id > 0) {
                // Update product
                if (!empty($image_name)) {
                    $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, cat_id = ?, image = ? WHERE id = ?");
                    $stmt->bind_param("ssdiisi", $name, $description, $price, $stock, $cat_id, $image_name, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, cat_id = ? WHERE id = ?");
                    $stmt->bind_param("ssdiii", $name, $description, $price, $stock, $cat_id, $id);
                }
            } else {
                // Add new product
                $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, cat_id, image) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssdiis", $name, $description, $price, $stock, $cat_id, $image_name);
            }
            
            if ($stmt->execute()) {
                $success = $action === 'edit' ? 'Product updated successfully' : 'Product added successfully';
                // Redirect to avoid form resubmission
                header("Location: product.php?success=" . urlencode($success));
                exit();
            } else {
                $error = 'Failed to save product';
            }
        }
    }
}

// Delete product
if ($action === 'delete' && $id > 0) {
    // Get product image to delete
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    
    // Delete product
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Delete image file
        if (!empty($product['image'])) {
            $image_path = '../../assets/uploads/products/' . $product['image'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        
        $success = 'Product deleted successfully';
        // Redirect to avoid duplicate deletion
        header("Location: product.php?success=" . urlencode($success));
        exit();
    } else {
        $error = 'Failed to delete product';
    }
}

// Get product for editing
$edit_product = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_product = $result->fetch_assoc();
    
    if (!$edit_product) {
        $error = 'Product not found';
        $action = '';
    }
}

// Get success message from redirect
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all categories for dropdown
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories_result = $stmt->get_result();

// Fetch all products
$stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.cat_id = c.id 
                       ORDER BY p.created_at DESC");
$stmt->execute();
$products_result = $stmt->get_result();
?>
<?php include 'common/header.php'; ?>
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Manage Products</h1>
            <button onclick="toggleForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <?php echo $action === 'edit' ? 'Cancel Edit' : 'Add Product'; ?>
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
        
        <!-- Product Form -->
        <div id="product-form" class="bg-white rounded-lg shadow-md p-6 mb-8 <?php echo ($action === 'edit' || $action === 'add') ? '' : 'hidden'; ?>">
            <h2 class="text-lg font-bold mb-4">
                <?php echo $action === 'edit' ? 'Edit Product' : 'Add New Product'; ?>
            </h2>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if ($action === 'edit'): ?>
                <input type="hidden" name="current_image" value="<?php echo $edit_product['image']; ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <div class="mb-4">
                            <label for="name" class="block text-gray-700 mb-2">Product Name</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?php echo $edit_product['name'] ?? ''; ?>"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="mb-4">
                            <label for="description" class="block text-gray-700 mb-2">Description</label>
                            <textarea id="description" name="description" required rows="4"
                                      class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo $edit_product['description'] ?? ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div>
                        <div class="mb-4">
                            <label for="price" class="block text-gray-700 mb-2">Price (৳)</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" required 
                                   value="<?php echo $edit_product['price'] ?? ''; ?>"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="mb-4">
                            <label for="stock" class="block text-gray-700 mb-2">Stock Quantity</label>
                            <input type="number" id="stock" name="stock" min="0" required 
                                   value="<?php echo $edit_product['stock'] ?? ''; ?>"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="mb-4">
                            <label for="cat_id" class="block text-gray-700 mb-2">Category</label>
                            <select id="cat_id" name="cat_id" required 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Select Category</option>
                                <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                                    <?php while ($category = $categories_result->fetch_assoc()): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo (isset($edit_product['cat_id']) && $edit_product['cat_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo $category['name']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="image" class="block text-gray-700 mb-2">Product Image</label>
                            <input type="file" id="image" name="image" accept="image/*"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            
                            <?php if ($action === 'edit' && !empty($edit_product['image'])): ?>
                            <div class="mt-2">
                                <p class="text-sm text-gray-600 mb-1">Current Image:</p>
                                <img src="../../assets/uploads/products/<?php echo $edit_product['image']; ?>" 
                                     alt="<?php echo $edit_product['name']; ?>" 
                                     class="w-20 h-20 object-cover rounded-lg">
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <?php echo $action === 'edit' ? 'Update Product' : 'Add Product'; ?>
                </button>
            </form>
        </div>
        
        <!-- Products List -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if ($products_result && $products_result->num_rows > 0): ?>
                            <?php while ($product = $products_result->fetch_assoc()): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!empty($product['image'])): ?>
                                    <img src="../../assets/uploads/products/<?php echo $product['image']; ?>" 
                                         alt="<?php echo $product['name']; ?>" 
                                         class="w-10 h-10 object-cover rounded-lg">
                                    <?php else: ?>
                                    <div class="w-10 h-10 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-box text-gray-400"></i>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo $product['name']; ?></div>
                                    <div class="text-sm text-gray-600 truncate max-w-xs"><?php echo substr($product['description'], 0, 50); ?>...</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php echo $product['category_name']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                    ৳<?php echo number_format($product['price'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm <?php echo $product['stock'] > 10 ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo $product['stock']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="product.php?action=edit&id=<?php echo $product['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">Edit</a>
                                    <a href="#" onclick="confirmDelete(<?php echo $product['id']; ?>)" class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No products found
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
    const form = document.getElementById('product-form');
    form.classList.toggle('hidden');
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this product?')) {
        window.location.href = 'product.php?action=delete&id=' + id;
    }
}
</script>

<?php include 'common/bottom.php'; ?>