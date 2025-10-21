<?php
session_start();
include_once 'includes/config.php';
include_once 'includes/Database.php';
include_once 'includes/Cart.php';

echo "<h1>Testing Cart Fix</h1>";

try {
    $database = new Database();
    $db = $database->getConnection();
    $cart = new Cart($database);
    
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Test getting a product
    $testProduct = $cart->getItems();
    echo "<p>Cart items: " . count($testProduct['items']) . "</p>";
    
    echo "<p style='color: green;'>✓ Cart system working</p>";
    
    // Show session cart
    echo "<h3>Session Cart:</h3>";
    echo "<pre>" . print_r($_SESSION['cart'], true) . "</pre>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo '<h3>Test Adding Product:</h3>';
echo '<form method="POST" action="add-to-cart-simple.php">';
echo '<input type="hidden" name="product_id" value="1">';
echo '<input type="hidden" name="quantity" value="1">';
echo '<button type="submit">Test Add Product 1 to Cart</button>';
echo '</form>';

echo '<br><a href="cart.php">Go to Cart Page</a>';
?>