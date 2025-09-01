<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Admin Dashboard';

// Get statistics
$users_count = 0;
$products_count = 0;
$orders_count = 0;
$revenue = 0;

// Total users
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
$stmt->execute();
$result = $stmt->get_result();
$users_count = $result->fetch_assoc()['count'];

// Total products
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM products");
$stmt->execute();
$result = $stmt->get_result();
$products_count = $result->fetch_assoc()['count'];

// Total orders
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders");
$stmt->execute();
$result = $stmt->get_result();
$orders_count = $result->fetch_assoc()['count'];

// Total revenue
$stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM orders WHERE status = 'delivered'");
$stmt->execute();
$result = $stmt->get_result();
$revenue_data = $result->fetch_assoc();
$revenue = $revenue_data['total'] ?? 0;

// Recent orders
$stmt = $conn->prepare("SELECT o.*, u.name as user_name 
                       FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       ORDER BY o.created_at DESC 
                       LIMIT 5");
$stmt->execute();
$recent_orders = $stmt->get_result();

// Low stock products
$stmt = $conn->prepare("SELECT * FROM products WHERE stock < 10 ORDER BY stock ASC LIMIT 5");
$stmt->execute();
$low_stock_products = $stmt->get_result();
?>
<?php include 'common/header.php'; ?>
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">Dashboard</h1>
        
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-users text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Users</p>
                        <p class="text-2xl font-bold"><?php echo $users_count; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                        <i class="fas fa-box text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Products</p>
                        <p class="text-2xl font-bold"><?php echo $products_count; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                        <i class="fas fa-shopping-cart text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Orders</p>
                        <p class="text-2xl font-bold"><?php echo $orders_count; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                        <i class="fas fa-rupee-sign text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Revenue</p>
                        <p class="text-2xl font-bold">₹<?php echo number_format($revenue, 2); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold">Recent Orders</h2>
                    <a href="order.php" class="text-blue-600 text-sm">View All</a>
                </div>
                
                <div class="divide-y">
                    <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                        <?php while ($order = $recent_orders->fetch_assoc()): ?>
                        <div class="py-3">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="font-medium">Order #<?php echo $order['id']; ?></p>
                                    <p class="text-sm text-gray-600"><?php echo $order['user_name']; ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-blue-600">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                                    <span class="text-xs px-2 py-1 rounded-full 
                                                <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : 
                                                          ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 
                                                          'bg-blue-100 text-blue-800'); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 py-4 text-center">No orders found</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Low Stock Products -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-bold">Low Stock Alert</h2>
                    <a href="product.php" class="text-blue-600 text-sm">View All</a>
                </div>
                
                <div class="divide-y">
                    <?php if ($low_stock_products && $low_stock_products->num_rows > 0): ?>
                        <?php while ($product = $low_stock_products->fetch_assoc()): ?>
                        <div class="py-3">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="font-medium"><?php echo $product['name']; ?></p>
                                    <p class="text-sm text-gray-600">Stock: <?php echo $product['stock']; ?></p>
                                </div>
                                <span class="text-red-600 font-bold">Low Stock</span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 py-4 text-center">No low stock products</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-8 bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold mb-4">Quick Actions</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="product.php?action=add" class="bg-blue-100 text-blue-600 p-4 rounded-lg text-center hover:bg-blue-200 transition">
                    <i class="fas fa-plus-circle text-2xl mb-2"></i>
                    <p class="font-medium">Add Product</p>
                </a>
                
                <a href="category.php" class="bg-green-100 text-green-600 p-4 rounded-lg text-center hover:bg-green-200 transition">
                    <i class="fas fa-tags text-2xl mb-2"></i>
                    <p class="font-medium">Manage Categories</p>
                </a>
                
                <a href="order.php" class="bg-purple-100 text-purple-600 p-4 rounded-lg text-center hover:bg-purple-200 transition">
                    <i class="fas fa-shopping-cart text-2xl mb-2"></i>
                    <p class="font-medium">View Orders</p>
                </a>
                
                <a href="user.php" class="bg-yellow-100 text-yellow-600 p-4 rounded-lg text-center hover:bg-yellow-200 transition">
                    <i class="fas fa-users text-2xl mb-2"></i>
                    <p class="font-medium">Manage Users</p>
                </a>
            </div>
        </div>
    </div>
</main>

<?php include 'common/bottom.php'; ?>