<?php
// Start session at the VERY TOP
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first
include_once 'includes/config.php';

$message = '';
$error = '';

// Initialize database and cart
try {
    include_once 'includes/Database.php';
    include_once 'includes/Cart.php';
    
    $database = new Database();
    $db = $database->getConnection();
    $cart = new Cart($database);
    
} catch (Exception $e) {
    $error = "System error: " . $e->getMessage();
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $action = $_POST['action'] ?? '';
    $productId = $_POST['product_id'] ?? '';
    
    try {
        switch ($action) {
            case 'update':
                $quantity = intval($_POST['quantity']);
                $cart->updateQuantity($productId, $quantity);
                $message = 'Cart updated successfully';
                break;
                
            case 'remove':
                $cart->removeItem($productId);
                $message = 'Item removed from cart';
                break;
                
            case 'clear':
                $cart->clear();
                $message = 'Cart cleared successfully';
                break;
                
            case 'add':
                $quantity = intval($_POST['quantity'] ?? 1);
                $result = $cart->addItem($productId, $quantity);
                $message = $result['message'];
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get cart items
if (empty($error)) {
    $cartData = $cart->getItems();
} else {
    $cartData = ['items' => [], 'item_count' => 0, 'total' => 0, 'total_quantity' => 0];
}

// Now include header
include 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>
            <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" style="vertical-align: middle; margin-right: 10px;">
                <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/>
            </svg>
            Shopping Cart
        </h1>
        <p>Review and manage your items</p>
    </div>
</div>

<div class="container page-content">
    <?php if ($message): ?>
        <div class="notification success">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
            </svg>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="notification error">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
            </svg>
            <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cartData['items'])): ?>
        <div class="empty-state">
            <div class="empty-icon">
                <svg width="80" height="80" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/>
                </svg>
            </div>
            <h2>Your cart is empty</h2>
            <p>Browse our products and add some items to your cart</p>
            <a href="products.php" class="btn btn-success">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2zm-9.83-3.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.86-7.01L19.42 4h-.01l-1.1 2-2.76 5H8.53l-.13-.27L6.16 6l-.95-2-.94-2H1v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.13 0-.25-.11-.25-.25z"/>
                </svg>
                Continue Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="cart-container">
            <div class="cart-header">
                <h3>Your Cart (<?php echo $cartData['item_count']; ?> items)</h3>
                <form method="POST" action="" onsubmit="return confirm('Clear all items from cart?')">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-danger">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                        </svg>
                        Clear Cart
                    </button>
                </form>
            </div>
            
            <div class="cart-items">
                <?php foreach ($cartData['items'] as $item): ?>
                    <div class="cart-item">
                        <div class="product-image">
                            <img src="<?php echo htmlspecialchars($item['image_url'] ?: 'https://via.placeholder.com/100x100'); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </div>
                        
                        <div class="product-info">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p><?php echo substr(htmlspecialchars($item['description']), 0, 100); ?>...</p>
                            <div class="stock-info">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                </svg>
                                In stock: <?php echo $item['stock_quantity']; ?>
                            </div>
                        </div>
                        
                        <div class="price">
                            R <?php echo number_format($item['price'], 2); ?>
                        </div>
                        
                        <div class="quantity">
                            <form method="POST" action="" class="quantity-form">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="hidden" name="action" value="update">
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn minus" onclick="updateQuantity(this, -1)">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M19 13H5v-2h14v2z"/>
                                        </svg>
                                    </button>
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                           min="1" max="<?php echo $item['stock_quantity']; ?>" 
                                           class="quantity-input">
                                    <button type="button" class="quantity-btn plus" onclick="updateQuantity(this, 1)">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
                                        </svg>
                                    </button>
                                </div>
                                <button type="submit" class="btn btn-sm">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/>
                                    </svg>
                                    Update
                                </button>
                            </form>
                        </div>
                        
                        <div class="item-total">
                            <div class="total">
                                R <?php echo number_format($item['total'], 2); ?>
                            </div>
                            <form method="POST" action="" onsubmit="return confirm('Remove this item from cart?')">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                                    </svg>
                                    Remove
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <h3>Order Summary</h3>
                
                <div class="summary-grid">
                    <div>Subtotal (<?php echo $cartData['total_quantity']; ?> items):</div>
                    <div class="summary-value">R <?php echo number_format($cartData['total'], 2); ?></div>
                    
                    <div>Shipping:</div>
                    <div>R 50.00</div>
                    
                    <div>Tax (15%):</div>
                    <div>R <?php echo number_format($cartData['total'] * 0.15, 2); ?></div>
                    
                    <div class="summary-total">Total Amount:</div>
                    <div class="summary-total">
                        R <?php echo number_format($cartData['total'] + 50 + ($cartData['total'] * 0.15), 2); ?>
                    </div>
                </div>
                
                <div class="cart-actions">
                    <a href="products.php" class="btn btn-secondary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2zm-9.83-3.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.86-7.01L19.42 4h-.01l-1.1 2-2.76 5H8.53l-.13-.27L6.16 6l-.95-2-.94-2H1v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.13 0-.25-.11-.25-.25z"/>
                        </svg>
                        Continue Shopping
                    </a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="checkout.php" class="btn btn-success">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M19 6h-2c0-2.76-2.24-5-5-5S7 3.24 7 6H5c-1.1 0-1.99.9-1.99 2L3 20c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-7-3c1.66 0 3 1.34 3 3H9c0-1.66 1.34-3 3-3zm0 10c-2.76 0-5-2.24-5-5h2c0 1.66 1.34 3 3 3s3-1.34 3-3h2c0 2.76-2.24 5-5 5z"/>
                            </svg>
                            Proceed to Checkout
                        </a>
                    <?php else: ?>
                        <a href="login.php?redirect=checkout.php" class="btn btn-success">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                            </svg>
                            Login to Checkout
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateQuantity(button, change) {
    const form = button.closest('.quantity-form');
    const input = form.querySelector('.quantity-input');
    const max = parseInt(input.max);
    const newValue = parseInt(input.value) + change;
    
    if (newValue >= 1 && newValue <= max) {
        input.value = newValue;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
</script>

<style>
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-medium);
}

.empty-icon {
    color: var(--secondary-color);
    margin-bottom: 1.5rem;
}

.empty-state h2 {
    margin-bottom: 1rem;
    color: var(--dark-color);
}

.empty-state p {
    color: var(--secondary-color);
    margin-bottom: 2rem;
}

.cart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--light-color);
}

