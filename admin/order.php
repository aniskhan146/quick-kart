<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Manage Orders';

// Get status filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$sql = "SELECT o.*, u.name as user_name, u.email, u.phone 
        FROM orders o 
        JOIN users u ON o.user_id = u.id";
        
$params = [];
$types = "";

if ($status_filter !== 'all') {
    $sql .= " WHERE o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY o.created_at DESC";

// Prepare and execute statement
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $orders_result = $stmt->get_result();
} else {
    $orders_result = $conn->query($sql);
}

$orders = [];
if ($orders_result && $orders_result->num_rows > 0) {
    while ($order = $orders_result->fetch_assoc()) {
        $orders[] = $order;
    }
}

// Get status counts for filters
$status_counts = [];
$statuses = ['all', 'pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'];

foreach ($statuses as $status) {
    if ($status === 'all') {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders");
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
        $stmt->bind_param("s", $status);
        $stmt->execute();
    }
    
    $result = $stmt->get_result();
    $status_counts[$status] = $result->fetch_assoc()['count'];
}
?>
<?php include 'common/header.php'; ?>
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">Manage Orders</h1>
        
        <!-- Status Filters -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-6">
            <div class="flex flex-wrap gap-2">
                <?php foreach ($statuses as $status): ?>
                <a href="order.php?status=<?php echo $status; ?>" 
                   class="px-4 py-2 rounded-full text-sm font-medium 
                          <?php echo $status_filter === $status ? 
                            'bg-blue-600 text-white' : 
                            'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                    <?php echo ucfirst($status); ?>
                    <span class="ml-1 bg-<?php echo $status_filter === $status ? 'blue' : 'gray'; ?>-700 text-white rounded-full px-2 py-1 text-xs">
                        <?php echo $status_counts[$status]; ?>
                    </span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Orders List -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">#<?php echo $order['id']; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo $order['user_name']; ?></div>
                                    <div class="text-sm text-gray-600"><?php echo $order['email']; ?></div>
                                    <div class="text-sm text-gray-600"><?php echo $order['phone']; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                    ৳<?php echo number_format($order['total_amount'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium 
                                                <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : 
                                                          ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 
                                                          'bg-blue-100 text-blue-800'); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-900">View Details</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No orders found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include 'common/bottom.php'; ?>