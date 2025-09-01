<?php
require_once 'common/config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Check if user is logged in
if (!is_user_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

$user_id = $_SESSION['user_id'];
$action = isset($_POST['action']) ? $_POST['action'] : '';

// Initialize response
$response = ['success' => false, 'message' => 'Invalid action'];

if ($action === 'delete_account') {
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete user's cart items
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Delete user's orders and order items
        $stmt = $conn->prepare("SELECT id FROM orders WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $orders_result = $stmt->get_result();
        
        while ($order = $orders_result->fetch_assoc()) {
            $stmt2 = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmt2->bind_param("i", $order['id']);
            $stmt2->execute();
        }
        
        $stmt = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        // Destroy session
        session_destroy();
        
        $response = [
            'success' => true,
            'message' => 'Account deleted successfully'
        ];
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $response['message'] = 'Failed to delete account: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>