.cart-item {
    display: grid;
    grid-template-columns: 100px 1fr auto auto auto;
    gap: 1.5rem;
    padding: 1.5rem;
    background: white;
    border: 1px solid #eee;
    border-radius: var(--border-radius);
    margin-bottom: 1rem;
    align-items: center;
    transition: var(--transition);
}

.cart-item:hover {
    box-shadow: var(--shadow-medium);
}

.product-image img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 8px;
}

.product-info h4 {
    margin: 0 0 0.5rem 0;
    color: var(--dark-color);
}

.product-info p {
    color: var(--secondary-color);
    margin: 0 0 0.5rem 0;
    font-size: 0.9rem;
    line-height: 1.4;
}

.stock-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--success-color);
    font-size: 0.8rem;
    font-weight: 500;
}

.price {
    font-weight: bold;
    color: var(--danger-color);
    text-align: center;
    font-size: 1.1rem;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.quantity-btn {
    background: var(--light-color);
    border: 1px solid #ddd;
    border-radius: 4px;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition);
}

.quantity-btn:hover {
    background: var(--primary-color);
    color: white;
}

.quantity-input {
    width: 60px;
    padding: 0.5rem;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 0.9rem;
}

.item-total {
    text-align: center;
}

.item-total .total {
    font-weight: bold;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
    color: var(--dark-color);
}

.cart-summary {
    margin-top: 2rem;
    padding: 2rem;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-medium);
}

.cart-summary h3 {
    margin-bottom: 1.5rem;
    color: var(--dark-color);
}

.summary-grid {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.summary-value {
    font-weight: bold;
}

.summary-total {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--danger-color);
    border-top: 2px solid var(--light-color);
    padding-top: 0.5rem;
}

.cart-actions {
    display: flex;
    gap: 1rem;
    justify-content: space-between;
}

@media (max-width: 768px) {
    .cart-item {
        grid-template-columns: 80px 1fr;
        gap: 1rem;
    }
    
    .price,
    .quantity,
    .item-total {
        grid-column: 1 / -1;
        text-align: left;
    }
    
    .quantity-controls {
        justify-content: flex-start;
    }
    
    .cart-actions {
        flex-direction: column;
    }
}
</style>

<?php include 'includes/footer.php'; ?>