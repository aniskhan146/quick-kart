<?php
require_once 'common/config.php';
require_user_login();

$page_title = 'Checkout';

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch cart items
$stmt = $conn->prepare("SELECT c.*, p.name, p.image 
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

// Process checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $phone = sanitize_input($_POST['phone']);
    $address = sanitize_input($_POST['address']);
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Valid phone number is required';
    }
    
    if (empty($address)) {
        $errors[] = 'Address is required';
    }
    
    if (count($cart_items) === 0) {
        $errors[] = 'Cart is empty';
    }
    
    if (count($errors) === 0) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create order
            $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')");
            $stmt->bind_param("id", $_SESSION['user_id'], $cart_total);
            $stmt->execute();
            
            $order_id = $conn->insert_id;
            
            // Create order items
            foreach ($cart_items as $item) {
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $stmt->execute();
            }
            
            // Clear cart
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            
            // Update session
            $_SESSION['cart_count'] = 0;
            
            // Commit transaction
            $conn->commit();
            
            // Redirect to order page
            header("Location: order.php?order_id=" . $order_id);
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = 'Checkout failed: ' . $e->getMessage();
        }
    }
}
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">Checkout</h1>
        
        <?php if (isset($errors) && count($errors) > 0): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
            <ul class="list-disc list-inside">
                <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <?php if (count($cart_items) > 0): ?>
        <div class="lg:grid lg:grid-cols-3 lg:gap-8">
            <!-- Order Summary -->
            <div class="lg:col-span-1 mb-6 lg:mb-0">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-20">
                    <h2 class="text-lg font-bold mb-4">Order Summary</h2>
                    
                    <div class="divide-y">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="py-3 flex items-center">
                            <div class="flex-shrink-0 w-12 h-12 bg-gray-200 rounded overflow-hidden">
                                <?php if ($item['image']): ?>
                                <img src="assets/uploads/products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center">
                                    <i class="fas fa-image text-gray-400 text-xs"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="ml-3 flex-1">
                                <h3 class="text-sm font-medium text-gray-800 truncate"><?php echo $item['name']; ?></h3>
                                <p class="text-xs text-gray-500">Qty: <?php echo $item['quantity']; ?></p>
                            </div>
                            
                            <p class="text-sm font-bold text-blue-600"><?php echo format_price($item['price'] * $item['quantity']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="border-t pt-4 mt-4">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-gray-600">Subtotal:</span>
                            <span class="text-gray-800"><?php echo format_price($cart_total); ?></span>
                        </div>
                        
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-gray-600">Shipping:</span>
                            <span class="text-gray-800">Free</span>
                        </div>
                        
                        <div class="flex justify-between items-center font-bold text-lg mt-4 pt-4 border-t">
                            <span>Total:</span>
                            <span class="text-blue-600"><?php echo format_price($cart_total); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Checkout Form -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-bold mb-4">Shipping Information</h2>
                    
                    <form method="POST" action="">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label for="name" class="block text-gray-700 mb-2">Full Name *</label>
                                <input type="text" id="name" name="name" required 
                                       value="<?php echo isset($_POST['name']) ? $_POST['name'] : $user['name']; ?>"
                                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="phone" class="block text-gray-700 mb-2">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" required 
                                       value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : $user['phone']; ?>"
                                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label for="address" class="block text-gray-700 mb-2">Shipping Address *</label>
                            <textarea id="address" name="address" required rows="4"
                                      class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo isset($_POST['address']) ? $_POST['address'] : $user['address']; ?></textarea>
                        </div>
                        
                        <div class="mb-6">
                            <h3 class="text-lg font-bold mb-4">Payment Method</h3>
                            <div class="bg-gray-100 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <input type="radio" id="cod" name="payment_method" value="cod" checked class="mr-2">
                                    <label for="cod" class="font-medium">Cash on Delivery (COD)</label>
                                </div>
                                <p class="text-sm text-gray-600 mt-2">Pay when you receive your order</p>
                            </div>
                        </div>
                        
                        <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                            Place Order
                        </button>
                    </form>
                </div>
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

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>