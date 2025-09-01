<?php
require_once 'common/config.php';

$page_title = 'Home';

// Fetch featured categories
$categories_sql = "SELECT * FROM categories ORDER BY name LIMIT 10";
$categories_result = $conn->query($categories_sql);

// Fetch featured products
$products_sql = "SELECT p.*, c.name as category_name 
                 FROM products p 
                 LEFT JOIN categories c ON p.cat_id = c.id 
                 WHERE p.stock > 0 
                 ORDER BY p.created_at DESC 
                 LIMIT 12";
$products_result = $conn->query($products_sql);
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-8 px-4">
        <div class="container mx-auto">
            <div class="flex flex-col items-center text-center">
                <h1 class="text-3xl font-bold mb-4">Welcome to KHAN MARKET</h1>
                <p class="text-lg mb-6">Shop the best products at amazing prices</p>
                <a href="product.php" class="bg-white text-blue-600 px-6 py-3 rounded-full font-medium shadow-lg hover:bg-gray-100 transition">
                    Shop Now
                </a>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="py-8 px-4">
        <div class="container mx-auto">
            <h2 class="text-2xl font-bold mb-6">Categories</h2>
            
            <div class="flex overflow-x-auto hide-scrollbar space-x-4 pb-4">
                <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                    <?php while ($category = $categories_result->fetch_assoc()): ?>
                    <a href="product.php?category=<?php echo $category['id']; ?>" class="flex-shrink-0 w-24 flex flex-col items-center">
                        <div class="w-16 h-16 bg-white rounded-full shadow-md flex items-center justify-center mb-2">
                            <?php if ($category['image']): ?>
                            <img src="assets/uploads/categories/<?php echo $category['image']; ?>" alt="<?php echo $category['name']; ?>" class="w-10 h-10 object-cover rounded-full">
                            <?php else: ?>
                            <i class="fas fa-tag text-blue-600 text-xl"></i>
                            <?php endif; ?>
                        </div>
                        <span class="text-sm text-center text-gray-700"><?php echo $category['name']; ?></span>
                    </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-gray-500">No categories found.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-8 px-4">
        <div class="container mx-auto">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Featured Products</h2>
                <a href="product.php" class="text-blue-600 font-medium">View All</a>
            </div>
            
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
                    <p class="text-gray-500 col-span-full text-center py-8">No products found.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<script>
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

function updateCartCount(count) {
    // Update all cart count elements
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(element => {
        element.textContent = count;
    });
    
    // Show/hide badge based on count
    const cartBadges = document.querySelectorAll('.cart-badge');
    cartBadges.forEach(badge => {
        if (count > 0) {
            badge.classList.remove('hidden');
            badge.textContent = count;
        } else {
            badge.classList.add('hidden');
        }
    });
    
    // Update session variable
    <?php $_SESSION['cart_count'] = 0; ?> // This will be updated by the AJAX call
}
</script>

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>