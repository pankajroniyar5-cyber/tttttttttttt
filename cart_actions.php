<?php
require_once 'config/database.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$product_id = intval($_GET['product_id'] ?? 0);

$db = new Database();
$conn = $db->getConnection();

$response = ['success' => false, 'message' => '', 'cart_count' => 0];

if ($action == 'add' && $product_id > 0) {
    // Check if product exists and is active
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        // Initialize cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Add to cart or increment quantity
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]++;
        } else {
            $_SESSION['cart'][$product_id] = 1;
        }
        
        $response['success'] = true;
        $response['message'] = 'Product added to cart';
        $response['cart_count'] = array_sum($_SESSION['cart']);
    } else {
        $response['message'] = 'Product not found';
    }
}

elseif ($action == 'remove' && $product_id > 0) {
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        $response['success'] = true;
        $response['message'] = 'Product removed from cart';
        $response['cart_count'] = array_sum($_SESSION['cart']);
    } else {
        $response['message'] = 'Product not in cart';
    }
}

elseif ($action == 'update' && $product_id > 0) {
    $quantity = intval($_GET['quantity'] ?? 1);
    
    if ($quantity > 0) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] = $quantity;
            $response['success'] = true;
            $response['message'] = 'Cart updated';
            $response['cart_count'] = array_sum($_SESSION['cart']);
        } else {
            $response['message'] = 'Product not in cart';
        }
    } else {
        // Remove if quantity is 0 or less
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
            $response['success'] = true;
            $response['message'] = 'Product removed from cart';
            $response['cart_count'] = array_sum($_SESSION['cart']);
        }
    }
}

elseif ($action == 'clear') {
    $_SESSION['cart'] = [];
    $response['success'] = true;
    $response['message'] = 'Cart cleared';
    $response['cart_count'] = 0;
}

elseif ($action == 'get') {
    $cart_items = [];
    $total = 0;
    
    if (!empty($_SESSION['cart'])) {
        $product_ids = array_keys($_SESSION['cart']);
        $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
        
        $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
        $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($product = $result->fetch_assoc()) {
            $quantity = $_SESSION['cart'][$product['id']];
            $subtotal = $product['price'] * $quantity;
            
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'image' => $product['image']
            ];
            
            $total += $subtotal;
        }
    }
    
    $response['success'] = true;
    $response['cart_items'] = $cart_items;
    $response['total'] = $total;
    $response['cart_count'] = array_sum($_SESSION['cart']);
}

echo json_encode($response);
?>
