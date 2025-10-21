<?php
include 'includes/header.php';
include_once 'includes/Database.php';
include_once 'includes/Auth.php';

// Check if user is logged in
if (!Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user = Auth::getCurrentUser();

// Get order ID from URL
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$orderId) {
    header('Location: profile.php?tab=orders');
    exit;
}

try {
    // Get the order details
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception("Order not found");
    }
    
    // Check if current user owns this order or is admin
    $userId = $user['id'] ?? $user['user_id'] ?? null;
    $userRole = $user['role'] ?? 'customer';
    if ($order['user_id'] != $userId && $userRole !== 'admin') {
        throw new Exception("Access denied");
    }
    
    // Get user details
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$order['user_id']]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    echo "<div class='container'><div class='alert alert-danger'>Error: " . $e->getMessage() . "</div></div>";
    include 'includes/footer.php';
    exit;
}

// Fetch order items with flexible column handling
try {
    $stmt = $db->prepare("
        SELECT oi.*, p.name, p.description, p.image_url, p.price as product_price 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $orderItems = [];
}

// Calculate totals with flexible price column detection
$subtotal = 0;
foreach ($orderItems as &$item) {
    // Try different possible price column names
    $unitPrice = $item['unit_price'] ?? $item['price'] ?? $item['product_price'] ?? 0;
    $quantity = $item['quantity'] ?? 1;
    $itemTotal = $unitPrice * $quantity;
    $subtotal += $itemTotal;
    
    // Add calculated values to item for display
    $item['calculated_unit_price'] = $unitPrice;
    $item['calculated_total'] = $itemTotal;
}

// Determine user's name - try different possible column names
$userName = $customer['name'] ?? $customer['username'] ?? $customer['full_name'] ?? 'Customer';
$userEmail = $customer['email'] ?? 'No email provided';
$userPhone = $customer['phone'] ?? $customer['phone_number'] ?? 'No phone provided';
$userAddress = $customer['address'] ?? $customer['shipping_address'] ?? 'No address provided';

// Calculate shipping and totals
$shippingFee = $order['shipping_fee'] ?? ($subtotal >= 1000 ? 0 : 50);
$grandTotal = $subtotal + $shippingFee;

// Get order status and payment details
$orderStatus = $order['status'] ?? 'pending';
$paymentMethod = $order['payment_method'] ?? $order['payment_details'] ?? 'credit_card';
$paymentStatus = $order['payment_status'] ?? 'pending';

// If payment_method is JSON, decode it
if (is_string($paymentMethod) && strpos($paymentMethod, '{') === 0) {
    $paymentData = json_decode($paymentMethod, true);
    $paymentMethod = $paymentData['method'] ?? 'credit_card';
    $paymentStatus = $paymentData['status'] ?? 'pending';
}
?>

<div class="page-header">
    <div class="container">
        <h1>Invoice #<?php echo $orderId; ?></h1>
        <p>Order Date: <?php echo date('F j, Y', strtotime($order['created_at'] ?? $order['order_date'] ?? 'now')); ?></p>
    </div>
</div>

<div class="container page-content">
    <div class="invoice-container">
        <!-- Invoice Header -->
        <div class="invoice-header">
            <div class="company-info">
                <h2>TechShop</h2>
                <p>8077 Ext 33,</p>
                <p>Suncity,</p>
                <p>Ermelo, 2350</p>
                <p>South Africa</p>
                <p>Phone: +27 36 682 5103</p>
                <p>Email: hendry9123@icloud.com</p>
                <p>Website: www.techshop.co.za</p>
            </div>
            <div class="invoice-info">
                <h1>INVOICE</h1>
                <div class="invoice-meta">
                    <div class="meta-item">
                        <span>Invoice Number:</span>
                        <strong>#<?php echo $orderId; ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Order Date:</span>
                        <strong><?php echo date('M j, Y', strtotime($order['created_at'] ?? $order['order_date'] ?? 'now')); ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Due Date:</span>
                        <strong><?php echo date('M j, Y', strtotime(($order['created_at'] ?? $order['order_date'] ?? 'now') . ' + 7 days')); ?></strong>
                    </div>
                    <div class="meta-item">
                        <span>Order Status:</span>
                        <span class="status-badge status-<?php echo strtolower($orderStatus); ?>">
                            <?php echo htmlspecialchars(ucfirst($orderStatus)); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Parties -->
        <div class="invoice-parties">
            <div class="bill-to">
                <h3>Bill To:</h3>
                <p><strong><?php echo htmlspecialchars($userName); ?></strong></p>
                <p><?php echo htmlspecialchars($userEmail); ?></p>
                <p><?php echo htmlspecialchars($userPhone); ?></p>
                <p><?php echo nl2br(htmlspecialchars($userAddress)); ?></p>
            </div>
            <div class="ship-to">
                <h3>Ship To:</h3>
                <p><strong><?php echo htmlspecialchars($userName); ?></strong></p>
                <p><?php echo nl2br(htmlspecialchars($userAddress)); ?></p>
            </div>
        </div>

        <!-- Order Items Table -->
        <div class="invoice-items">
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Description</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orderItems)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--secondary-color); padding: 2rem;">
                            No items found in this order.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td>
                            <div class="item-description">
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($item['description'] ?: 'No description available'); ?></td>
                        <td><?php echo $item['quantity'] ?? 1; ?></td>
                        <td>R <?php echo number_format($item['calculated_unit_price'], 2); ?></td>
                        <td><strong>R <?php echo number_format($item['calculated_total'], 2); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Invoice Totals -->
        <div class="invoice-totals">
            <div class="totals-grid">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>R <?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Shipping Fee:</span>
                    <span>
                        <?php if ($shippingFee == 0): ?>
                        <span style="color: var(--success-color); font-weight: 600;">FREE</span>
                        <?php else: ?>
                        R <?php echo number_format($shippingFee, 2); ?>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if ($shippingFee == 0 && $subtotal > 0): ?>
                <div class="total-row discount">
                    <span>Shipping Discount:</span>
                    <span>- R 50.00</span>
                </div>
                <?php endif; ?>
                <div class="total-row grand-total">
                    <span>Total Amount:</span>
                    <span>R <?php echo number_format($grandTotal, 2); ?></span>
                </div>
            </div>
        </div>

        <!-- Payment Information -->
        <div class="payment-info">
            <h3>Payment Information</h3>
            <div class="payment-details">
                <div class="payment-method">
                    <strong>Payment Method:</strong>
                    <span>
                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $paymentMethod))); ?>
                    </span>
                </div>
                <div class="payment-status">
                    <strong>Payment Status:</strong>
                    <span class="status-badge status-<?php echo strtolower($paymentStatus); ?>">
                        <?php echo htmlspecialchars(ucfirst($paymentStatus)); ?>
                    </span>
                </div>
            </div>
            <?php if ($paymentMethod === 'bank_transfer'): ?>
            <div class="bank-details" style="margin-top: 1rem; padding: 1rem; background: white; border-radius: 8px;">
                <strong>Bank Transfer Details:</strong>
                <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem;">
                    Standard Bank | Account: 012 345 6789 | Branch: 051001 | Reference: ORDER-<?php echo $orderId; ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Invoice Footer -->
        <div class="invoice-footer">
            <div class="terms">
                <h4>Terms & Conditions</h4>
                <p>Payment is due within 7 days of invoice date. Late payments may be subject to fees. All prices include VAT where applicable. Goods remain the property of TechShop until paid in full.</p>
            </div>
            <div class="notes">
                <h4>Customer Notes</h4>
                <p>Thank you for choosing TechShop! If you have any questions about this invoice or your order, please contact our customer support team.</p>
            </div>
        </div>

        <!-- Thank You Section -->
        <div class="thank-you">
            <p>Thank you for your business!</p>
        </div>

        <!-- Invoice Actions -->
        <div class="invoice-actions">
            <button onclick="window.print()" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                Print Invoice
            </button>
            <a href="profile.php?tab=orders" class="btn btn-secondary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Orders
            </a>
        </div>
    </div>
