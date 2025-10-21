<?php
include 'includes/header.php';
include_once 'includes/Database.php';
include_once 'includes/Cart.php';
include_once 'includes/Auth.php';

// Check if user is logged in
if (!Auth::isLoggedIn()) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$cart = new Cart($database);

$cartData = $cart->getItems();
$user = Auth::getCurrentUser();

if (empty($cartData['items'])) {
    header('Location: cart.php');
    exit;
}

// Calculate shipping (free for orders above R1000)
$shippingFee = $cartData['total'] >= 1000 ? 0 : 50;
$grandTotal = $cartData['total'] + $shippingFee;

$error = '';
$success = '';

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $requiredFields = ['full_name', 'email', 'address', 'phone', 'payment_method'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields.");
            }
        }

        $paymentMethod = $_POST['payment_method'];
        
        // Validate payment-specific fields
        if ($paymentMethod === 'credit_card') {
            if (empty($_POST['card_number']) || empty($_POST['expiry_date']) || empty($_POST['cvc']) || empty($_POST['card_name'])) {
                throw new Exception("Please fill in all card details.");
            }
        }
        
        // Additional processing based on payment method
        $paymentDetails = [
            'method' => $paymentMethod,
            'status' => 'pending'
        ];
        
        if ($paymentMethod === 'bank_transfer') {
            $paymentDetails['instructions'] = 'You will receive bank transfer details via email.';
        } elseif ($paymentMethod === 'cash_on_delivery') {
            $paymentDetails['instructions'] = 'Pay with cash when your order is delivered.';
        } elseif ($paymentMethod === 'credit_card') {
            $paymentDetails['status'] = 'processing';
            // Here you would integrate with Stripe API
            // $stripeResponse = processStripePayment($_POST);
        }

        // Save order to database with payment details
        $orderId = $cart->saveToDatabase($user['id'], $paymentDetails);
        
        // Generate appropriate success message based on payment method
        $successMessages = [
            'cash_on_delivery' => "Order #$orderId placed successfully! Please have cash ready for delivery.",
            'bank_transfer' => "Order #$orderId placed successfully! Check your email for bank transfer instructions.",
            'credit_card' => "Order #$orderId placed successfully! Your payment is being processed."
        ];
        
        $success = $successMessages[$paymentMethod] ?? "Order #$orderId placed successfully!";
        
        // Clear cart after successful order
        $cart->clear();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="page-header">
    <div class="container">
        <div class="header-content">
            <h1>Secure Checkout</h1>
            <p class="header-subtitle">Complete your purchase with confidence</p>
            <div class="checkout-progress">
                <div class="progress-step completed">
                    <div class="step-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 6L9 17l-5-5"/>
                        </svg>
                    </div>
                    <span class="step-label">Cart</span>
                </div>
                <div class="progress-step active">
                    <div class="step-icon">2</div>
                    <span class="step-label">Checkout</span>
                </div>
                <div class="progress-step">
                    <div class="step-icon">3</div>
                    <span class="step-label">Confirmation</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container page-content">
    <?php if ($success): ?>
        <div class="order-success">
            <div class="success-animation">
                <div class="success-circle">
                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </div>
                <div class="confetti"></div>
            </div>
            <h2>Order Confirmed!</h2>
            <p class="success-message"><?php echo htmlspecialchars($success); ?></p>
            
            <?php if ($_POST['payment_method'] === 'bank_transfer'): ?>
                <div class="bank-instructions">
                    <div class="instructions-header">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="6" width="20" height="12" rx="2"/>
                            <line x1="2" y1="10" x2="22" y2="10"/>
                        </svg>
                        <h4>Bank Transfer Instructions</h4>
                    </div>
                    <div class="bank-details-grid">
                        <div class="bank-detail">
                            <span class="detail-label">Bank Name</span>
                            <span class="detail-value">Standard Bank</span>
                        </div>
                        <div class="bank-detail">
                            <span class="detail-label">Account Holder</span>
                            <span class="detail-value">TechShop (Hendry Ntshangase)</span>
                        </div>
                        <div class="bank-detail">
                            <span class="detail-label">Account Number</span>
                            <span class="detail-value highlight">012 345 6789</span>
                        </div>
                        <div class="bank-detail">
                            <span class="detail-label">Branch Code</span>
                            <span class="detail-value">051001</span>
                        </div>
                        <div class="bank-detail">
                            <span class="detail-label">Reference</span>
                            <span class="detail-value highlight">ORDER-<?php echo $orderId; ?></span>
                        </div>
                    </div>
                    <div class="instruction-notes">
                        <div class="note-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="16" x2="12" y2="12"/>
                                <line x1="12" y1="8" x2="12" y2="8"/>
                            </svg>
                            <span>Use the order number as your payment reference</span>
                        </div>
                        <div class="note-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="16" x2="12" y2="12"/>
                                <line x1="12" y1="8" x2="12" y2="8"/>
                            </svg>
                            <span>Orders processed within 24 hours of payment confirmation</span>
                        </div>
                    </div>
                </div>
            <?php elseif ($_POST['payment_method'] === 'cash_on_delivery'): ?>
                <div class="cod-instructions">
                    <div class="instructions-header">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                            <line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                        <h4>Cash on Delivery Instructions</h4>
                    </div>
                    <div class="cod-amount-display">
                        <div class="amount-label">Please have exact amount ready</div>
                        <div class="amount-value">R <?php echo number_format($grandTotal, 2); ?></div>
                    </div>
                    <div class="instruction-notes">
                        <div class="note-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="16" x2="12" y2="12"/>
                                <line x1="12" y1="8" x2="12" y2="8"/>
                            </svg>
                            <span>Our delivery driver will provide an official receipt</span>
                        </div>
                        <div class="note-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="16" x2="12" y2="12"/>
                                <line x1="12" y1="8" x2="12" y2="8"/>
                            </svg>
                            <span>Available in most metropolitan areas</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="success-next-steps">
                <h4>What happens next?</h4>
                <div class="steps-timeline">
                    <div class="timeline-step">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <strong>Order Confirmation</strong>
                            <p>You'll receive an email confirmation within minutes</p>
                        </div>
                    </div>
                    <div class="timeline-step">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <strong>Order Processing</strong>
                            <p>We'll prepare your items for shipping</p>
                        </div>
                    </div>
                    <div class="timeline-step">
                        <div class="timeline-marker"></div>
                        <div class="timeline-content">
                            <strong>Shipping & Tracking</strong>
                            <p>You'll receive tracking information via email</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="success-actions">
                <a href="products.php" class="btn btn-primary btn-large">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    Continue Shopping
                </a>
                <a href="profile.php?tab=orders" class="btn btn-secondary btn-large">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14,2 14,8 20,8"/>
                    </svg>
                    View Order Details
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php if ($error): ?>
            <div class="notification error slide-in">
                <div class="notification-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                </div>
                <div class="notification-content">
                    <strong>Payment Error</strong>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="checkout-layout">
            <!-- Order Summary -->
            <div class="checkout-sidebar">
                <div class="summary-card">
                    <div class="summary-header">
                        <h3>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                                <line x1="3" y1="6" x2="21" y2="6"/>
                            </svg>
                            Order Summary
                        </h3>
                    </div>
                    
                    <div class="items-list">
                        <?php foreach ($cartData['items'] as $item): ?>
                            <div class="cart-item">
                                <div class="item-image">
                                    <img src="<?php echo htmlspecialchars($item['image_url'] ?: 'https://via.placeholder.com/80x80'); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <span class="item-quantity"><?php echo $item['quantity']; ?></span>
                                </div>
                                <div class="item-info">
                                    <h4 class="item-title"><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p class="item-price">R <?php echo number_format($item['price'], 2); ?> each</p>
                                </div>
                                <div class="item-total">
                                    R <?php echo number_format($item['total'], 2); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="total-line">
                            <span>Subtotal</span>
                            <span>R <?php echo number_format($cartData['total'], 2); ?></span>
                        </div>
                        <div class="total-line shipping-line">
                            <span>
                                Shipping
                                <?php if ($shippingFee === 0): ?>
                                    <span class="free-badge">FREE</span>
                                <?php endif; ?>
                            </span>
                            <span class="<?php echo $shippingFee === 0 ? 'free-text' : ''; ?>">
                                <?php echo $shippingFee === 0 ? 'R 0.00' : 'R ' . number_format($shippingFee, 2); ?>
                            </span>
                        </div>
                        <?php if ($shippingFee === 0): ?>
                            <div class="shipping-savings">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 12v10H4V12"/>
                                    <path d="M2 7h20v5H2z"/>
                                </svg>
                                You saved R 50.00 on shipping!
                            </div>
                        <?php endif; ?>
                        <div class="total-line grand-total">
                            <span>Total</span>
                            <span>R <?php echo number_format($grandTotal, 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Trust Indicators -->
                <div class="trust-indicators">
                    <div class="trust-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>256-bit SSL Encryption</span>
                    </div>
                    <div class="trust-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span>Secure Payment</span>
                    </div>
                    <div class="trust-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 8v4l2 2"/>
                        </svg>
                        <span>24/7 Support</span>
                    </div>
                </div>
            </div>

            <!-- Checkout Form -->
            <div class="checkout-main">
                <div class="checkout-steps">
                    <!-- Customer Information -->
                    <section class="checkout-step active" id="customerInfo">
                        <div class="step-header">
                            <div class="step-number">1</div>
                            <div class="step-title">
                                <h3>Contact Information</h3>
                                <p>We'll use this to send order updates</p>
                            </div>
                        </div>
                        
                        <form method="POST" action="" class="checkout-form" id="checkoutForm">
                            <div class="form-grid">
                                <div class="form-group">
    <label for="full_name" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            Full Name
        </div>
        <span class="required">*</span>
    </label>
    <input type="text" id="full_name" name="full_name" required 
           value="<?php echo htmlspecialchars($user['name']); ?>"
           class="form-input"
           placeholder="Enter your full name">
</div>

<div class="form-group">
    <label for="email" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
            </svg>
            Email Address
        </div>
        <span class="required">*</span>
    </label>
    <input type="email" id="email" name="email" required 
           value="<?php echo htmlspecialchars($user['email']); ?>"
           class="form-input"
           placeholder="your.email@example.com">
</div>

<div class="form-group">
    <label for="phone" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
            Phone Number
        </div>
        <span class="required">*</span>
    </label>
    <input type="tel" id="phone" name="phone" required 
           class="form-input"
           placeholder="+27 12 345 6789">
</div>

<div class="form-group">
    <label for="address" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                <circle cx="12" cy="10" r="3"/>
            </svg>
            Shipping Address
        </div>
        <span class="required">*</span>
    </label>
    <textarea id="address" name="address" required rows="3" 
              class="form-textarea"
              placeholder="Enter your complete shipping address including street, city, and postal code"></textarea>
</div>
                            </div>

                            <!-- Payment Method Section -->
                            <section class="checkout-step active" id="paymentMethod">
                                <div class="step-header">
                                    <div class="step-number">2</div>
                                    <div class="step-title">
                                        <h3>Payment Method</h3>
                                        <p>Choose how you'd like to pay</p>
                                    </div>
                                </div>

                                <div class="payment-options-grid">
                                    <!-- Credit/Debit Card -->
                                    <div class="payment-option-card" data-method="credit_card">
                                        <input type="radio" id="credit_card" name="payment_method" value="credit_card" required>
                                        <label for="credit_card" class="payment-option-label">
                                            <div class="payment-option-header">
                                                <div class="payment-icon">
                                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                                                        <line x1="1" y1="10" x2="23" y2="10"/>
                                                    </svg>
                                                </div>
                                                <div class="payment-info">
                                                    <span class="payment-name">Credit/Debit Card</span>
                                                    <span class="payment-desc">Pay securely with Stripe</span>
                                                </div>
                                                <div class="payment-badges">
                                                    <div class="card-brands">
                                                        <span class="card-brand">Visa</span>
                                                        <span class="card-brand">Mastercard</span>
                                                        <span class="card-brand">AMEX</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>

                                    <!-- Bank Transfer -->
                                    <div class="payment-option-card" data-method="bank_transfer">
                                        <input type="radio" id="bank_transfer" name="payment_method" value="bank_transfer" required>
                                        <label for="bank_transfer" class="payment-option-label">
                                            <div class="payment-option-header">
                                                <div class="payment-icon">
                                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="2" y="6" width="20" height="12" rx="2"/>
                                                        <line x1="2" y1="10" x2="22" y2="10"/>
                                                    </svg>
                                                </div>
                                                <div class="payment-info">
                                                    <span class="payment-name">Bank Transfer</span>
                                                    <span class="payment-desc">Transfer directly to our account</span>
                                                </div>
                                            </div>
                                        </label>
                                    </div>

                                    <!-- Cash on Delivery -->
                                    <div class="payment-option-card" data-method="cash_on_delivery">
                                        <input type="radio" id="cash_on_delivery" name="payment_method" value="cash_on_delivery" required>
                                        <label for="cash_on_delivery" class="payment-option-label">
                                            <div class="payment-option-header">
                                                <div class="payment-icon">
                                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                                                        <line x1="1" y1="10" x2="23" y2="10"/>
                                                    </svg>
                                                </div>
                                                <div class="payment-info">
                                                    <span class="payment-name">Cash on Delivery</span>
                                                    <span class="payment-desc">Pay when you receive your order</span>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <!-- Dynamic Payment Forms -->
                                <div class="payment-forms">
                                    <!-- Professional Stripe Card Form -->
<div class="payment-form" id="stripeForm">
    <div class="form-header">
        <h4>Card Details</h4>
        <div class="security-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            Secured by Stripe
        </div>
    </div>
    
    <!-- Card Preview -->
    <div class="card-preview">
        <div class="card-chip"></div>
        <div class="card-number" id="cardPreviewNumber">•••• •••• •••• ••••</div>
        <div class="card-bottom">
            <div class="card-holder" id="cardPreviewName">YOUR NAME</div>
            <div class="card-expiry" id="cardPreviewExpiry">MM/YY</div>
            <div class="card-logo">VISA</div>
        </div>
    </div>
    
    <div class="form-grid">
      <div class="form-group full-width">
    <label for="card_number" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                <line x1="1" y1="10" x2="23" y2="10"/>
            </svg>
            Card Number
        </div>
    </label>
    <input type="text" id="card_number" name="card_number" 
           placeholder="1234 5678 9012 3456" class="form-input" maxlength="19">
</div>

<div class="form-group">
    <label for="expiry_date" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
            </svg>
            Expiry Date
        </div>
    </label>
    <input type="text" id="expiry_date" name="expiry_date" 
           placeholder="MM/YY" class="form-input" maxlength="5">
</div>

<div class="form-group">
    <label for="cvc" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                <line x1="1" y1="10" x2="23" y2="10"/>
            </svg>
            CVC
        </div>
    </label>
    <input type="text" id="cvc" name="cvc" 
           placeholder="123" class="form-input" maxlength="4">
</div>

<div class="form-group">
    <label for="card_name" class="form-label">
        <div class="form-label-icon">
            <svg class="label-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            Name on Card
        </div>
    </label>
    <input type="text" id="card_name" name="card_name" 
           placeholder="John Doe" class="form-input">
</div>
    </div>
</div>

                                    <!-- Bank Transfer Instructions -->
                                    <div class="payment-form" id="bankTransferInstructions">
                                        <div class="info-card">
                                            <div class="info-header">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="10"/>
                                                    <line x1="12" y1="16" x2="12" y2="12"/>
                                                    <line x1="12" y1="8" x2="12" y2="8"/>
                                                </svg>
                                                <h4>Bank Transfer Details</h4>
                                            </div>
                                            <p>After placing your order, you'll receive our banking details via email. Please use your order number as the payment reference.</p>
                                        </div>
                                    </div>

                                    <!-- Cash on Delivery Instructions -->
                                    <div class="payment-form" id="codInstructions">
                                        <div class="info-card">
                                            <div class="info-header">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="10"/>
                                                    <line x1="12" y1="16" x2="12" y2="12"/>
                                                    <line x1="12" y1="8" x2="12" y2="8"/>
                                                </svg>
                                                <h4>Cash on Delivery</h4>
                                            </div>
                                            <p>Pay with cash when your order is delivered. Please have the exact amount ready for the delivery driver.</p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Order Notes -->
                            <div class="form-group">
                                <label for="notes" class="form-label">Order Notes (Optional)</label>
                                <textarea id="notes" name="notes" rows="2" 
                                          class="form-textarea"
                                          placeholder="Any special delivery instructions or notes..."></textarea>
                            </div>
                            
                            <!-- Submit Button -->
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-large btn-full" id="submitButton">
                                    <span class="btn-content">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M20 12v10H4V12"/>
                                            <path d="M2 7h20v5H2z"/>
                                        </svg>
                                        <span id="buttonText">Complete Order - R <?php echo number_format($grandTotal, 2); ?></span>
                                    </span>
                                    <div class="btn-loading">
                                        <div class="loading-spinner"></div>
                                        Processing...
                                    </div>
                                </button>
                            </div>
                            
                            <div class="checkout-footer">
                                <a href="cart.php" class="back-link">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="15,18 9,12 15,6"/>
                                    </svg>
                                    Back to Cart
                                </a>
                                <div class="security-assurance">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                    </svg>
                                    Your payment information is secure and encrypted
                                </div>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Enhanced CSS -->
<style>
/* Checkout Layout */
.checkout-layout {
    display: grid;
    grid-template-columns: 1fr 1.4fr;
    gap: 2rem;
    max-width: 1400px;
    margin: 0 auto;
}

.checkout-sidebar {
    position: sticky;
    top: 2rem;
    height: fit-content;
}

.checkout-main {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

/* Progress Indicator */
.checkout-progress {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2rem;
    margin-top: 1.5rem;
}

.progress-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    position: relative;
}

.progress-step::after {
    content: '';
    position: absolute;
    top: 12px;
    left: 100%;
    width: 2rem;
    height: 2px;
    background: #e9ecef;
    z-index: 1;
}

.progress-step:last-child::after {
    display: none;
}

.progress-step.completed::after {
    background: var(--success-color);
}

.step-icon {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
    background: #e9ecef;
    color: #6c757d;
    position: relative;
    z-index: 2;
}

.progress-step.active .step-icon {
    background: var(--primary-color);
    color: white;
}

.progress-step.completed .step-icon {
    background: var(--success-color);
    color: white;
}

.step-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
}

