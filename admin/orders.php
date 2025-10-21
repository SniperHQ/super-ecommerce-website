<?php
session_start();

// Check admin access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../login.php');
    exit;
}

include_once '../includes/config.php';
include_once '../includes/Database.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Handle order actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $orderId = $_POST['order_id'] ?? '';
    
    try {
        switch ($action) {
            case 'update_status':
                $newStatus = $_POST['status'];
                $query = "UPDATE orders SET status = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$newStatus, $orderId]);
                $message = 'Order status updated successfully';
                break;
                
            case 'delete':
                // First delete order items
                $db->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
                // Then delete the order
                $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
                $message = 'Order deleted successfully';
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all orders with user information
$orders = $db->query("
    SELECT o.*, u.first_name, u.last_name, u.email,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
")->fetchAll();

// Order status options
$statusOptions = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - TechShop Admin</title>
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
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        padding: 0;
        overflow-x: hidden; /* Prevent horizontal scroll on body */
    }

    .admin-wrapper {
        display: flex;
        min-height: 100vh;
        width: 100%;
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
        min-width: 0; /* Allow main content to shrink */
    }

    .admin-header {
        background: white;
        padding: 1.5rem 2rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .admin-content {
        padding: 2rem;
        width: 100%;
        overflow-x: hidden; /* Prevent content overflow */
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .page-title {
        color: var(--admin-text);
        font-size: 1.8rem;
        font-weight: 700;
    }

    .page-description {
        color: var(--admin-text-light);
        margin-top: 0.5rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        text-align: center;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--admin-accent);
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: var(--admin-text-light);
        font-size: 0.9rem;
    }

    .orders-table-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        overflow: hidden;
        width: 100%;
    }

    .table-header {
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--admin-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .table-header h3 {
        margin: 0;
        color: var(--admin-text);
        font-size: 1.2rem;
        font-weight: 600;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 800px; /* Minimum width before scrolling */
    }

    th, td {
        padding: 1.25rem 1rem; /* Reduced padding */
        text-align: left;
        border-bottom: 1px solid var(--admin-border);
        white-space: nowrap;
    }

    th {
        background: var(--admin-light);
        color: var(--admin-text);
        font-weight: 600;
        font-size: 0.85rem; /* Slightly smaller font */
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    tbody tr {
        transition: background-color 0.3s ease;
    }

    tbody tr:hover {
        background: #fafbfc;
    }

    .status-badge {
        padding: 0.4rem 0.8rem; /* Slightly smaller */
        border-radius: 20px;
        font-size: 0.75rem; /* Smaller font */
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        white-space: nowrap;
    }

    .status-pending { background: #fff3e0; color: #f57c00; }
    .status-processing { background: #e3f2fd; color: #1976d2; }
    .status-shipped { background: #e8f5e8; color: #388e3c; }
    .status-delivered { background: #f3e5f5; color: #7b1fa2; }
    .status-cancelled { background: #ffebee; color: #c62828; }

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
        white-space: nowrap;
    }

    .btn-sm {
        padding: 0.5rem 0.8rem; /* Smaller padding */
        font-size: 0.75rem; /* Smaller font */
    }

    .btn-primary {
        background: var(--admin-accent);
        color: white;
    }

    .btn-warning {
        background: var(--admin-warning);
        color: white;
    }

    .btn-danger {
        background: var(--admin-danger);
        color: white;
    }

    .btn-secondary {
        background: var(--admin-text-light);
        color: white;
    }

    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .action-buttons {
        display: flex;
        gap: 0.3rem; /* Smaller gap */
        flex-wrap: wrap;
    }

    .alert {
        padding: 1rem 1.5rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        border-left: 4px solid transparent;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border-left-color: var(--admin-success);
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border-left-color: var(--admin-danger);
    }

    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: var(--admin-text-light);
    }

    .empty-state-icon {
        width: 64px;
        height: 64px;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        backdrop-filter: blur(5px);
    }

    .modal-content {
        background: white;
        margin: 10% auto;
        padding: 2rem;
        border-radius: 12px;
        max-width: 400px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        width: 90%; /* Responsive width */
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--admin-text);
    }

    .form-group select {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid var(--admin-border);
        border-radius: 8px;
        font-size: 0.9rem;
        transition: border-color 0.3s ease;
    }

    .form-group select:focus {
        outline: none;
        border-color: var(--admin-accent);
    }

    .modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }

    /* Table wrapper for horizontal scrolling */
    .table-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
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
        
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
            width: 100%;
        }
        
        .action-buttons .btn {
            width: 100%;
            justify-content: center;
        }
        
        th, td {
            padding: 0.8rem 0.5rem; /* Even smaller padding on mobile */
            font-size: 0.8rem; /* Smaller font on mobile */
        }
        
        .table-header {
            padding: 1rem;
        }
        
        .admin-header {
            padding: 1rem;
        }
        
        .admin-header h1 {
            font-size: 1.5rem;
        }
    }

    @media (max-width: 480px) {
        .admin-content {
            padding: 0.5rem;
        }
        
        .stat-card {
            padding: 1rem;
        }
        
        .stat-number {
            font-size: 1.5rem;
        }
        
        .page-title {
            font-size: 1.4rem;
        }
        
        .modal-content {
            padding: 1.5rem;
            margin: 5% auto;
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
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1 style="margin: 0; color: var(--admin-text);">Order Management</h1>
                    <p style="margin: 0.25rem 0 0 0; color: var(--admin-text-light);">Manage and track customer orders</p>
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
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Stats Overview -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($orders); ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count(array_filter($orders, fn($order) => $order['status'] === 'pending')); ?></div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">R <?php echo number_format(array_sum(array_column($orders, 'total_amount')), 2); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="orders-table-container">
                    <div class="table-header">
                        <h3>All Orders</h3>
                        <div style="color: var(--admin-text-light); font-size: 0.9rem;">
                            <?php echo count($orders); ?> orders found
                        </div>
                    </div>

                    <?php if (!empty($orders)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td style="font-weight: 600; color: var(--admin-text);">#<?php echo $order['id']; ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></div>
                                        <div style="color: var(--admin-text-light); font-size: 0.8rem;"><?php echo htmlspecialchars($order['email']); ?></div>
                                    </td>
                                    <td><?php echo $order['item_count']; ?> items</td>
                                    <td style="font-weight: 600; color: var(--admin-text);">R <?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td style="color: var(--admin-text-light);"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-warning btn-sm" onclick="openOrderModal(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>')">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                                Update
                                            </button>
                                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                View
                                            </a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this order? This action cannot be undone.')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    </svg>
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="9" cy="21" r="1"/>
                                <circle cx="20" cy="21" r="1"/>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                            </svg>
                            <h3>No Orders Yet</h3>
                            <p>Customer orders will appear here once they start shopping.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Order Status Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 1.5rem; color: var(--admin-text);">Update Order Status</h3>
            <form method="POST" id="orderStatusForm">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="orderId">
                
                <div class="form-group">
                    <label for="status">Order Status:</label>
                    <select id="status" name="status" required>
                        <?php foreach ($statusOptions as $status): ?>
                            <option value="<?php echo $status; ?>"><?php echo ucfirst($status); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openOrderModal(orderId, currentStatus) {
        document.getElementById('orderId').value = orderId;
        document.getElementById('status').value = currentStatus;
        document.getElementById('orderModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('orderModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('orderModal');
        if (event.target === modal) {
            closeModal();
        }
    }

    // Add smooth animations
    document.addEventListener('DOMContentLoaded', function() {
        const rows = document.querySelectorAll('tbody tr');
        rows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                row.style.transition = 'all 0.5s ease';
                row.style.opacity = '1';
                row.style.transform = 'translateY(0)';
            }, index * 100);
        });
    });
    </script>
</body>
</html>