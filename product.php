<?php
require_once 'common/config.php';

$page_title = 'Products';

// Get filters
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'newest';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.cat_id = c.id 
        WHERE p.stock > 0";
$params = [];
$types = "";

if ($category_id > 0) {
    $sql .= " AND p.cat_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

if ($min_price > 0) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if ($max_price > 0) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

// Add sorting
switch ($sort_by) {
    case 'price_low':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $sql .= " ORDER BY p.name ASC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Prepare and execute statement
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products_result = $stmt->get_result();

// Get categories for filter
$categories_sql = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_sql);
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-6">
        <!-- Filters -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                <h2 class="text-xl font-bold">Filters</h2>
                
                <div class="flex flex-wrap gap-3">
                    <!-- Category Filter -->
                    <select id="category-filter" class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="0">All Categories</option>
                        <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo $category['name']; ?>
                            </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    
                    <!-- Price Filter -->
                    <div class="flex items-center space-x-2">
                        <input type="number" id="min-price" placeholder="Min" value="<?php echo $min_price > 0 ? $min_price : ''; ?>" 
                               class="w-20 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <span>-</span>
                        <input type="number" id="max-price" placeholder="Max" value="<?php echo $max_price > 0 ? $max_price : ''; ?>" 
                               class="w-20 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <!-- Sort Filter -->
                    <select id="sort-filter" class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name" <?php echo $sort_by == 'name' ? 'selected' : ''; ?>>Name: A to Z</option>
                    </select>
                    
                    <!-- Search -->
                    <input type="text" id="search-input" placeholder="Search products..." value="<?php echo $search; ?>" 
                           class="border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    
                    <!-- Apply Filters Button -->
                    <button onclick="applyFilters()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        Apply
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <?php if ($products_result && $products_result->num_rows > 0): ?>
                <?php while ($product = $products_result->fetch_assoc()): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden transition-transform hover:scale-105">
                    <a href="product_detail.php?id=<?php echo $product['id']; ?>">
                        <div class="h-40 bg-gray-200 overflow-hidden">
                            <?php if ($product['image']): ?>
                            <img src="assets/uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="fas fa-image text-gray-400 text-4xl"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3">
                            <h3 class="font-medium text-gray-800 mb-1 truncate"><?php echo $product['name']; ?></h3>
                            <p class="text-blue-600 font-bold"><?php echo format_price($product['price']); ?></p>
                            <div class="flex justify-between items-center mt-2">
                                <span class="text-xs text-gray-500"><?php echo $product['stock']; ?> in stock</span>
                                <button onclick="addToCart(<?php echo $product['id']; ?>, 1)" class="text-white bg-blue-600 p-2 rounded-full hover:bg-blue-700">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-12">
                    <i class="fas fa-search text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-xl font-medium text-gray-600">No products found</h3>
                    <p class="text-gray-500 mt-2">Try adjusting your filters or search term</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function applyFilters() {
    const category = document.getElementById('category-filter').value;
    const minPrice = document.getElementById('min-price').value;
    const maxPrice = document.getElementById('max-price').value;
    const sortBy = document.getElementById('sort-filter').value;
    const search = document.getElementById('search-input').value;
    
    let url = 'product.php?';
    
    if (category > 0) url += `category=${category}&`;
    if (minPrice) url += `min_price=${minPrice}&`;
    if (maxPrice) url += `max_price=${maxPrice}&`;
    if (sortBy) url += `sort_by=${sortBy}&`;
    if (search) url += `search=${encodeURIComponent(search)}&`;
    
    // Remove trailing & or ?
    if (url.endsWith('&') || url.endsWith('?')) {
        url = url.slice(0, -1);
    }
    
    window.location.href = url;
}

function addToCart(productId, quantity) {
    event.preventDefault();
    event.stopPropagation();
    
    <?php if (!is_user_logged_in()): ?>
    window.location.href = 'login.php';
    return;
    <?php endif; ?>
    
    makeAjaxRequest('cart_ajax.php', 'POST', {
        action: 'add',
        product_id: productId,
        quantity: quantity
    }, function(response) {
        if (response.success) {
            // Update cart count
            if (response.cart_count !== undefined) {
                updateCartCount(response.cart_count);
            }
            showNotification('Product added to cart');
        } else {
            showNotification(response.message, 'error');
        }
    });
}
</script>

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>