.progress-step.active .step-label {
    color: var(--primary-color);
    font-weight: 600;
}

/* Summary Card */
.summary-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    margin-bottom: 1.5rem;
}

.summary-header {
    padding: 1.5rem;
    border-bottom: 1px solid #f1f3f4;
    background: linear-gradient(135deg, #1639d6ff 0%, #0056b3 100%);
    color: white;
}

.summary-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.2rem;
}

.items-list {
    padding: 1rem 1.5rem;
}

.cart-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #f8f9fa;
}

.cart-item:last-child {
    border-bottom: none;
}

.item-image {
    position: relative;
    flex-shrink: 0;
}

.item-image img {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    object-fit: cover;
}

.item-quantity {
    position: absolute;
    top: -8px;
    right: -8px;
    background: var(--primary-color);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 600;
}

.item-info {
    flex: 1;
}

.item-title {
    margin: 0 0 0.25rem 0;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--dark-color);
}

.item-price {
    margin: 0;
    font-size: 0.8rem;
    color: var(--secondary-color);
}

.item-total {
    font-weight: 600;
    color: var(--dark-color);
}

.summary-totals {
    padding: 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}

.total-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    color: var(--secondary-color);
}

.shipping-line {
    border-bottom: 1px solid #dee2e6;
    padding-bottom: 1rem;
}

