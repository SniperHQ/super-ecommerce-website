<?php
include 'includes/header.php';

// Check if user is logged in
if (!Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = Auth::getCurrentUser();

// If user data is not available, redirect to login
if (!$user) {
    header('Location: login.php');
    exit;
}

// Get additional user info from database if needed
$database = new Database();
$db = $database->getConnection();

$userQuery = $db->prepare("SELECT first_name, last_name, email, phone, address, created_at FROM users WHERE id = ?");
$userQuery->execute([$user['id']]);
$userDetails = $userQuery->fetch(PDO::FETCH_ASSOC);

// Get user orders
try {
    $ordersQuery = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $ordersQuery->execute([$user['id']]);
    $orders = $ordersQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $orders = [];
}

// Get order items for each order
$orderItems = [];
foreach ($orders as $order) {
    try {
        $itemsQuery = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemsQuery->execute([$order['id']]);
        $orderItems[$order['id']] = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $orderItems[$order['id']] = [];
    }
}

// Get user's messages with admin replies
try {
    $userMessagesQuery = $db->prepare("
        SELECT * FROM messages 
        WHERE user_id = ? OR email = ?
        ORDER BY created_at DESC
    ");
    $userMessagesQuery->execute([$user['id'], $user['email']]);
    $userMessages = $userMessagesQuery->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as seen when user views them
    if (!empty($userMessages)) {
        $unseenMessages = array_filter($userMessages, function($msg) {
            return $msg['status'] === 'replied' && empty($msg['seen_at']);
        });
        
        if (!empty($unseenMessages)) {
            $messageIds = array_column($unseenMessages, 'id');
            $placeholders = str_repeat('?,', count($messageIds) - 1) . '?';
            $updateQuery = $db->prepare("UPDATE messages SET seen_at = NOW() WHERE id IN ($placeholders)");
            $updateQuery->execute($messageIds);
        }
    }
} catch (Exception $e) {
    $userMessages = [];
}

// Count unseen messages (replied but not seen)
$unseenCount = 0;
foreach ($userMessages as $msg) {
    if ($msg['status'] === 'replied' && empty($msg['seen_at'])) {
        $unseenCount++;
    }
}

// Handle password change
$passwordMessage = '';
$passwordError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Verify current password
    $verifyQuery = $db->prepare("SELECT password FROM users WHERE id = ?");
    $verifyQuery->execute([$user['id']]);
    $userData = $verifyQuery->fetch(PDO::FETCH_ASSOC);
    
    if (password_verify($currentPassword, $userData['password'])) {
        if ($newPassword === $confirmPassword) {
            if (strlen($newPassword) >= 6) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateQuery = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($updateQuery->execute([$hashedPassword, $user['id']])) {
                    $passwordMessage = "Password updated successfully!";
                } else {
                    $passwordError = "Failed to update password. Please try again.";
                }
            } else {
                $passwordError = "Password must be at least 6 characters long.";
            }
        } else {
            $passwordError = "New passwords do not match.";
        }
    } else {
        $passwordError = "Current password is incorrect.";
    }
}

// Handle address update
$addressMessage = '';
$addressError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_address'])) {
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    
    if (!empty($address) && !empty($phone)) {
        $updateQuery = $db->prepare("UPDATE users SET address = ?, phone = ? WHERE id = ?");
        if ($updateQuery->execute([$address, $phone, $user['id']])) {
            $addressMessage = "Address updated successfully!";
            // Refresh user details
            $userQuery->execute([$user['id']]);
            $userDetails = $userQuery->fetch(PDO::FETCH_ASSOC);
        } else {
            $addressError = "Failed to update address. Please try again.";
        }
    } else {
        $addressError = "Please fill in all address fields.";
    }
}

// Combine session data with database data
$fullUserData = array_merge($user, $userDetails);
?>

<div class="page-header">
    <div class="container">
        <div class="header-content">
            <h1>My Profile</h1>
            <p>Manage your account information and preferences</p>
        </div>
    </div>
</div>

