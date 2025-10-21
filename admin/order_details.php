<?php
session_start();

// Check admin access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit;
}

include_once '../includes/config.php';
include_once '../includes/Database.php';

$database = new Database();
$db = $database->getConnection();

$orderId = $_GET['id'];

// First, let's check what columns exist in the users table
try {
    $checkColumns = $db->query("SHOW COLUMNS FROM users LIKE 'name'")->fetch();
    $hasNameColumn = !empty($checkColumns);
    
    $checkColumns = $db->query("SHOW COLUMNS FROM users LIKE 'first_name'")->fetch();
    $hasFirstNameColumn = !empty($checkColumns);
} catch (Exception $e) {
    $hasNameColumn = false;
    $hasFirstNameColumn = false;
}

// Build the query based on available columns
if ($hasNameColumn) {
    $orderQuery = "SELECT o.*, u.name as customer_name, u.email 
                   FROM orders o 
                   LEFT JOIN users u ON o.user_id = u.id 
                   WHERE o.id = ?";
} elseif ($hasFirstNameColumn) {
    $orderQuery = "SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) as customer_name, u.email 
                   FROM orders o 
                   LEFT JOIN users u ON o.user_id = u.id 
                   WHERE o.id = ?";
} else {
    // Fallback - just get the order without customer name
    $orderQuery = "SELECT o.*, u.email 
                   FROM orders o 
                   LEFT JOIN users u ON o.user_id = u.id 
                   WHERE o.id = ?";
}