.free-badge {
    background: var(--success-color);
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    font-size: 0.7rem;
    margin-left: 0.5rem;
}

.free-text {
    color: var(--success-color);
    font-weight: 600;
}

.shipping-savings {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: #d4edda;
    color: #155724;
    padding: 0.75rem;
    border-radius: 8px;
    font-size: 0.85rem;
    margin: 0.75rem 0;
    font-weight: 500;
}

.grand-total {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--dark-color);
    border-top: 2px solid #dee2e6;
    padding-top: 1rem;
    margin-top: 0.5rem;
}

/* Trust Indicators */
.trust-indicators {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
    padding: 1.5rem;
}

.trust-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 0;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

.trust-item:not(:last-child) {
    border-bottom: 1px solid #f8f9fa;
}

/* Checkout Steps */
.checkout-steps {
    padding: 2rem;
}

.checkout-step {
    margin-bottom: 2rem;
}

.step-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.step-number {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary-color);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.9rem;
}

.step-title h3 {
    margin: 0 0 0.25rem 0;
    color: var(--dark-color);
}

.step-title p {
    margin: 0;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

/* Payment Options */
.payment-options-grid {
    display: grid;
    gap: 1rem;
    margin-bottom: 2rem;
}

.payment-option-card {
    border: 2px solid #e9ecef;
    border-radius: 12px;
    transition: all 0.3s ease;
    cursor: pointer;
}

.payment-option-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.1);
}

