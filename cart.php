<?php
require_once 'common/config.php';
require_user_login();

$page_title = 'Shopping Cart';

// Fetch cart items
$stmt = $conn->prepare("SELECT c.*, p.name, p.image, p.stock as available_stock 
                       FROM cart c 
                       JOIN products p ON c.product_id = p.id 
                       WHERE c.user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cart_result = $stmt->get_result();

$cart_items = [];
$cart_total = 0;

if ($cart_result && $cart_result->num_rows > 0) {
    while ($item = $cart_result->fetch_assoc()) {
        $cart_items[] = $item;
        $cart_total += $item['price'] * $item['quantity'];
    }
}
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">Shopping Cart</h1>
        
        <?php if (count($cart_items) > 0): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="divide-y">
                <?php foreach ($cart_items as $item): ?>
                <div class="p-4 flex items-center" id="cart-item-<?php echo $item['product_id']; ?>">
                    <div class="flex-shrink-0 w-16 h-16 bg-gray-200 rounded overflow-hidden">
                        <?php if ($item['image']): ?>
                        <img src="assets/uploads/products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center">
                            <i class="fas fa-image text-gray-400"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="ml-4 flex-1">
                        <h3 class="font-medium text-gray-800"><?php echo $item['name']; ?></h3>
                        <p class="text-blue-600 font-bold"><?php echo format_price($item['price']); ?></p>
                    </div>
                    
                    <div class="flex items-center space-x-2">
                        <button onclick="updateCartItem(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] - 1; ?>)" 
                                class="w-8 h-8 flex items-center justify-center border rounded-lg text-gray-600">
                            <i class="fas fa-minus"></i>
                        </button>
                        
                        <span id="quantity-<?php echo $item['product_id']; ?>" class="w-10 text-center">
                            <?php echo $item['quantity']; ?>
                        </span>
                        
                        <button onclick="updateCartItem(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] + 1; ?>)" 
                                class="w-8 h-8 flex items-center justify-center border rounded-lg text-gray-600"
                                <?php echo ($item['quantity'] >= $item['available_stock'] + $item['quantity']) ? 'disabled' : ''; ?>>
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    
                    <div class="ml-4">
                        <p class="text-lg font-bold text-blue-600" id="total-<?php echo $item['product_id']; ?>">
                            <?php echo format_price($item['price'] * $item['quantity']); ?>
                        </p>
                    </div>
                    
                    <button onclick="updateCartItem(<?php echo $item['product_id']; ?>, 0)" 
                            class="ml-4 text-red-600 hover:text-red-800">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <span class="text-lg font-medium">Total:</span>
                <span class="text-2xl font-bold text-blue-600" id="cart-total"><?php echo format_price($cart_total); ?></span>
            </div>
            
            <div class="flex space-x-4">
                <button onclick="clearCart()" class="flex-1 bg-gray-200 text-gray-800 py-3 rounded-lg font-medium hover:bg-gray-300 transition">
                    Clear Cart
                </button>
                
                <a href="checkout.php" class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition text-center">
                    Proceed to Checkout
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-lg shadow-md p-8 text-center">
            <i class="fas fa-shopping-cart text-4xl text-gray-400 mb-4"></i>
            <h2 class="text-xl font-medium text-gray-600 mb-2">Your cart is empty</h2>
            <p class="text-gray-500 mb-6">Add some products to your cart to continue shopping</p>
            <a href="product.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                Continue Shopping
            </a>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
function updateCartItem(productId, quantity) {
    makeAjaxRequest('cart_ajax.php', 'POST', {
        action: 'update',
        product_id: productId,
        quantity: quantity
    }, function(response) {
        if (response.success) {
            // Update cart count
            if (response.cart_count !== undefined) {
                updateCartCount(response.cart_count);
            }
            
            if (quantity === 0) {
                // Remove item from DOM
                document.getElementById('cart-item-' + productId).remove();
                
                // Update total
                if (response.cart_total !== undefined) {
                    document.getElementById('cart-total').textContent = '৳' + response.cart_total.toFixed(2);
                }
                
                // If cart is empty, reload page
                if (response.cart_count === 0) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            } else {
                // Update quantity display
                document.getElementById('quantity-' + productId).textContent = quantity;
                
                // Update item total
                const price = parseFloat(document.getElementById('total-' + productId).textContent.replace('৳', ''));
                const unitPrice = price / (quantity - 1); // Get unit price
                document.getElementById('total-' + productId).textContent = '৳' + (unitPrice * quantity).toFixed(2);
                
                // Update cart total
                if (response.cart_total !== undefined) {
                    document.getElementById('cart-total').textContent = '৳' + response.cart_total.toFixed(2);
                }
            }
            
            showNotification('Cart updated');
        } else {
            showNotification(response.message, 'error');
        }
    });
}

function clearCart() {
    if (!confirm('Are you sure you want to clear your cart?')) {
        return;
    }
    
    makeAjaxRequest('cart_ajax.php', 'POST', {
        action: 'clear'
    }, function(response) {
        if (response.success) {
            // Update cart count
            if (response.cart_count !== undefined) {
                updateCartCount(response.cart_count);
            }
            
            // Reload page
            window.location.reload();
        } else {
            showNotification(response.message, 'error');
        }
    });
}
</script>

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>