// Get order details
$orderStmt = $db->prepare($orderQuery);
$orderStmt->execute([$orderId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$itemsQuery = "SELECT oi.* FROM order_items oi WHERE oi.order_id = ?";
$itemsStmt = $db->prepare($itemsQuery);
$itemsStmt->execute([$orderId]);
$orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$subtotal = array_sum(array_column($orderItems, 'total'));
$shipping = $order['total_amount'] - $subtotal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo $order['id']; ?> - TechShop Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --admin-sidebar-bg: #1a1a1a;
            --admin-sidebar-hover: #2d2d2d;
            --admin-header-bg: #2c3e50;
            --admin-accent: #3498db;
            --admin-success: #27ae60;
            --admin-warning: #f39c12;
            --admin-danger: #e74c3c;
            --admin-light: #f8f9fa;
            --admin-border: #e1e5e9;
            --admin-text: #2c3e50;
            --admin-text-light: #6c757d;
            --order-pending: #fff3e0;
            --order-processing: #e3f2fd;
            --order-shipped: #e8f5e8;
            --order-delivered: #f3e5f5;
            --order-cancelled: #ffebee;
        }

        .admin-wrapper {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
        }

        .admin-sidebar {
            width: 260px;
            background: var(--admin-sidebar-bg);
            color: white;
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .admin-logo {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .admin-logo-icon {
            width: 32px;
            height: 32px;
            color: var(--admin-accent);
        }

        .admin-nav {
            padding: 1.5rem 0;
        }

        .admin-nav-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .admin-nav-item:hover {
            background: var(--admin-sidebar-hover);
            color: white;
            border-left-color: var(--admin-accent);
        }

        .admin-nav-item.active {
            background: var(--admin-sidebar-hover);
            color: white;
            border-left-color: var(--admin-accent);
        }

        .nav-icon {
            width: 20px;
            height: 20px;
            opacity: 0.8;
        }

        .admin-main {
            flex: 1;
            background: #f8f9fa;
            overflow-y: auto;
        }

        .admin-header {
            background: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-content {
            padding: 2rem;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .order-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .order-title-icon {
            width: 48px;
            height: 48px;
            background: var(--admin-accent);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .order-meta {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .order-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--admin-text);
            margin: 0;
        }

        .order-date {
            color: var(--admin-text-light);
            font-size: 0.9rem;
        }

        .order-status-badge {
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-pending { background: var(--order-pending); color: #f57c00; }
        .status-processing { background: var(--order-processing); color: #1976d2; }
        .status-shipped { background: var(--order-shipped); color: #388e3c; }
        .status-delivered { background: var(--order-delivered); color: #7b1fa2; }
        .status-cancelled { background: var(--order-cancelled); color: #c62828; }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--admin-light);
        }

        .card-header-icon {
            width: 24px;
            height: 24px;
            color: var(--admin-accent);
        }

        .card-header h3 {
            margin: 0;
            color: var(--admin-text);
            font-size: 1.1rem;
            font-weight: 600;
        }

        .info-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--admin-light);
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: var(--admin-text);
            min-width: 120px;
        }

        .info-value {
            color: var(--admin-text-light);
            text-align: right;
            flex: 1;
        }

        .items-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .items-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--admin-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .items-header h3 {
            margin: 0;
            color: var(--admin-text);
            font-size: 1.1rem;
            font-weight: 600;
        }

        .items-count {
            background: var(--admin-light);
            color: var(--admin-text-light);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .order-items {
            padding: 0;
        }

        .order-item {
            display: flex;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--admin-border);
            transition: background-color 0.3s ease;
        }

        .order-item:hover {
            background: #fafbfc;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 60px;
            height: 60px;
            background: var(--admin-light);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            flex-shrink: 0;
        }

        .item-image-icon {
            width: 24px;
            height: 24px;
            color: var(--admin-text-light);
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: var(--admin-text);
            margin: 0 0 0.25rem 0;
            font-size: 1rem;
        }

        .item-sku {
            color: var(--admin-text-light);
            font-size: 0.875rem;
            margin: 0;
        }

        .item-meta {
            display: flex;
            gap: 2rem;
            margin-top: 0.5rem;
        }

        .item-quantity, .item-price {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--admin-text-light);
            font-size: 0.875rem;
        }

        .item-total {
            text-align: right;
            min-width: 120px;
        }

        .item-total-amount {
            font-weight: 600;
            color: var(--admin-text);
            font-size: 1.1rem;
        }

        .order-summary {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--admin-light);
        }

        .summary-item:last-child {
            border-bottom: none;
            border-top: 2px solid var(--admin-border);
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--admin-text);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .btn-secondary {
            background: var(--admin-text-light);
            color: white;
        }

        .btn-primary {
            background: var(--admin-accent);
            color: white;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        @media (max-width: 1024px) {
            .admin-wrapper {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                height: auto;
            }
            
            .admin-nav {
                display: flex;
                overflow-x: auto;
                padding: 1rem;
            }
            
            .admin-nav-item {
                white-space: nowrap;
                border-left: none;
                border-bottom: 3px solid transparent;
            }
            
            .admin-nav-item.active {
                border-left: none;
                border-bottom-color: var(--admin-accent);
            }
        }

        @media (max-width: 768px) {
            .admin-content {
                padding: 1rem;
            }
            
            .order-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .order-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .item-total {
                text-align: left;
                width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <svg class="admin-logo-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
                <div>
                    <h2 style="margin: 0; font-size: 1.25rem;">TechShop</h2>
                    <small style="opacity: 0.7;">Admin Panel</small>
                </div>
            </div>
            
            <nav class="admin-nav">
                <a href="index.php" class="admin-nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="products.php" class="admin-nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7"/>
                        <rect x="14" y="3" width="7" height="7"/>
                        <rect x="14" y="14" width="7" height="7"/>
                        <rect x="3" y="14" width="7" height="7"/>
                    </svg>
                    Products
                </a>
                <a href="orders.php" class="admin-nav-item active">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Orders
                </a>
                <a href="users.php" class="admin-nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Users
                </a>
                <a href="messages.php" class="admin-nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    Messages
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1 style="margin: 0; color: var(--admin-text);">Order Details</h1>
                    <p style="margin: 0.25rem 0 0 0; color: var(--admin-text-light);">Complete order information and management</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <a href="../index.php" class="btn btn-secondary" style="text-decoration: none;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/>
                            <line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                        View Site
                    </a>
                    <a href="../logout.php" class="btn" style="background: var(--admin-danger); color: white; text-decoration: none;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        Logout
                    </a>
                </div>
            </header>

            <div class="admin-content">
                <!-- Order Header -->
                <div class="order-header">
                    <div class="order-title">
                        <div class="order-title-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="9" cy="21" r="1"/>
                                <circle cx="20" cy="21" r="1"/>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                            </svg>
                        </div>
                        <div class="order-meta">
                            <h2 class="order-number">Order #<?php echo $order['id']; ?></h2>
                            <div class="order-date">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 0.5rem;">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <div class="order-status">
                        <span class="order-status-badge status-<?php echo $order['status']; ?>">
                            <?php if ($order['status'] == 'pending'): ?>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="12 6 12 12 16 14"/>
                                </svg>
                            <?php elseif ($order['status'] == 'processing'): ?>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                    <line x1="16" y1="13" x2="8" y2="13"/>
                                    <line x1="16" y1="17" x2="8" y2="17"/>
                                    <polyline points="10 9 9 9 8 9"/>
                                </svg>
                            <?php elseif ($order['status'] == 'shipped'): ?>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                                    <line x1="3" y1="6" x2="21" y2="6"/>
                                    <path d="M16 10a4 4 0 0 1-8 0"/>
                                </svg>
                            <?php elseif ($order['status'] == 'delivered'): ?>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                </svg>
                            <?php else: ?>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="15" y1="9" x2="9" y2="15"/>
                                    <line x1="9" y1="9" x2="15" y2="15"/>
                                </svg>
                            <?php endif; ?>
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                </div>

                <!-- Information Grid -->
                <div class="info-grid">
                    <!-- Order Information -->
                    <div class="info-card">
                        <div class="card-header">
                            <svg class="card-header-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <h3>Order Information</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Order ID</span>
                                <span class="info-value">#<?php echo $order['id']; ?></span>
                            </div>
                            <?php if (isset($order['customer_name'])): ?>
                            <div class="info-item">
                                <span class="info-label">Customer</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (isset($order['email'])): ?>
                            <div class="info-item">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="info-item">
                                <span class="info-label">Total Amount</span>
                                <span class="info-value" style="font-weight: 600; color: var(--admin-text);">R <?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Shipping Information -->
                    <div class="info-card">
                        <div class="card-header">
                            <svg class="card-header-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                            <h3>Shipping Information</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Address</span>
                                <span class="info-value"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Phone</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Payment Method</span>
                                <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></span>
                            </div>
                            <?php if (!empty($order['notes'])): ?>
                            <div class="info-item">
                                <span class="info-label">Notes</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['notes']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="items-card">
                    <div class="items-header">
                        <h3>Order Items</h3>
                        <span class="items-count"><?php echo count($orderItems); ?> items</span>
                    </div>
                    <div class="order-items">
                        <?php foreach ($orderItems as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
                                <svg class="item-image-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21,15 16,10 5,21"/>
                                </svg>
                            </div>
                            <div class="item-details">
                                <h4 class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                <p class="item-sku">Product ID: <?php echo $item['product_id']; ?></p>
                                <div class="item-meta">
                                    <div class="item-quantity">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                        </svg>
                                        Quantity: <?php echo $item['quantity']; ?>
                                    </div>
                                    <div class="item-price">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <line x1="12" y1="1" x2="12" y2="23"/>
                                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                        </svg>
                                        Unit Price: R <?php echo number_format($item['price'], 2); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="item-total">
                                <div class="item-total-amount">R <?php echo number_format($item['total'], 2); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <div class="card-header">
                        <svg class="card-header-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="1" x2="12" y2="23"/>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                        <h3>Order Summary</h3>
                    </div>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <span>Subtotal:</span>
                            <span>R <?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Shipping:</span>
                            <span>R <?php echo number_format($shipping, 2); ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Total Amount:</span>
                            <span style="font-weight: 700; color: var(--admin-text);">R <?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="orders.php" class="btn btn-secondary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="19" y1="12" x2="5" y2="12"/>
                            <polyline points="12 19 5 12 12 5"/>
                        </svg>
                        Back to Orders
                    </a>
                    <button class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        Update Status
                    </button>
                    <button class="btn" style="background: var(--admin-warning); color: white;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            <path d="M13 8H7"/>
                            <path d="M17 12H7"/>
                        </svg>
                        Contact Customer
                    </button>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate order items on load
            const orderItems = document.querySelectorAll('.order-item');
            orderItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    item.style.transition = 'all 0.5s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateX(0)';
                }, index * 100 + 300);
            });

            // Animate info cards
            const infoCards = document.querySelectorAll('.info-card');
            infoCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>