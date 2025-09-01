<?php
require_once 'common/config.php';
require_user_login();

$page_title = 'My Orders';

// Get specific order if requested
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'active';

// Fetch orders
if ($order_id > 0) {
    // Get specific order
    $stmt = $conn->prepare("SELECT o.*, u.name as user_name, u.email, u.phone, u.address 
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           WHERE o.id = ? AND o.user_id = ?");
    $stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
    $stmt->execute();
    $orders_result = $stmt->get_result();
} else {
    // Get all orders for user
    if ($active_tab === 'history') {
        $status_filter = "WHERE o.user_id = ? AND o.status IN ('delivered', 'cancelled')";
    } else {
        $status_filter = "WHERE o.user_id = ? AND o.status NOT IN ('delivered', 'cancelled')";
    }
    
    $stmt = $conn->prepare("SELECT o.* FROM orders o $status_filter ORDER BY o.created_at DESC");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $orders_result = $stmt->get_result();
}

$orders = [];
if ($orders_result && $orders_result->num_rows > 0) {
    while ($order = $orders_result->fetch_assoc()) {
        $orders[] = $order;
    }
}
?>
<?php include 'common/header.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-20">
    <div class="container mx-auto px-4 py-6">
        <?php if ($order_id > 0 && count($orders) > 0): ?>
        <!-- Single Order View -->
        <div class="mb-6">
            <a href="order.php" class="text-blue-600 hover:text-blue-800 flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Orders
            </a>
        </div>
        
        <?php $order = $orders[0]; ?>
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
            
            <!-- Order Progress -->
            <div class="p-6 border-b">
                <div class="flex justify-between items-center mb-4">
                    <?php
                    $statuses = ['pending', 'confirmed', 'dispatched', 'delivered'];
                    $current_index = array_search($order['status'], $statuses);
                    if ($current_index === false) $current_index = -1;
                    ?>
                    
                    <?php foreach ($statuses as $index => $status): ?>
                    <div class="flex flex-col items-center relative">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center 
                                    <?php echo $index <= $current_index ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-500'; ?> 
                                    z-10">
                            <i class="fas 
                                <?php echo $status === 'pending' ? 'fa-shopping-cart' : 
                                      ($status === 'confirmed' ? 'fa-check' : 
                                      ($status === 'dispatched' ? 'fa-shipping-fast' : 'fa-box-open')); ?>">
                            </i>
                        </div>
                        <span class="text-xs mt-2 text-center capitalize"><?php echo $status; ?></span>
                        
                        <?php if ($index < count($statuses) - 1): ?>
                        <div class="absolute top-5 left-10 w-20 h-0.5 
                                    <?php echo $index < $current_index ? 'bg-blue-600' : 'bg-gray-200'; ?>">
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Order Items -->
            <div class="p-6">
                <h2 class="text-lg font-bold mb-4">Order Items</h2>
                
                <?php
                // Fetch order items
                $stmt = $conn->prepare("SELECT oi.*, p.name, p.image 
                                       FROM order_items oi 
                                       JOIN products p ON oi.product_id = p.id 
                                       WHERE oi.order_id = ?");
                $stmt->bind_param("i", $order_id);
                $stmt->execute();
                $items_result = $stmt->get_result();
                ?>
                
                <div class="divide-y">
                    <?php while ($item = $items_result->fetch_assoc()): ?>
                    <div class="py-4 flex items-center">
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
                            <p class="text-gray-600">Quantity: <?php echo $item['quantity']; ?></p>
                        </div>
                        
                        <p class="text-lg font-bold text-blue-600"><?php echo format_price($item['price'] * $item['quantity']); ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="border-t pt-4 mt-4">
                    <div class="flex justify-between items-center font-bold text-lg">
                        <span>Total:</span>
                        <span class="text-blue-600"><?php echo format_price($order['total_amount']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Address -->
            <div class="p-6 border-t">
                <h2 class="text-lg font-bold mb-4">Shipping Address</h2>
                <p class="text-gray-600"><?php echo $order['user_name']; ?></p>
                <p class="text-gray-600"><?php echo $order['phone']; ?></p>
                <p class="text-gray-600"><?php echo $order['email']; ?></p>
                <p class="text-gray-600 whitespace-pre-line"><?php echo $order['address']; ?></p>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Orders List -->
        <h1 class="text-2xl font-bold mb-6">My Orders</h1>
        
        <!-- Tabs -->
        <div class="flex border-b mb-6">
            <button class="px-4 py-2 font-medium <?php echo $active_tab !== 'history' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500'; ?>" 
                    onclick="switchTab('active')">
                Active Orders
            </button>
            <button class="px-4 py-2 font-medium <?php echo $active_tab === 'history' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500'; ?>" 
                    onclick="switchTab('history')">
                Order History
            </button>
        </div>
        
        <?php if (count($orders) > 0): ?>
        <div class="space-y-4">
            <?php foreach ($orders as $order): ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-4 border-b">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                        <div>
                            <h3 class="font-bold">Order #<?php echo $order['id']; ?></h3>
                            <p class="text-sm text-gray-600">Placed on <?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="mt-2 md:mt-0">
                            <span class="px-2 py-1 rounded-full text-xs font-medium 
                                        <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : 
                                                  ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 
                                                  'bg-blue-100 text-blue-800'); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="p-4">
                    <?php
                    // Fetch order items for preview
                    $stmt = $conn->prepare("SELECT oi.*, p.name, p.image 
                                           FROM order_items oi 
                                           JOIN products p ON oi.product_id = p.id 
                                           WHERE oi.order_id = ? LIMIT 2");
                    $stmt->bind_param("i", $order['id']);
                    $stmt->execute();
                    $items_result = $stmt->get_result();
                    ?>
                    
                    <div class="flex space-x-4 mb-4">
                        <?php while ($item = $items_result->fetch_assoc()): ?>
                        <div class="flex-shrink-0 w-12 h-12 bg-gray-200 rounded overflow-hidden">
                            <?php if ($item['image']): ?>
                            <img src="assets/uploads/products/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="fas fa-image text-gray-400 text-xs"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                        
                        <?php
                        // Check if there are more items
                        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM order_items WHERE order_id = ?");
                        $stmt->bind_param("i", $order['id']);
                        $stmt->execute();
                        $count_result = $stmt->get_result();
                        $total_items = $count_result->fetch_assoc()['total'];
                        
                        if ($total_items > 2) {
                            echo '<div class="flex-shrink-0 w-12 h-12 bg-gray-100 rounded flex items-center justify-center">';
                            echo '<span class="text-xs text-gray-600">+' . ($total_items - 2) . '</span>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                    
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600"><?php echo $total_items; ?> item<?php echo $total_items > 1 ? 's' : ''; ?></span>
                        <span class="font-bold text-blue-600"><?php echo format_price($order['total_amount']); ?></span>
                    </div>
                </div>
                
                <div class="p-4 border-t bg-gray-50">
                    <a href="order.php?order_id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        View Order Details
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-lg shadow-md p-8 text-center">
            <i class="fas fa-clipboard-list text-4xl text-gray-400 mb-4"></i>
            <h2 class="text-xl font-medium text-gray-600 mb-2">
                <?php echo $active_tab === 'history' ? 'No order history' : 'No active orders'; ?>
            </h2>
            <p class="text-gray-500 mb-6">
                <?php echo $active_tab === 'history' ? 
                    'You haven\'t placed any orders yet' : 
                    'Your active orders will appear here'; ?>
            </p>
            <a href="product.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                Start Shopping
            </a>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<script>
function switchTab(tabName) {
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.location.href = url.toString();
}
</script>

<?php include 'common/sidebar.php'; ?>
<?php include 'common/bottom.php'; ?>