<div class="container page-content">
    <div class="profile-container">
        <!-- Sidebar -->
        <div class="profile-sidebar">
            <div class="profile-card">
                <div class="profile-avatar">
                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($fullUserData['name'], 0, 1)); ?>
                    </div>
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($fullUserData['name']); ?></h3>
                        <p class="profile-email"><?php echo htmlspecialchars($fullUserData['email']); ?></p>
                        <?php if (Auth::isAdmin()): ?>
                            <span class="admin-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                </svg>
                                Administrator
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <nav class="profile-nav">
                    <a href="#account" class="profile-nav-link active" data-tab="account">
                        <div class="nav-item-content">
                            <div class="nav-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <span>Account Settings</span>
                        </div>
                    </a>
                    
                    <a href="#orders" class="profile-nav-link" data-tab="orders">
                        <div class="nav-item-content">
                            <div class="nav-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                            </div>
                            <span>My Orders</span>
                            <span class="nav-count"><?php echo count($orders); ?></span>
                        </div>
                    </a>
                    
                    <a href="#messages" class="profile-nav-link" data-tab="messages">
                        <div class="nav-item-content">
                            <div class="nav-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                            </div>
                            <span>My Messages</span>
                            <?php if ($unseenCount > 0): ?>
                                <span class="notification-badge"><?php echo $unseenCount; ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                    
                    <a href="#addresses" class="profile-nav-link" data-tab="addresses">
                        <div class="nav-item-content">
                            <div class="nav-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                            </div>
                            <span>Addresses</span>
                        </div>
                    </a>
                    
                    <a href="#security" class="profile-nav-link" data-tab="security">
                        <div class="nav-item-content">
                            <div class="nav-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </div>
                            <span>Security</span>
                        </div>
                    </a>
                </nav>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="profile-content">
            <!-- Account Tab -->
            <div id="account-tab" class="profile-tab active">
                <div class="content-card">
                    <div class="card-header">
                        <div class="header-title">
                            <h2>Account Information</h2>
                            <p>View and update your personal information</p>
                        </div>
                    </div>
                    
                    <div class="info-grid">
                        <div class="info-card">
                            <div class="info-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <div class="info-content">
                                <label>Full Name</label>
                                <p><?php echo htmlspecialchars($fullUserData['name']); ?></p>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </div>
                            <div class="info-content">
                                <label>Email Address</label>
                                <p><?php echo htmlspecialchars($fullUserData['email']); ?></p>
                            </div>
                        </div>
                        
                        <?php if (!empty($fullUserData['phone'])): ?>
                        <div class="info-card">
                            <div class="info-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </div>
                            <div class="info-content">
                                <label>Phone Number</label>
                                <p><?php echo htmlspecialchars($fullUserData['phone']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-card">
                            <div class="info-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                            </div>
                            <div class="info-content">
                                <label>Account Type</label>
                                <p class="account-type <?php echo $fullUserData['is_admin'] ? 'admin' : 'customer'; ?>">
                                    <?php echo $fullUserData['is_admin'] ? 'Administrator' : 'Customer'; ?>
                                </p>
                            </div>
                        </div>
                        
                        <?php if (!empty($fullUserData['created_at'])): ?>
                        <div class="info-card">
                            <div class="info-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                            </div>
                            <div class="info-content">
                                <label>Member Since</label>
                                <p><?php echo date('F j, Y', strtotime($fullUserData['created_at'])); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="quick-actions-section">
                        <h3>Quick Actions</h3>
                        <div class="action-grid">
                            <a href="products.php" class="action-card">
                                <div class="action-icon">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="9" cy="21" r="1"></circle>
                                        <circle cx="20" cy="21" r="1"></circle>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                    </svg>
                                </div>
                                <span>Continue Shopping</span>
                            </a>
                            
                            <a href="cart.php" class="action-card">
                                <div class="action-icon">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="9" cy="21" r="1"></circle>
                                        <circle cx="20" cy="21" r="1"></circle>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                    </svg>
                                </div>
                                <span>View Cart</span>
                            </a>
                            
                            <?php if (Auth::isAdmin()): ?>
                                <a href="admin/" class="action-card admin-action">
                                    <div class="action-icon">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        </svg>
                                    </div>
                                    <span>Admin Panel</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Orders Tab -->
            <div id="orders-tab" class="profile-tab">
                <div class="content-card">
                    <div class="card-header">
                        <div class="header-title">
                            <h2>My Orders</h2>
                            <p>Your order history and tracking information</p>
                        </div>
                    </div>
                    
                    <?php if (empty($orders)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <circle cx="9" cy="21" r="1"></circle>
                                    <circle cx="20" cy="21" r="1"></circle>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                </svg>
                            </div>
                            <h3>No Orders Yet</h3>
                            <p>You haven't placed any orders yet.</p>
                            <a href="products.php" class="btn btn-primary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="9" cy="21" r="1"></circle>
                                    <circle cx="20" cy="21" r="1"></circle>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                </svg>
                                Start Shopping
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($orders as $order): 
                                $statusColors = [
                                    'pending' => 'status-pending',
                                    'processing' => 'status-processing',
                                    'shipped' => 'status-shipped',
                                    'delivered' => 'status-delivered',
                                    'cancelled' => 'status-cancelled'
                                ];
                                $statusClass = $statusColors[$order['status']] ?? 'status-pending';
                                $items = $orderItems[$order['id']] ?? [];
                                
                                // Generate tracking data based on order status
                                $trackingSteps = [
                                    ['status' => 'ordered', 'label' => 'Order Placed', 'active' => true],
                                    ['status' => 'confirmed', 'label' => 'Confirmed', 'active' => in_array($order['status'], ['confirmed', 'processing', 'shipped', 'delivered'])],
                                    ['status' => 'processing', 'label' => 'Processing', 'active' => in_array($order['status'], ['processing', 'shipped', 'delivered'])],
                                    ['status' => 'shipped', 'label' => 'Shipped', 'active' => in_array($order['status'], ['shipped', 'delivered'])],
                                    ['status' => 'delivered', 'label' => 'Delivered', 'active' => $order['status'] === 'delivered']
                                ];
                                
                                // Calculate progress percentage
                                $activeSteps = array_filter($trackingSteps, function($step) { return $step['active']; });
                                $progress = (count($activeSteps) / count($trackingSteps)) * 100;
                            ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <div class="order-info">
                                        <h4>Order #<?php echo $order['id']; ?></h4>
                                        <div class="order-meta">
                                            <span class="order-date">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <polyline points="12 6 12 12 16 14"></polyline>
                                                </svg>
                                                <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                                            </span>
                                            <span class="order-items">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                                </svg>
                                                <?php echo count($items); ?> items
                                            </span>
                                        </div>
                                    </div>
                                    <div class="order-summary">
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                        <p class="order-total">R <?php echo number_format($order['total_amount'], 2); ?></p>
                                    </div>
                                </div>
                                
                                <!-- Order Tracking Progress -->
                                <div class="order-tracking">
                                    <div class="tracking-header">
                                        <h5>Order Progress</h5>
                                        <span class="progress-text"><?php echo round($progress); ?>% Complete</span>
                                    </div>
                                    <div class="tracking-progress">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                        <div class="tracking-steps">
                                            <?php foreach ($trackingSteps as $step): ?>
                                            <div class="tracking-step <?php echo $step['active'] ? 'active' : ''; ?>">
                                                <div class="step-marker">
                                                    <?php if ($step['active']): ?>
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                                        </svg>
                                                    <?php else: ?>
                                                        <div class="step-dot"></div>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="step-label"><?php echo $step['label']; ?></span>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($items)): ?>
                                <div class="order-items-section">
                                    <h5>Order Items</h5>
                                    <div class="items-grid">
                                        <?php foreach ($items as $item): ?>
                                        <div class="order-item">
                                            <div class="item-icon">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                    <polyline points="21 15 16 10 5 21"></polyline>
                                                </svg>
                                            </div>
                                            <div class="item-details">
                                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                <span>Qty: <?php echo $item['quantity']; ?></span>
                                            </div>
                                            <div class="item-price">R <?php echo number_format($item['price'], 2); ?></div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="order-footer">
                                    <div class="order-actions">
                                        <button class="btn btn-primary track-order-btn" data-order-id="<?php echo $order['id']; ?>">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                            Track Order
                                        </button>
                                        
                                        <a href="#" class="btn btn-outline view-invoice-btn" data-order-id="<?php echo $order['id']; ?>">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                                <polyline points="10 9 9 9 8 9"></polyline>
                                            </svg>
                                            View Invoice
                                        </a>
                                        
                                        <?php if ($order['status'] === 'delivered'): ?>
                                            <button class="btn btn-outline reorder-btn" data-order-id="<?php echo $order['id']; ?>">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 4v6h6"></path>
                                                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                                                </svg>
                                                Reorder
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <span class="payment-method">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                                            <line x1="1" y1="10" x2="23" y2="10"></line>
                                        </svg>
                                        <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Messages Tab -->
            <div id="messages-tab" class="profile-tab">
                <div class="content-card">
                    <div class="card-header">
                        <div class="header-title">
                            <h2>My Messages</h2>
                            <p>Your conversation history with admin</p>
                        </div>
                    </div>
                    
                    <?php if (empty($userMessages)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                            </div>
                            <h3>No Messages Yet</h3>
                            <p>You haven't sent any messages to admin yet.</p>
                            <a href="contact.php" class="btn btn-primary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="22" y1="2" x2="11" y2="13"></line>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                </svg>
                                Contact Admin
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="messages-list">
                            <?php foreach ($userMessages as $msg): 
                                $isNew = $msg['status'] === 'replied' && empty($msg['seen_at']);
                            ?>
                            <div class="message-thread <?php echo $isNew ? 'new-message' : ''; ?>">
                                <?php if ($isNew): ?>
                                    <div class="new-message-banner">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="12"></line>
                                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                        </svg>
                                        New Reply from Admin!
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Original Message -->
                                <div class="message user-message">
                                    <div class="message-header">
                                        <strong>You</strong>
                                        <span class="message-time">
                                            <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div class="message-subject">
                                        <?php echo htmlspecialchars($msg['subject']); ?>
                                    </div>
                                    <div class="message-content">
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                    </div>
                                </div>
                                
                                <!-- Admin Reply -->
                                <?php if (!empty($msg['admin_reply'])): ?>
                                    <div class="message admin-message">
                                        <div class="message-header">
                                            <strong>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                                </svg>
                                                Admin Response
                                            </strong>
                                            <span class="message-time">
                                                <?php echo date('M j, Y g:i A', strtotime($msg['replied_at'])); ?>
                                                <?php if ($msg['seen_at']): ?>
                                                    <br><em>Seen: <?php echo date('M j, Y g:i A', strtotime($msg['seen_at'])); ?></em>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="message-content">
                                            <?php echo nl2br(htmlspecialchars($msg['admin_reply'])); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="message pending-message">
                                        <div class="message-content">
                                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                            </svg>
                                            <div>
                                                <strong>Waiting for admin response...</strong>
                                                <p>We'll get back to you as soon as possible.</p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Status -->
                                <div class="message-status">
                                    <span class="status-badge <?php echo $msg['status'] == 'replied' ? 'status-delivered' : 'status-pending'; ?>">
                                        <?php echo ucfirst($msg['status']); ?>
                                        <?php if ($msg['status'] == 'replied' && empty($msg['seen_at'])): ?>
                                            (New)
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="action-center">
                            <a href="contact.php" class="btn btn-primary">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="22" y1="2" x2="11" y2="13"></line>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                </svg>
                                Send New Message
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Addresses Tab -->
            <div id="addresses-tab" class="profile-tab">
                <div class="content-card">
                    <div class="card-header">
                        <div class="header-title">
                            <h2>My Addresses</h2>
                            <p>Manage your shipping addresses</p>
                        </div>
                    </div>
                    
                    <?php if ($addressMessage): ?>
                        <div class="alert alert-success">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                            <?php echo htmlspecialchars($addressMessage); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($addressError): ?>
                        <div class="alert alert-error">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="15" y1="9" x2="9" y2="15"></line>
                                <line x1="9" y1="9" x2="15" y2="15"></line>
                            </svg>
                            <?php echo htmlspecialchars($addressError); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="address-form">
                        <input type="hidden" name="update_address" value="1">
                        
                        <div class="form-group">
                            <label for="phone">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                Phone Number *
                            </label>
                            <input type="tel" id="phone" name="phone" required 
                                   value="<?php echo htmlspecialchars($fullUserData['phone'] ?? ''); ?>"
                                   placeholder="Enter your phone number">
                        </div>
                        
                        <div class="form-group">
                            <label for="address">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                Shipping Address *
                            </label>
                            <textarea id="address" name="address" required rows="4" 
                                      placeholder="Enter your complete shipping address"><?php echo htmlspecialchars($fullUserData['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                    <polyline points="7 3 7 8 15 8"></polyline>
                                </svg>
                                Update Address
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Security Tab -->
            <div id="security-tab" class="profile-tab">
                <div class="content-card">
                    <div class="card-header">
                        <div class="header-title">
                            <h2>Security Settings</h2>
                            <p>Change your password and security preferences</p>
                        </div>
                    </div>
                    
                    <?php if ($passwordMessage): ?>
                        <div class="alert alert-success">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                            <?php echo htmlspecialchars($passwordMessage); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($passwordError): ?>
                        <div class="alert alert-error">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="15" y1="9" x2="9" y2="15"></line>
                                <line x1="9" y1="9" x2="15" y2="15"></line>
                            </svg>
                            <?php echo htmlspecialchars($passwordError); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="security-form">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group">
                            <label for="current_password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                Current Password *
                            </label>
                            <input type="password" id="current_password" name="current_password" required 
                                   placeholder="Enter your current password">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                                </svg>
                                New Password *
                            </label>
                            <input type="password" id="new_password" name="new_password" required 
                                   placeholder="Enter your new password">
                            <small>Password must be at least 6 characters long.</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="8.5" cy="7" r="4"></circle>
                                    <polyline points="17 11 19 13 23 9"></polyline>
                                </svg>
                                Confirm New Password *
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password" required 
                                   placeholder="Confirm your new password">
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                    <polyline points="7 3 7 8 15 8"></polyline>
                                </svg>
                                Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Tracking Modal -->
<div id="tracking-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Order Tracking</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div id="tracking-details">
                <!-- Tracking details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabLinks = document.querySelectorAll('.profile-nav-link');
    const tabs = document.querySelectorAll('.profile-tab');
    
    tabLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all tabs and links
            tabLinks.forEach(l => l.classList.remove('active'));
            tabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            const tabId = this.getAttribute('data-tab') + '-tab';
            document.getElementById(tabId).classList.add('active');
        });
    });
    
    // View invoice functionality
    const viewInvoiceBtns = document.querySelectorAll('.view-invoice-btn');
    viewInvoiceBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            window.open(`invoice.php?order_id=${orderId}`, '_blank');
        });
    });
    
    // Add smooth animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe cards for animation
    document.querySelectorAll('.content-card, .order-card, .info-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
});
</script>

