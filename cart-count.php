<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'includes/config.php';
include_once 'includes/Database.php';
include_once 'includes/Cart.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->getConnection();
    $cart = new Cart($database);
    
    $summary = $cart->getSummary();
    
    echo json_encode([
        'success' => true,
        'count' => $summary['total_quantity'],
        'item_count' => $summary['item_count'],
        'total_amount' => $summary['total_amount']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => true,
        'count' => 0,
        'item_count' => 0,
        'total_amount' => 0
    ]);
}
?>