.payment-option-card input[type="radio"] {
    display: none;
}

.payment-option-card input[type="radio"]:checked + .payment-option-label {
    background: #f8f9ff;
    border-color: var(--primary-color);
}

.payment-option-label {
    display: block;
    padding: 1.5rem;
    cursor: pointer;
}

.payment-option-header {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.payment-icon {
    color: var(--primary-color);
    flex-shrink: 0;
}

.payment-info {
    flex: 1;
}

.payment-name {
    display: block;
    font-weight: 600;
    color: var(--dark-color);
    margin-bottom: 0.25rem;
}

.payment-desc {
    display: block;
    font-size: 0.85rem;
    color: var(--secondary-color);
}

.payment-badges {
    flex-shrink: 0;
}

.card-brands {
    display: flex;
    gap: 0.5rem;
}

.card-brand {
    background: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.7rem;
    color: var(--secondary-color);
    font-weight: 500;
}

/* Payment Forms */
.payment-forms {
    margin-bottom: 2rem;
}

.payment-form {
    display: none;
    animation: slideDown 0.3s ease;
}

.payment-form.active {
    display: block;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #f1f3f4;
}

.form-header h4 {
    margin: 0;
    color: var(--dark-color);
}

.security-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: var(--success-color);
    font-weight: 500;
}

.info-card {
    background: #f8f9ff;
    border: 1px solid #e0e7ff;
    border-radius: 12px;
    padding: 1.5rem;
}

.info-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.info-header h4 {
    margin: 0;
    color: var(--primary-color);
}

.info-card p {
    margin: 0;
    color: var(--secondary-color);
    line-height: 1.6;
}

/* Enhanced Form Elements - FIXED ICON POSITIONING */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--dark-color);
    font-size: 0.9rem;
}

.required {
    color: var(--danger-color);
}

