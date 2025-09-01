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

if ($action === 'add') {
    // Add item to cart
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    
    if ($product_id <= 0 || $quantity <= 0) {
        $response['message'] = 'Invalid product or quantity';
        echo json_encode($response);
        exit();
    }
    
    // Check if product exists and has enough stock
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND stock >= ?");
    $stmt->bind_param("ii", $product_id, $quantity);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $response['message'] = 'Product not available or insufficient stock';
        echo json_encode($response);
        exit();
    }
    
    $product = $result->fetch_assoc();
    
    // Check if product is already in cart
    $stmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $cart_result = $stmt->get_result();
    
    if ($cart_result->num_rows > 0) {
        // Update quantity
        $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    } else {
        // Insert new item
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiid", $user_id, $product_id, $quantity, $product['price']);
    }
    
    if ($stmt->execute()) {
        // Update product stock
        $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $stmt->bind_param("ii", $quantity, $product_id);
        $stmt->execute();
        
        // Get cart count
        $stmt = $conn->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $cart_count = $count_result->fetch_assoc()['count'] ?? 0;
        
        // Update session
        $_SESSION['cart_count'] = $cart_count;
        
        $response = [
            'success' => true,
            'message' => 'Product added to cart',
            'cart_count' => $cart_count
        ];
    } else {
        $response['message'] = 'Failed to add product to cart';
    }
    
} elseif ($action === 'update') {
    // Update cart item quantity
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
    
    if ($product_id <= 0 || $quantity < 0) {
        $response['message'] = 'Invalid product or quantity';
        echo json_encode($response);
        exit();
    }
    
    if ($quantity === 0) {
        // Remove item from cart
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
    } else {
        // Check if product has enough stock (including current cart quantity)
        $stmt = $conn->prepare("SELECT p.stock, c.quantity as cart_quantity 
                               FROM products p 
                               LEFT JOIN cart c ON p.id = c.product_id AND c.user_id = ?
                               WHERE p.id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $response['message'] = 'Product not found';
            echo json_encode($response);
            exit();
        }
        
        $data = $result->fetch_assoc();
        $current_cart_quantity = $data['cart_quantity'] ?? 0;
        $available_stock = $data['stock'] + $current_cart_quantity;
        
        if ($quantity > $available_stock) {
            $response['message'] = 'Insufficient stock';
            echo json_encode($response);
            exit();
        }
        
        // Update cart quantity
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    }
    
    if ($stmt->execute()) {
        // Update product stock
        if ($quantity === 0) {
            // Get the quantity that was in cart to restore stock
            $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $old_quantity = $result->fetch_assoc()['quantity'] ?? 0;
            
            $stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            $stmt->bind_param("ii", $old_quantity, $product_id);
            $stmt->execute();
        } else {
            // Calculate stock change
            $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $old_quantity = $result->fetch_assoc()['quantity'] ?? 0;
            
            $stock_change = $old_quantity - $quantity;
            if ($stock_change != 0) {
                $stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                $stmt->bind_param("ii", $stock_change, $product_id);
                $stmt->execute();
            }
        }
        
        // Get updated cart count and total
        $stmt = $conn->prepare("SELECT SUM(quantity) as count, SUM(quantity * price) as total FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $cart_data = $result->fetch_assoc();
        
        $cart_count = $cart_data['count'] ?? 0;
        $cart_total = $cart_data['total'] ?? 0;
        
        // Update session
        $_SESSION['cart_count'] = $cart_count;
        
        $response = [
            'success' => true,
            'message' => 'Cart updated',
            'cart_count' => $cart_count,
            'cart_total' => $cart_total
        ];
    } else {
        $response['message'] = 'Failed to update cart';
    }
    
} elseif ($action === 'clear') {
    // Clear cart
    // First get all items to restore stock
    $stmt = $conn->prepare("SELECT product_id, quantity FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($item = $result->fetch_assoc()) {
        $stmt2 = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $stmt2->bind_param("ii", $item['quantity'], $item['product_id']);
        $stmt2->execute();
    }
    
    // Now delete cart items
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        // Update session
        $_SESSION['cart_count'] = 0;
        
        $response = [
            'success' => true,
            'message' => 'Cart cleared',
            'cart_count' => 0,
            'cart_total' => 0
        ];
    } else {
        $response['message'] = 'Failed to clear cart';
    }
}

echo json_encode($response);
?>