<?php
require_once 'common/config.php';

// Check if product ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: product.php");
    exit();
}

$product_id = intval($_GET['id']);

// Fetch product details
$stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.cat_id = c.id 
                       WHERE p.id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();

if ($product_result->num_rows === 0) {
    header("Location: product.php");
    exit();
}

$product = $product_result->fetch_assoc();
$page_title = $product['name'];

// Fetch related products (same category)
$related_stmt = $conn->prepare("SELECT * FROM products 
                               WHERE cat_id = ? AND id != ? AND stock > 0 
                               ORDER BY RAND() LIMIT 4");
$related_stmt->bind_param("ii", $product['cat_id'], $product_id);
$related_stmt->execute();
$related_products = $related_stmt->get_result();
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-6">
        <!-- Product Details -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-8">
            <div class="md:flex">
                <!-- Product Image -->
                <div class="md:w-1/2">
                    <div class="h-64 md:h-96 bg-gray-200 overflow-hidden">
                        <?php if ($product['image']): ?>
                        <img src="assets/uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center">
                            <i class="fas fa-image text-gray-400 text-6xl"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Product Info -->
                <div class="md:w-1/2 p-6">
                    <div class="mb-4">
                        <span class="text-sm text-blue-600 bg-blue-100 px-2 py-1 rounded"><?php echo $product['category_name']; ?></span>
                    </div>
                    
                    <h1 class="text-2xl font-bold text-gray-800 mb-3"><?php echo $product['name']; ?></h1>
                    
                    <div class="flex items-center mb-4">
                        <span class="text-3xl font-bold text-blue-600"><?php echo format_price($product['price']); ?></span>
                        <?php if ($product['stock'] > 0): ?>
                        <span class="ml-4 text-sm text-green-600 bg-green-100 px-2 py-1 rounded">In Stock</span>
                        <?php else: ?>
                        <span class="ml-4 text-sm text-red-600 bg-red-100 px-2 py-1 rounded">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-6">
                        <p class="text-gray-600"><?php echo nl2br($product['description']); ?></p>
                    </div>
                    
                    <?php if ($product['stock'] > 0): ?>
                    <div class="flex items-center space-x-4 mb-6">
                        <div class="flex items-center border rounded-lg">
                            <button onclick="updateQuantity(-1)" class="px-3 py-2 text-gray-600">-</button>
                            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                   class="w-12 text-center border-0 focus:ring-0">
                            <button onclick="updateQuantity(1)" class="px-3 py-2 text-gray-600">+</button>
                        </div>
                        
                        <button onclick="addToCart(<?php echo $product['id']; ?>)" 
                                class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg font-medium hover:bg-blue-700 transition">
                            Add to Cart
                        </button>
                    </div>
                    <?php endif; ?>
                    
                    <div class="border-t pt-4">
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-box-open mr-2"></i>
                            <span><?php echo $product['stock']; ?> units available</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if ($related_products && $related_products->num_rows > 0): ?>
        <div class="mb-8">
            <h2 class="text-2xl font-bold mb-6">Related Products</h2>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <?php while ($related = $related_products->fetch_assoc()): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden transition-transform hover:scale-105">
                    <a href="product_detail.php?id=<?php echo $related['id']; ?>">
                        <div class="h-40 bg-gray-200 overflow-hidden">
                            <?php if ($related['image']): ?>
                            <img src="assets/uploads/products/<?php echo $related['image']; ?>" alt="<?php echo $related['name']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="fas fa-image text-gray-400 text-4xl"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3">
                            <h3 class="font-medium text-gray-800 mb-1 truncate"><?php echo $related['name']; ?></h3>
                            <p class="text-blue-600 font-bold"><?php echo format_price($related['price']); ?></p>
                        </div>
                    </a>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
function updateQuantity(change) {
    const quantityInput = document.getElementById('quantity');
    let quantity = parseInt(quantityInput.value);
    const maxStock = <?php echo $product['stock']; ?>;
    
    quantity += change;
    
    if (quantity < 1) quantity = 1;
    if (quantity > maxStock) quantity = maxStock;
    
    quantityInput.value = quantity;
}

function addToCart(productId) {
    const quantity = parseInt(document.getElementById('quantity').value);
    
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