/* Fixed Input and Textarea Containers */
.input-container {
    position: relative;
    display: block;
}

.textarea-container {
    position: relative;
    display: block;
}

/* Fixed Icon Positioning */
.input-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--secondary-color);
    z-index: 2;
    pointer-events: none;
}

.textarea-icon {
    position: absolute;
    left: 12px;
    top: 18px;
    color: var(--secondary-color);
    z-index: 2;
    pointer-events: none;
    transform: none !important;
}

/* Fixed Input and Textarea Styles */
.form-input {
    width: 100%;
    padding: 12px 12px 12px 42px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    font-family: inherit;
    transition: all 0.3s ease;
    background: white;
    height: 48px;
}

.form-textarea {
    width: 100%;
    padding: 12px 12px 12px 42px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    font-family: inherit;
    transition: all 0.3s ease;
    background: white;
    resize: vertical;
    min-height: 100px;
    line-height: 1.5;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    background: white;
}

/* Professional Card Details Section */
.card-preview {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    color: white;
    position: relative;
    overflow: hidden;
    min-height: 180px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.card-preview::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200px;
    height: 200px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.card-preview::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -30%;
    width: 150px;
    height: 150px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.card-chip {
    width: 40px;
    height: 30px;
    background: linear-gradient(135deg, #ffd700, #ffed4e);
    border-radius: 5px;
    margin-bottom: 1rem;
    position: relative;
    z-index: 1;
}

.card-number {
    font-family: 'Courier New', monospace;
    font-size: 1.2rem;
    letter-spacing: 2px;
    margin-bottom: 1rem;
    position: relative;
    z-index: 1;
}

.card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    position: relative;
    z-index: 1;
}

.card-holder {
    font-size: 0.9rem;
    opacity: 0.9;
}

.card-expiry {
    font-size: 0.9rem;
    opacity: 0.9;
}

.card-logo {
    font-weight: bold;
    font-size: 1.1rem;
    opacity: 0.9;
}

/* Success Page Styles */
.order-success {
    text-align: center;
    background: white;
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    padding: 3rem 2rem;
    max-width: 800px;
    margin: 0 auto;
}

.success-animation {
    position: relative;
    margin-bottom: 2rem;
}

.success-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, #28a745, #20c997);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: white;
    animation: scaleIn 0.5s ease;
}

