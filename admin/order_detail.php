<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Order Details';

// Get order ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: order.php");
    exit();
}

$order_id = intval($_GET['id']);

// Fetch order details
$stmt = $conn->prepare("SELECT o.*, u.name as user_name, u.email, u.phone, u.address 
                       FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       WHERE o.id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: order.php");
    exit();
}

$order = $order_result->fetch_assoc();

// Fetch order items
$stmt = $conn->prepare("SELECT oi.*, p.name, p.image 
                       FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       WHERE oi.order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = sanitize_input($_POST['status']);
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    
    if ($stmt->execute()) {
        $success = 'Order status updated successfully';
        $order['status'] = $new_status;
    } else {
        $error = 'Failed to update order status';
    }
}
?>
<?php include 'common/header.php'; ?>
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <div class="mb-6">
            <a href="order.php" class="text-blue-600 hover:text-blue-800 flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Orders
            </a>
        </div>
        
        <?php if (isset($success)): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded-lg mb-6">
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="p-6 border-b">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold">Order #<?php echo $order['id']; ?></h1>
                        <p class="text-gray-600">Placed on <?php echo date('M j, Y \a\t g:i A', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <span class="px-3 py-1 rounded-full text-sm font-medium 
                                    <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : 
                                              ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 
                                              'bg-blue-100 text-blue-800'); ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Order Status Update -->
            <div class="p-6 border-b">
                <h2 class="text-lg font-bold mb-4">Update Order Status</h2>
                
                <form method="POST" action="">
                    <div class="flex flex-wrap gap-4 items-center">
                        <select name="status" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="dispatched" <?php echo $order['status'] === 'dispatched' ? 'selected' : ''; ?>>Dispatched</option>
                            <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            Update Status
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Order Items -->
            <div class="p-6">
                <h2 class="text-lg font-bold mb-4">Order Items</h2>
                
                <div class="divide-y">
                    <?php if ($items_result && $items_result->num_rows > 0): ?>
                        <?php while ($item = $items_result->fetch_assoc()): ?>
                        <div class="py-4 flex items-center">
                            <div class="flex-shrink-0 w-16 h-16 bg-gray-200 rounded overflow-hidden">
                                <?php if ($item['image']): ?>
                                <img src="../../assets/uploads/products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center">
                                    <i class="fas fa-image text-gray-400"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="ml-4 flex-1">
                                <h3 class="font-medium text-gray-800"><?php echo $item['name']; ?></h3>
                                <p class="text-gray-600">Quantity: <?php echo $item['quantity']; ?></p>
                                <p class="text-gray-600">Price: ৳<?php echo number_format($item['price'], 2); ?> each</p>
                            </div>
                            
                            <p class="text-lg font-bold text-blue-600">৳<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 py-4 text-center">No items found</p>
                    <?php endif; ?>
                </div>
                
                <div class="border-t pt-4 mt-4">
                    <div class="flex justify-between items-center font-bold text-lg">
                        <span>Total:</span>
                        <span class="text-blue-600">৳<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Customer Information -->
            <div class="p-6 border-t">
                <h2 class="text-lg font-bold mb-4">Customer Information</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-medium text-gray-800 mb-2">Contact Details</h3>
                        <p class="text-gray-600"><?php echo $order['user_name']; ?></p>
                        <p class="text-gray-600"><?php echo $order['email']; ?></p>
                        <p class="text-gray-600"><?php echo $order['phone']; ?></p>
                    </div>
                    
                    <div>
                        <h3 class="font-medium text-gray-800 mb-2">Shipping Address</h3>
                        <p class="text-gray-600 whitespace-pre-line"><?php echo $order['address']; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'common/bottom.php'; ?>