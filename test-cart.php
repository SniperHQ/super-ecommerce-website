<?php
// Simple test file
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Cart Test</h1>";

// Check if session is working
echo "<h3>Session Status:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . "<br>";

// Check cart session
echo "<h3>Cart Session:</h3>";
if (isset($_SESSION['cart'])) {
    echo "Cart contents: <pre>" . print_r($_SESSION['cart'], true) . "</pre>";
} else {
    echo "Cart is empty or not set<br>";
    $_SESSION['cart'] = [];
    echo "Cart initialized: <pre>" . print_r($_SESSION['cart'], true) . "</pre>";
}

// Test adding an item manually
echo "<h3>Test Adding Item:</h3>";
$_SESSION['cart'][1] = 2; // Add product ID 1 with quantity 2
echo "After adding item: <pre>" . print_r($_SESSION['cart'], true) . "</pre>";

echo "<h3>Test Links:</h3>";
echo '<a href="cart.php">Go to Cart Page</a><br>';
echo '<a href="test-cart.php?clear=1">Clear Cart</a>';

// Clear cart if requested
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header('Location: test-cart.php');
    exit;
}
?>