@keyframes scaleIn {
    from {
        transform: scale(0);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

.confetti {
    position: absolute;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 200px;
    height: 100px;
    background: radial-gradient(circle, #ff6b6b 20%, transparent 20%),
                radial-gradient(circle, #4ecdc4 20%, transparent 20%),
                radial-gradient(circle, #45b7d1 20%, transparent 20%);
    background-size: 20px 20px;
    background-position: 0 0, 10px 10px, 20px 20px;
    opacity: 0;
    animation: confettiDrop 1s ease 0.5s forwards;
}

@keyframes confettiDrop {
    to {
        opacity: 1;
        transform: translateX(-50%) translateY(20px);
    }
}

.order-success h2 {
    color: var(--success-color);
    margin-bottom: 1rem;
    font-size: 2rem;
}

.success-message {
    font-size: 1.2rem;
    color: var(--dark-color);
    margin-bottom: 2rem;
    line-height: 1.6;
}

/* Bank & COD Instructions */
.bank-instructions,
.cod-instructions {
    background: #f8f9ff;
    border-radius: 16px;
    padding: 2rem;
    margin: 2rem 0;
    border: 1px solid #e0e7ff;
}

.instructions-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.instructions-header h4 {
    margin: 0;
    color: var(--primary-color);
}

.bank-details-grid {
    display: grid;
    gap: 1rem;
    margin: 1.5rem 0;
}

.bank-detail {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: white;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.detail-label {
    font-weight: 600;
    color: var(--dark-color);
}

.detail-value {
    color: var(--secondary-color);
}

.detail-value.highlight {
    color: var(--primary-color);
    font-weight: 600;
    font-family: 'Courier New', monospace;
}

.cod-amount-display {
    text-align: center;
    background: white;
    border: 2px dashed var(--success-color);
    border-radius: 12px;
    padding: 2rem;
    margin: 1.5rem 0;
}

.amount-label {
    font-size: 1rem;
    color: var(--secondary-color);
    margin-bottom: 0.5rem;
}

.amount-value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--success-color);
}

.instruction-notes {
    display: grid;
    gap: 1rem;
}

.note-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

/* Next Steps Timeline */
.success-next-steps {
    margin: 2rem 0;
}

.success-next-steps h4 {
    color: var(--dark-color);
    margin-bottom: 1.5rem;
    text-align: center;
}

.steps-timeline {
    display: grid;
    gap: 1.5rem;
}

.timeline-step {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}

.timeline-marker {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--primary-color);
    margin-top: 0.25rem;
    flex-shrink: 0;
    position: relative;
}

.timeline-marker::before {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    width: 2px;
    height: calc(100% + 1.5rem);
    background: #e9ecef;
}

.timeline-step:last-child .timeline-marker::before {
    display: none;
}

.timeline-content strong {
    display: block;
    color: var(--dark-color);
    margin-bottom: 0.25rem;
}

.timeline-content p {
    margin: 0;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

/* Success Actions */
.success-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

.btn-large {
    padding: 1rem 2rem;
    font-size: 1.1rem;
}

/* Enhanced Buttons */
.btn {
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.btn-content {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-loading {
    display: none;
    align-items: center;
    gap: 0.5rem;
}

.loading-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.btn.loading .btn-content {
    display: none;
}

.btn.loading .btn-loading {
    display: flex;
}

/* Security Assurance */
.security-assurance {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: var(--secondary-color);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .checkout-layout {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .checkout-sidebar {
        position: static;
    }
}

@media (max-width: 768px) {
    .checkout-steps {
        padding: 1.5rem;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .success-actions {
        flex-direction: column;
    }
    
    .payment-option-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .checkout-progress {
        gap: 1rem;
    }
    
    .progress-step::after {
        width: 1rem;
    }
    
    .card-preview {
        min-height: 160px;
        padding: 1rem;
    }
    
    .card-number {
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .checkout-steps {
        padding: 1rem;
    }
    
    .order-success {
        padding: 2rem 1rem;
    }
    
    .bank-detail {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .success-actions .btn {
        width: 100%;
        justify-content: center;
    }
    
    .card-preview {
        min-height: 140px;
    }
    
    .card-number {
        font-size: 0.9rem;
        letter-spacing: 1px;
    }
}

/* Animations */
.slide-in {
    animation: slideIn 0.5s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Micro-interactions */
.form-input:invalid:not(:focus):not(:placeholder-shown) {
    border-color: var(--danger-color);
}

.form-input:valid:not(:focus):not(:placeholder-shown) {
    border-color: var(--success-color);
}

/* Focus states for accessibility */
.form-input:focus,
.form-textarea:focus,
.payment-option-card:focus-within {
    outline: none;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Print styles */
@media print {
    .checkout-sidebar,
    .checkout-footer,
    .success-actions {
        display: none;
    }
    
    .checkout-main {
        box-shadow: none;
    }
}

/* Progress Indicator */
.checkout-progress {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2rem;
    margin-top: 1.5rem;
}

.progress-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    position: relative;
}

.progress-step::after {
    content: '';
    position: absolute;
    top: 12px;
    left: 100%;
    width: 2rem;
    height: 2px;
    background: #e9ecef;
    z-index: 1;
}

.progress-step:last-child::after {
    display: none;
}

.progress-step.completed::after {
    background: var(--success-color);
}

.step-icon {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
    background: #e9ecef;
    color: #6c757d;
    position: relative;
    z-index: 2;
}

.progress-step.active .step-icon {
    background: var(--primary-color);
    color: white;
}

.progress-step.completed .step-icon {
    background: var(--success-color);
    color: white;
}

.step-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
}

.progress-step.active .step-label {
    color: var(--primary-color);
    font-weight: 600;
}

/* Summary Card */
.summary-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    margin-bottom: 1.5rem;
}

.summary-header {
    padding: 1.5rem;
    border-bottom: 1px solid #f1f3f4;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.summary-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.2rem;
}

.items-list {
    padding: 1rem 1.5rem;
}

.cart-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #f8f9fa;
}

.cart-item:last-child {
    border-bottom: none;
}

.item-image {
    position: relative;
    flex-shrink: 0;
}

.item-image img {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    object-fit: cover;
}

.item-quantity {
    position: absolute;
    top: -8px;
    right: -8px;
    background: var(--primary-color);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 600;
}

.item-info {
    flex: 1;
}

.item-title {
    margin: 0 0 0.25rem 0;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--dark-color);
}

.item-price {
    margin: 0;
    font-size: 0.8rem;
    color: var(--secondary-color);
}

.item-total {
    font-weight: 600;
    color: var(--dark-color);
}

.summary-totals {
    padding: 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}

.total-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    color: var(--secondary-color);
}

.shipping-line {
    border-bottom: 1px solid #dee2e6;
    padding-bottom: 1rem;
}

.free-badge {
    background: var(--success-color);
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    font-size: 0.7rem;
    margin-left: 0.5rem;
}

.free-text {
    color: var(--success-color);
    font-weight: 600;
}

.shipping-savings {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: #d4edda;
    color: #155724;
    padding: 0.75rem;
    border-radius: 8px;
    font-size: 0.85rem;
    margin: 0.75rem 0;
    font-weight: 500;
}

.grand-total {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--dark-color);
    border-top: 2px solid #dee2e6;
    padding-top: 1rem;
    margin-top: 0.5rem;
}

/* Trust Indicators */
.trust-indicators {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
    padding: 1.5rem;
}

.trust-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 0;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

.trust-item:not(:last-child) {
    border-bottom: 1px solid #f8f9fa;
}

/* Checkout Steps */
.checkout-steps {
    padding: 2rem;
}

.checkout-step {
    margin-bottom: 2rem;
}

.step-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.step-number {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary-color);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.9rem;
}

.step-title h3 {
    margin: 0 0 0.25rem 0;
    color: var(--dark-color);
}

.step-title p {
    margin: 0;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

/* Payment Options */
.payment-options-grid {
    display: grid;
    gap: 1rem;
    margin-bottom: 2rem;
}

.payment-option-card {
    border: 2px solid #e9ecef;
    border-radius: 12px;
    transition: all 0.3s ease;
    cursor: pointer;
}

.payment-option-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.1);
}

.payment-option-card input[type="radio"] {
    display: none;
}

.payment-option-card input[type="radio"]:checked + .payment-option-label {
    background: #f8f9ff;
    border-color: var(--primary-color);
}

.payment-option-label {
    display: block;
    padding: 1.5rem;
    cursor: pointer;
}

.payment-option-header {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.payment-icon {
    color: var(--primary-color);
    flex-shrink: 0;
}

.payment-info {
    flex: 1;
}

.payment-name {
    display: block;
    font-weight: 600;
    color: var(--dark-color);
    margin-bottom: 0.25rem;
}

.payment-desc {
    display: block;
    font-size: 0.85rem;
    color: var(--secondary-color);
}

.payment-badges {
    flex-shrink: 0;
}

.card-brands {
    display: flex;
    gap: 0.5rem;
}

.card-brand {
    background: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.7rem;
    color: var(--secondary-color);
    font-weight: 500;
}

/* Payment Forms */
.payment-forms {
    margin-bottom: 2rem;
}

.payment-form {
    display: none;
    animation: slideDown 0.3s ease;
}

.payment-form.active {
    display: block;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #f1f3f4;
}

.form-header h4 {
    margin: 0;
    color: var(--dark-color);
}

.security-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: var(--success-color);
    font-weight: 500;
}

.info-card {
    background: #f8f9ff;
    border: 1px solid #e0e7ff;
    border-radius: 12px;
    padding: 1.5rem;
}

.info-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.info-header h4 {
    margin: 0;
    color: var(--primary-color);
}

.info-card p {
    margin: 0;
    color: var(--secondary-color);
    line-height: 1.6;
}

/* Enhanced Form Elements */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--dark-color);
    font-size: 0.9rem;
}

.required {
    color: var(--danger-color);
}

.input-container,
.textarea-container {
    position: relative;
}

.input-icon,
.textarea-icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--secondary-color);
    z-index: 1;
}