<style>
/* Enhanced Profile Styles */
:root {
    --primary-color: #007bff;
    --primary-light: #e3f2fd;
    --secondary-color: #6c757d;
    --success-color: #28a745;
    --danger-color: #dc3545;
    --warning-color: #ffc107;
    --info-color: #17a2b8;
    --dark-color: #343a40;
    --light-color: #f8f9fa;
    --white: #ffffff;
    --border-color: #e9ecef;
    --text-dark: #2c3e50;
    --text-light: #6c757d;
    --shadow-light: 0 2px 15px rgba(0,0,0,0.08);
    --shadow-medium: 0 5px 20px rgba(0,0,0,0.12);
    --shadow-heavy: 0 10px 30px rgba(0,0,0,0.15);
    --border-radius: 12px;
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.page-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, #0056b3 100%);
    color: white;
    padding: 3rem 0;
    margin-bottom: 2rem;
}

.header-content {
    text-align: center;
}

.header-content h1 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.header-content p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin: 0;
}

.profile-container {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 2rem;
    margin: 2rem 0;
}

.profile-sidebar {
    position: sticky;
    top: 2rem;
    height: fit-content;
}

.profile-card {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
    backdrop-filter: blur(10px);
}

.profile-avatar {
    text-align: center;
    margin-bottom: 2rem;
}

