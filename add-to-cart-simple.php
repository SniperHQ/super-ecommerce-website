<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$response = ['success' => false, 'message' => 'An error occurred', 'cart_count' => 0];

try {
    // Check if required files exist
    if (!file_exists('includes/config.php')) {
        throw new Exception('Config file not found');
    }
    
    include_once 'includes/config.php';
    
    if (!file_exists('includes/Database.php')) {
        throw new Exception('Database class not found');
    }
    
    include_once 'includes/Database.php';
    
    if (!file_exists('includes/Cart.php')) {
        throw new Exception('Cart class not found');
    }
    
    include_once 'includes/Cart.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $productId = $_POST['product_id'] ?? '';
        $quantity = intval($_POST['quantity'] ?? 1);
        
        if (empty($productId)) {
            throw new Exception('Product ID is required');
        }
        
        $database = new Database();
        $db = $database->getConnection();
        $cart = new Cart($database);

        $result = $cart->addItem($productId, $quantity);
        $response['success'] = true;
        $response['message'] = $result['message'];
        $response['cart_count'] = $result['cart_count'];
        $response['count'] = $result['cart_count']; // Alternative key for compatibility
        
    } else {
        throw new Exception('Invalid request method. Expected POST.');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Cart Error: " . $e->getMessage());
}

echo json_encode($response);
?>