.textarea-icon {
    top: 1.25rem;
    transform: none;
}

.form-input,
.form-textarea {
    width: 100%;
    padding: 1rem 1rem 1rem 3rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    font-family: inherit;
    transition: all 0.3s ease;
    background: white;
}

.form-textarea {
    padding-left: 3rem;
    resize: vertical;
    min-height: 100px;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    background: white;
}

/* Success Page Styles */
.order-success {
    text-align: center;
    background: white;
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    padding: 3rem 2rem;
    max-width: 800px;
    margin: 0 auto;
}

.success-animation {
    position: relative;
    margin-bottom: 2rem;
}

.success-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, #28a745, #20c997);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: white;
    animation: scaleIn 0.5s ease;
}

@keyframes scaleIn {
    from {
        transform: scale(0);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

.confetti {
    position: absolute;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 200px;
    height: 100px;
    background: radial-gradient(circle, #ff6b6b 20%, transparent 20%),
                radial-gradient(circle, #4ecdc4 20%, transparent 20%),
                radial-gradient(circle, #45b7d1 20%, transparent 20%);
    background-size: 20px 20px;
    background-position: 0 0, 10px 10px, 20px 20px;
    opacity: 0;
    animation: confettiDrop 1s ease 0.5s forwards;
}

@keyframes confettiDrop {
    to {
        opacity: 1;
        transform: translateX(-50%) translateY(20px);
    }
}

.order-success h2 {
    color: var(--success-color);
    margin-bottom: 1rem;
    font-size: 2rem;
}

.success-message {
    font-size: 1.2rem;
    color: var(--dark-color);
    margin-bottom: 2rem;
    line-height: 1.6;
}

/* Bank & COD Instructions */
.bank-instructions,
.cod-instructions {
    background: #f8f9ff;
    border-radius: 16px;
    padding: 2rem;
    margin: 2rem 0;
    border: 1px solid #e0e7ff;
}

.instructions-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.instructions-header h4 {
    margin: 0;
    color: var(--primary-color);
}

.bank-details-grid {
    display: grid;
    gap: 1rem;
    margin: 1.5rem 0;
}

.bank-detail {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: white;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.detail-label {
    font-weight: 600;
    color: var(--dark-color);
}

.detail-value {
    color: var(--secondary-color);
}

.detail-value.highlight {
    color: var(--primary-color);
    font-weight: 600;
    font-family: 'Courier New', monospace;
}

.cod-amount-display {
    text-align: center;
    background: white;
    border: 2px dashed var(--success-color);
    border-radius: 12px;
    padding: 2rem;
    margin: 1.5rem 0;
}

.amount-label {
    font-size: 1rem;
    color: var(--secondary-color);
    margin-bottom: 0.5rem;
}

.amount-value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--success-color);
}

.instruction-notes {
    display: grid;
    gap: 1rem;
}

.note-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

/* Next Steps Timeline */
.success-next-steps {
    margin: 2rem 0;
}

.success-next-steps h4 {
    color: var(--dark-color);
    margin-bottom: 1.5rem;
    text-align: center;
}

.steps-timeline {
    display: grid;
    gap: 1.5rem;
}

.timeline-step {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}

.timeline-marker {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--primary-color);
    margin-top: 0.25rem;
    flex-shrink: 0;
    position: relative;
}

.timeline-marker::before {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    width: 2px;
    height: calc(100% + 1.5rem);
    background: #e9ecef;
}

.timeline-step:last-child .timeline-marker::before {
    display: none;
}

.timeline-content strong {
    display: block;
    color: var(--dark-color);
    margin-bottom: 0.25rem;
}

.timeline-content p {
    margin: 0;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

/* Success Actions */
.success-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

.btn-large {
    padding: 1rem 2rem;
    font-size: 1.1rem;
}

/* Enhanced Buttons */
.btn {
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.btn-content {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-loading {
    display: none;
    align-items: center;
    gap: 0.5rem;
}

.loading-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.btn.loading .btn-content {
    display: none;
}

.btn.loading .btn-loading {
    display: flex;
}

/* Security Assurance */
.security-assurance {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: var(--secondary-color);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .checkout-layout {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .checkout-sidebar {
        position: static;
    }
}

@media (max-width: 768px) {
    .checkout-steps {
        padding: 1.5rem;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .success-actions {
        flex-direction: column;
    }
    
    .payment-option-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .checkout-progress {
        gap: 1rem;
    }
    
    .progress-step::after {
        width: 1rem;
    }
}

@media (max-width: 480px) {
    .checkout-steps {
        padding: 1rem;
    }
    
    .order-success {
        padding: 2rem 1rem;
    }
    
    .bank-detail {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .success-actions .btn {
        width: 100%;
        justify-content: center;
    }
}

/* Animations */
.slide-in {
    animation: slideIn 0.5s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Micro-interactions */
.form-input:invalid:not(:focus):not(:placeholder-shown) {
    border-color: var(--danger-color);
}

.form-input:valid:not(:focus):not(:placeholder-shown) {
    border-color: var(--success-color);
}

/* Focus states for accessibility */
.form-input:focus,
.form-textarea:focus,
.payment-option-card:focus-within {
    outline: none;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Print styles */
@media print {
    .checkout-sidebar,
    .checkout-footer,
    .success-actions {
        display: none;
    }
    
    .checkout-main {
        box-shadow: none;
    }
}
</style>

<!-- Enhanced JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Elements
    const paymentOptions = document.querySelectorAll('.payment-option-card');
    const paymentForms = document.querySelectorAll('.payment-form');
    const checkoutForm = document.getElementById('checkoutForm');
    const submitButton = document.getElementById('submitButton');
    const buttonText = document.getElementById('buttonText');
    const grandTotal = <?php echo $grandTotal; ?>;
    
    // Payment method change handler
    paymentOptions.forEach(option => {
        const radio = option.querySelector('input[type="radio"]');
        const method = option.dataset.method;
        
        radio.addEventListener('change', function() {
            if (this.checked) {
                // Update visual states
                paymentOptions.forEach(opt => opt.classList.remove('active'));
                option.classList.add('active');
                
                // Show corresponding form
                paymentForms.forEach(form => {
                    form.classList.remove('active');
                    form.style.display = 'none';
                });
                
                const targetForm = document.getElementById(method === 'credit_card' ? 'stripeForm' : 
                                                         method === 'bank_transfer' ? 'bankTransferInstructions' : 
                                                         'codInstructions');
                if (targetForm) {
                    targetForm.style.display = 'block';
                    setTimeout(() => targetForm.classList.add('active'), 10);
                }
                
                // Update button text
                if (method === 'credit_card') {
                    buttonText.textContent = `Pay with Card - R ${grandTotal.toFixed(2)}`;
                } else {
                    buttonText.textContent = `Complete Order - R ${grandTotal.toFixed(2)}`;
                }
            }
        });
        
        // Add click handler to entire card
        option.addEventListener('click', function(e) {
            if (e.target.type !== 'radio') {
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            }
        });
    });
    
    // Card number formatting
    const cardNumberInput = document.getElementById('card_number');
    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let matches = value.match(/\d{4,16}/g);
            let match = matches && matches[0] || '';
            let parts = [];
            
            for (let i = 0, len = match.length; i < len; i += 4) {
                parts.push(match.substring(i, i + 4));
            }
            
            if (parts.length) {
                e.target.value = parts.join(' ');
            } else {
                e.target.value = value;
            }
            
            // Validate card type
            validateCardType(value);
        });
    }
    
    // Expiry date formatting
    const expiryDateInput = document.getElementById('expiry_date');
    if (expiryDateInput) {
        expiryDateInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            
            // Validate expiry date
            validateExpiryDate(value);
        });
    }
    
    // CVC validation
    const cvcInput = document.getElementById('cvc');
    if (cvcInput) {
        cvcInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '').substring(0, 4);
        });
    }
    
    // Form submission
    checkoutForm.addEventListener('submit', function(e) {
        const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
        
        if (!selectedPayment) {
            e.preventDefault();
            showNotification('Please select a payment method.', 'error');
            return;
        }
        
        if (selectedPayment.value === 'credit_card') {
            if (!validateCardForm()) {
                e.preventDefault();
                return;
            }
        }
        
        // Show loading state
        submitButton.classList.add('loading');
        submitButton.disabled = true;
        
        // Simulate processing for demo
        setTimeout(() => {
            submitButton.classList.remove('loading');
            submitButton.disabled = false;
        }, 2000);
    });
    
    // Validation functions
    function validateCardForm() {
        const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
        const expiryDate = document.getElementById('expiry_date').value;
        const cvc = document.getElementById('cvc').value;
        const cardName = document.getElementById('card_name').value;
        
        if (!cardNumber || !expiryDate || !cvc || !cardName) {
            showNotification('Please fill in all card details.', 'error');
            return false;
        }
        
        if (cardNumber.length < 16) {
            showNotification('Please enter a valid card number.', 'error');
            return false;
        }
        
        if (!expiryDate.match(/^\d{2}\/\d{2}$/)) {
            showNotification('Please enter a valid expiry date (MM/YY).', 'error');
            return false;
        }
        
        if (cvc.length < 3) {
            showNotification('Please enter a valid CVC.', 'error');
            return false;
        }
        
        return true;
    }
    
    function validateCardType(cardNumber) {
        // Simple card type detection for UI feedback
        const cardTypes = {
            visa: /^4/,
            mastercard: /^5[1-5]/,
            amex: /^3[47]/
        };
        
        // You could add visual feedback for card type here
    }
    
    function validateExpiryDate(value) {
        if (value.length >= 4) {
            const month = parseInt(value.substring(0, 2));
            const year = parseInt('20' + value.substring(2, 4));
            const currentDate = new Date();
            const currentYear = currentDate.getFullYear();
            const currentMonth = currentDate.getMonth() + 1;
            
            if (month < 1 || month > 12) {
                showNotification('Please enter a valid month (01-12).', 'error');
                return false;
            }
            
            if (year < currentYear || (year === currentYear && month < currentMonth)) {
                showNotification('This card has expired.', 'error');
                return false;
            }
        }
        return true;
    }
    
    function showNotification(message, type) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification ${type} slide-in`;
        notification.innerHTML = `
            <div class="notification-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    ${type === 'error' ? 
                        '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>' :
                        '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="8"/>'
                    }
                </svg>
            </div>
            <div class="notification-content">
                <strong>${type === 'error' ? 'Error' : 'Notice'}</strong>
                <p>${message}</p>
            </div>
        `;
        
        // Add to page
        document.querySelector('.page-content').prepend(notification);
        
        // Remove after 5 seconds
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
    
    // Auto-focus first empty required field
    const firstEmptyField = document.querySelector('input:required:invalid');
    if (firstEmptyField) {
        firstEmptyField.focus();
    }
});
</script>

<?php include 'includes/footer.php'; ?>