.avatar-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    font-weight: bold;
    margin: 0 auto 1rem;
    border: 4px solid var(--white);
    box-shadow: var(--shadow-medium);
}

.profile-info h3 {
    margin: 0 0 0.5rem 0;
    color: var(--text-dark);
    font-size: 1.3rem;
}

.profile-email {
    color: var(--text-light);
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.admin-badge {
    background: linear-gradient(135deg, var(--success-color), #1e7e34);
    color: white;
    padding: 0.4rem 1rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.profile-nav {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.profile-nav-link {
    display: block;
    padding: 1rem 1.25rem;
    border-radius: 10px;
    color: var(--text-dark);
    text-decoration: none;
    transition: var(--transition);
    border: none;
    background: none;
    cursor: pointer;
}

.profile-nav-link:hover {
    background: var(--primary-light);
    color: var(--primary-color);
    transform: translateX(5px);
}

.profile-nav-link.active {
    background: var(--primary-color);
    color: white;
    box-shadow: var(--shadow-light);
}

.nav-item-content {
    display: flex;
    align-items: center;
    gap: 1rem;
    position: relative;
}

.nav-icon {
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nav-count, .notification-badge {
    margin-left: auto;
    background: var(--text-light);
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 12px;
    font-size: 0.75rem;
    min-width: 24px;
    text-align: center;
    font-weight: 600;
}

.notification-badge {
    background: var(--danger-color);
}

.profile-nav-link.active .nav-count {
    background: rgba(255,255,255,0.2);
}

.profile-content {
    min-height: 600px;
}

.profile-tab {
    display: none;
    animation: fadeInUp 0.6s ease;
}

.profile-tab.active {
    display: block;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.content-card {
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
    overflow: hidden;
    transition: var(--transition);
}

.content-card:hover {
    box-shadow: var(--shadow-medium);
    transform: translateY(-2px);
}

.card-header {
    padding: 2.5rem 2.5rem 1.5rem;
    border-bottom: 1px solid var(--border-color);
    background: linear-gradient(135deg, var(--white) 0%, var(--light-color) 100%);
}

.header-title h2 {
    margin: 0 0 0.5rem 0;
    color: var(--text-dark);
    font-size: 1.8rem;
    font-weight: 700;
}

.header-title p {
    margin: 0;
    color: var(--text-light);
    font-size: 1rem;
}

/* Info Grid */
.info-grid {
    padding: 2rem 2.5rem;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.info-card {
    display: flex;
    align-items: flex-start;
    gap: 1.25rem;
    padding: 1.5rem;
    background: var(--light-color);
    border-radius: 10px;
    border-left: 4px solid var(--primary-color);
    transition: var(--transition);
}

.info-card:hover {
    background: var(--primary-light);
    transform: translateY(-2px);
    box-shadow: var(--shadow-light);
}

.info-icon {
    padding: 0.75rem;
    background: var(--white);
    border-radius: 10px;
    border: 1px solid var(--border-color);
    color: var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
}

.info-content label {
    display: block;
    font-size: 0.8rem;
    color: var(--text-light);
    margin-bottom: 0.5rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-content p {
    margin: 0;
    font-weight: 600;
    color: var(--text-dark);
    font-size: 1.1rem;
}

.account-type.admin {
    color: var(--success-color);
    font-weight: 700;
}

.account-type.customer {
    color: var(--primary-color);
    font-weight: 600;
}

/* Quick Actions */
.quick-actions-section {
    padding: 0 2.5rem 2.5rem;
}

.quick-actions-section h3 {
    margin: 0 0 1.5rem 0;
    color: var(--text-dark);
    font-size: 1.3rem;
}

.action-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.25rem;
}

.action-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    padding: 2rem 1rem;
    background: var(--light-color);
    border-radius: 10px;
    text-decoration: none;
    color: var(--text-dark);
    transition: var(--transition);
    border: 2px solid transparent;
    text-align: center;
}

.action-card:hover {
    background: var(--white);
    border-color: var(--primary-color);
    color: var(--primary-color);
    transform: translateY(-3px);
    box-shadow: var(--shadow-medium);
}

.action-icon {
    padding: 1rem;
    background: var(--white);
    border-radius: 12px;
    border: 2px solid var(--border-color);
    color: var(--primary-color);
    transition: var(--transition);
}

.action-card:hover .action-icon {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}

.action-card.admin-action {
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    color: white;
}

.action-card.admin-action:hover {
    background: linear-gradient(135deg, #0056b3, var(--primary-color));
    color: white;
    transform: translateY(-3px);
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.75rem;
    border: none;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.btn:hover::before {
    left: 100%;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    color: white;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.btn-primary:hover {
    background: linear-gradient(135deg, #0056b3, #004085);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
}

.btn-outline {
    background: transparent;
    border: 2px solid var(--border-color);
    color: var(--text-dark);
}

.btn-outline:hover {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
    transform: translateY(-2px);
}

/* Orders List */
.orders-list {
    padding: 2rem 2.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.order-card {
    border: 1px solid var(--border-color);
    border-radius: 12px;
    overflow: hidden;
    transition: var(--transition);
    background: var(--white);
}

.order-card:hover {
    box-shadow: var(--shadow-medium);
    transform: translateY(-2px);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 1.5rem;
    background: var(--light-color);
    border-bottom: 1px solid var(--border-color);
}

.order-info h4 {
    margin: 0 0 0.75rem 0;
    color: var(--text-dark);
    font-size: 1.2rem;
}

.order-meta {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.order-date, .order-items {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0;
    font-size: 0.9rem;
    color: var(--text-light);
}

.order-summary {
    text-align: right;
}

.order-total {
    font-size: 1.3rem;
    font-weight: bold;
    color: var(--primary-color);
    margin: 0.5rem 0 0;
}

.status-badge {
    padding: 0.5rem 1.25rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-processing { background: #cce7ff; color: #004085; }
.status-shipped { background: #d1ecf1; color: #0c5460; }
.status-delivered { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #721c24; }

/* Order Tracking */
.order-tracking {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    background: var(--light-color);
}

.tracking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.tracking-header h5 {
    margin: 0;
    color: var(--text-dark);
    font-size: 1.1rem;
}

.progress-text {
    font-size: 0.9rem;
    color: var(--text-light);
    font-weight: 600;
}

.tracking-progress {
    position: relative;
}

.progress-bar {
    height: 8px;
    background: var(--border-color);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 2rem;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-color), var(--success-color));
    border-radius: 4px;
    transition: width 0.8s ease;
}

.tracking-steps {
    display: flex;
    justify-content: space-between;
    position: relative;
}

.tracking-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    flex: 1;
}

.tracking-step.active .step-label {
    color: var(--text-dark);
    font-weight: 600;
}

.step-marker {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--white);
    border: 2px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.75rem;
    position: relative;
    z-index: 2;
    transition: var(--transition);
}

.tracking-step.active .step-marker {
    border-color: var(--primary-color);
    background: var(--primary-color);
    color: white;
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.step-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--border-color);
    transition: var(--transition);
}

.tracking-step.active .step-dot {
    background: var(--primary-color);
}

.step-label {
    font-size: 0.8rem;
    color: var(--text-light);
    text-align: center;
    max-width: 80px;
    font-weight: 500;
}

/* Order Items */
.order-items-section {
    padding: 1.5rem;
}

.order-items-section h5 {
    margin: 0 0 1rem 0;
    color: var(--text-dark);
    font-size: 1.1rem;
}

.items-grid {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.order-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--light-color);
    border-radius: 8px;
    transition: var(--transition);
}

.order-item:hover {
    background: var(--primary-light);
}

.item-icon {
    color: var(--primary-color);
    flex-shrink: 0;
}

.item-details {
    flex: 1;
}

.item-details strong {
    display: block;
    margin-bottom: 0.25rem;
    color: var(--text-dark);
}

.item-details span {
    font-size: 0.9rem;
    color: var(--text-light);
}

.item-price {
    font-weight: bold;
    color: var(--primary-color);
    font-size: 1rem;
}

/* Order Footer */
.order-footer {
    padding: 1.5rem;
    background: var(--light-color);
    border-top: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.order-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.payment-method {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: var(--text-light);
    font-weight: 500;
}

/* Empty States */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-light);
}

.empty-icon {
    margin-bottom: 1.5rem;
    opacity: 0.5;
}

.empty-state h3 {
    margin: 0 0 0.5rem 0;
    color: var(--text-dark);
    font-size: 1.5rem;
}

.empty-state p {
    margin: 0 0 2rem 0;
    font-size: 1rem;
}

/* Forms */
.address-form, .security-form {
    padding: 2rem 2.5rem;
}

.form-group {
    margin-bottom: 1.75rem;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    font-weight: 600;
    color: var(--text-dark);
    font-size: 0.95rem;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 1rem 1.25rem;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 1rem;
    transition: var(--transition);
    font-family: inherit;
    background: var(--white);
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    background: var(--white);
}

.form-group textarea {
    height: 120px;
    resize: vertical;
}

.form-group small {
    display: block;
    margin-top: 0.5rem;
    color: var(--text-light);
    font-size: 0.8rem;
}

.form-actions {
    margin-top: 2.5rem;
    text-align: right;
}

/* Alerts */
.alert {
    padding: 1.25rem 1.5rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Messages */
.messages-list {
    padding: 2rem 2.5rem;
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.message-thread {
    border: 1px solid var(--border-color);
    border-radius: 12px;
    overflow: hidden;
    transition: var(--transition);
}

.message-thread.new-message {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.1);
}

.new-message-banner {
    background: var(--primary-color);
    color: white;
    padding: 1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 600;
    font-size: 0.9rem;
}

.message {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
}

.message:last-child {
    border-bottom: none;
}

.user-message {
    background: var(--white);
}

.admin-message {
    background: #f8f9fa;
}

.pending-message {
    background: #fff3cd;
    color: #856404;
}

.message-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.message-header strong {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--text-dark);
}

.message-time {
    font-size: 0.8rem;
    color: var(--text-light);
}

.message-subject {
    font-weight: 600;
    margin-bottom: 0.75rem;
    color: var(--text-dark);
    font-size: 1.1rem;
}

.message-content {
    line-height: 1.6;
    color: var(--text-dark);
}

.pending-message .message-content {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}

.message-status {
    padding: 1.25rem 1.5rem;
    background: var(--light-color);
    text-align: center;
}

.action-center {
    padding: 0 2.5rem 2.5rem;
    text-align: center;
}

/* Modal */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 10000;
    padding: 1rem;
    backdrop-filter: blur(5px);
}

.modal-content {
    background: var(--white);
    border-radius: 16px;
    box-shadow: var(--shadow-heavy);
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.modal-header {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--light-color);
}

.modal-header h3 {
    margin: 0;
    color: var(--text-dark);
    font-size: 1.3rem;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--text-light);
    padding: 0.5rem;
    border-radius: 6px;
    transition: var(--transition);
}

.modal-close:hover {
    color: var(--text-dark);
    background: var(--border-color);
}

.modal-body {
    padding: 2rem;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .profile-container {
        grid-template-columns: 280px 1fr;
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .profile-container {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .profile-sidebar {
        position: static;
    }
    
    .page-header {
        padding: 2rem 0;
    }
    
    .header-content h1 {
        font-size: 2rem;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
        padding: 1.5rem;
    }
    
    .action-grid {
        grid-template-columns: 1fr;
    }
    
    .orders-list {
        padding: 1.5rem;
    }
    
    .order-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .order-summary {
        text-align: center;
    }
    
    .order-footer {
        flex-direction: column;
        align-items: stretch;
    }
    
    .order-actions {
        justify-content: center;
    }
    
    .payment-method {
        justify-content: center;
    }
    
    .tracking-steps {
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .tracking-step {
        flex: 0 0 calc(50% - 0.5rem);
    }
    
    .address-form,
    .security-form {
        padding: 1.5rem;
    }
    
    .card-header {
        padding: 2rem 1.5rem 1rem;
    }
}

@media (max-width: 480px) {
    .tracking-step {
        flex: 0 0 100%;
    }
    
    .order-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include 'includes/footer.php'; ?>