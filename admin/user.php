<?php
require_once '../common/config.php';
require_admin_login();

$page_title = 'Manage Users';

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$success = '';
$error = '';

// Delete user
if ($action === 'delete' && $id > 0) {
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete user's cart items
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Delete user's orders and order items
        $stmt = $conn->prepare("SELECT id FROM orders WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $orders_result = $stmt->get_result();
        
        while ($order = $orders_result->fetch_assoc()) {
            $stmt2 = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmt2->bind_param("i", $order['id']);
            $stmt2->execute();
        }
        
        $stmt = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        $success = 'User deleted successfully';
        // Redirect to avoid duplicate deletion
        header("Location: user.php?success=" . urlencode($success));
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = 'Failed to delete user: ' . $e->getMessage();
    }
}

// Get success message from redirect
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch all users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC");
$stmt->execute();
$users_result = $stmt->get_result();
?>
<?php include 'common/header.php'; ?>
<?php include 'common/sidebar.php'; ?>

<main class="min-h-screen bg-gray-50 pt-16 pb-10">
    <div class="container mx-auto px-4 py-6">
        <h1 class="text-2xl font-bold mb-6">Manage Users</h1>
        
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
        
        <!-- Users List -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Orders</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if ($users_result && $users_result->num_rows > 0): ?>
                            <?php while ($user = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-user text-blue-600"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $user['name']; ?></div>
                                            <div class="text-sm text-gray-600">ID: <?php echo $user['id']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo $user['email']; ?></div>
                                    <div class="text-sm text-gray-600"><?php echo $user['phone']; ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
                                    $stmt->bind_param("i", $user['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $order_count = $result->fetch_assoc()['count'];
                                    ?>
                                    <span class="text-sm text-gray-600"><?php echo $order_count; ?> orders</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="#" onclick="confirmDelete(<?php echo $user['id']; ?>)" class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No users found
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
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        window.location.href = 'user.php?action=delete&id=' + id;
    }
}
</script>

<?php include 'common/bottom.php'; ?>