</div>

<style>
/* Your existing CSS styles remain the same */
.invoice-container {
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    padding: 3rem;
    margin-bottom: 2rem;
}

.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 3rem;
    padding-bottom: 2rem;
    border-bottom: 3px solid var(--primary-color);
}

.company-info h2 {
    color: var(--primary-color);
    margin: 0 0 1rem 0;
    font-size: 2rem;
    font-weight: 700;
}

.invoice-info h1 {
    margin: 0 0 1.5rem 0;
    color: var(--dark-color);
    font-size: 2.5rem;
    font-weight: 800;
    text-align: right;
}

.invoice-parties {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    margin-bottom: 3rem;
    padding: 2rem;
    background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
    border-radius: 12px;
    border: 1px solid #e0e7ff;
}

.invoice-items {
    margin-bottom: 3rem;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.invoice-table th {
    background: linear-gradient(135deg, var(--primary-color), #5a67d8);
    color: white;
    padding: 1.25rem 1.5rem;
    text-align: left;
    font-weight: 600;
    font-size: 0.95rem;
}

.invoice-table td {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid #f1f3f4;
    color: var(--dark-color);
}

.invoice-totals {
    margin-bottom: 3rem;
    display: flex;
    justify-content: flex-end;
}

.totals-grid {
    max-width: 400px;
    width: 100%;
    background: #f8f9ff;
    border-radius: 12px;
    padding: 2rem;
    border: 1px solid #e0e7ff;
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;
    color: var(--secondary-color);
    font-size: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.total-row.grand-total {
    border-top: 2px solid var(--primary-color);
    border-bottom: none;
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--dark-color);
    margin-top: 0.5rem;
    padding-top: 1.5rem;
}

.payment-info {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 3rem;
    border: 1px solid #ffeaa7;
}

.status-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: capitalize;
    display: inline-block;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-processing { background: #cce7ff; color: #004085; }
.status-shipped { background: #d1ecf1; color: #0c5460; }
.status-delivered { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #721c24; }

.invoice-footer {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    margin-bottom: 3rem;
    padding-top: 2rem;
    border-top: 1px solid #e9ecef;
}

.thank-you {
    text-align: center;
    padding: 3rem 2rem;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    border-radius: 16px;
    margin-top: 2rem;
}

.invoice-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 1px solid #e9ecef;
}

@media (max-width: 768px) {
    .invoice-container {
        padding: 1rem;
    }
    
    .invoice-header {
        flex-direction: column;
        gap: 2rem;
    }
    
    .invoice-info h1 {
        text-align: left;
    }
    
    .invoice-parties, .invoice-footer {
        grid-template-columns: 1fr;
    }
    
    .invoice-actions {
        flex-direction: column;
    }
}

@media print {
    .header, .footer, .invoice-actions, .page-header {
        display: none !important;
    }
    
    .invoice-container {
        box-shadow: none;
        padding: 0;
        margin: 0;
    }
    
    body {
        background: white !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>