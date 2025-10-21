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

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = $_POST['user_id'] ?? '';
    
    try {
        switch ($action) {
            case 'toggle_admin':
                $currentStatus = $db->query("SELECT is_admin FROM users WHERE id = $userId")->fetch()['is_admin'];
                $newStatus = $currentStatus ? 0 : 1;
                $query = "UPDATE users SET is_admin = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$newStatus, $userId]);
                $message = 'User admin status updated successfully';
                break;
                
            case 'delete':
                // Don't allow deleting your own account
                if ($userId == $_SESSION['user_id']) {
                    $error = 'You cannot delete your own account';
                } else {
                    $query = "DELETE FROM users WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$userId]);
                    $message = 'User deleted successfully';
                }
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all users
$users = $db->query("
    SELECT id, email, first_name, last_name, is_admin, created_at, last_login
    FROM users 
    ORDER BY created_at DESC
")->fetchAll();

// Get user statistics
$userStats = $db->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(is_admin) as admin_users,
        COUNT(*) - SUM(is_admin) as regular_users
    FROM users
")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - TechShop Admin</title>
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
            overflow-x: hidden;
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
            flex-shrink: 0;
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
            overflow-x: hidden;
            min-width: 0;
        }

        .admin-header {
            background: white;
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .admin-content {
            padding: 1.5rem;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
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
            font-size: 1.5rem;
            font-weight: 700;
        }

        .page-description {
            color: var(--admin-text-light);
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.25rem;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            text-align: center;
        }

        .stat-number {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--admin-accent);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--admin-text-light);
            font-size: 0.85rem;
        }

        .users-table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            width: 100%;
        }

        .table-header {
            padding: 1.25rem 1.5rem;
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
            font-size: 1.1rem;
            font-weight: 600;
        }

        .table-container {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th, td {
            padding: 1rem 1.25rem;
            text-align: left;
            border-bottom: 1px solid var(--admin-border);
            white-space: nowrap;
        }

        th {
            background: var(--admin-light);
            color: var(--admin-text);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tbody tr {
            transition: background-color 0.3s ease;
        }

        tbody tr:hover {
            background: #fafbfc;
        }

        .current-user {
            background: #fff3cd;
            position: relative;
        }

        .current-user::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--admin-warning);
        }

        .role-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .role-admin { background: #ffebee; color: #c62828; }
        .role-user { background: #e3f2fd; color: #1976d2; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.6rem 1.25rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.8rem;
            white-space: nowrap;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.75rem;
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
            gap: 0.4rem;
            flex-wrap: wrap;
        }

        .current-session-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.8rem;
            background: #e8f5e8;
            color: #388e3c;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .alert {
            padding: 0.875rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid transparent;
            font-size: 0.9rem;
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
            padding: 2.5rem 1.5rem;
            color: var(--admin-text-light);
        }

        .empty-state-icon {
            width: 56px;
            height: 56px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--admin-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        /* Fixed column widths for better alignment */
        .user-column { width: 200px; min-width: 180px; }
        .email-column { width: 220px; min-width: 200px; }
        .role-column { width: 140px; min-width: 120px; }
        .date-column { width: 120px; min-width: 110px; }
        .login-column { width: 160px; min-width: 140px; }
        .actions-column { width: 200px; min-width: 180px; }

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
                padding: 0.75rem 1rem;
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
            }
            
            .table-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            th, td {
                padding: 0.75rem 1rem;
                font-size: 0.85rem;
            }

            /* Adjust column widths for mobile */
            .user-column { width: 150px; min-width: 140px; }
            .email-column { width: 180px; min-width: 160px; }
            .role-column { width: 120px; min-width: 110px; }
            .date-column { width: 100px; min-width: 90px; }
            .login-column { width: 140px; min-width: 130px; }
            .actions-column { width: 160px; min-width: 150px; }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .admin-header > div {
                width: 100%;
            }
            
            .admin-header .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }
            
            .user-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            /* Further adjust column widths for very small screens */
            .user-column { width: 130px; min-width: 120px; }
            .email-column { width: 150px; min-width: 140px; }
            .role-column { width: 100px; min-width: 90px; }
            .date-column { width: 90px; min-width: 80px; }
            .login-column { width: 120px; min-width: 110px; }
            .actions-column { width: 140px; min-width: 130px; }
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
                    <h2 style="margin: 0; font-size: 1.1rem;">TechShop</h2>
                    <small style="opacity: 0.7; font-size: 0.8rem;">Admin Panel</small>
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
                <a href="orders.php" class="admin-nav-item">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Orders
                </a>
                <a href="users.php" class="admin-nav-item active">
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
                    <h1 style="margin: 0; color: var(--admin-text); font-size: 1.4rem;">User Management</h1>
                    <p style="margin: 0.25rem 0 0 0; color: var(--admin-text-light); font-size: 0.85rem;">Manage user accounts and permissions</p>
                </div>
                <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                    <a href="../index.php" class="btn btn-secondary" style="text-decoration: none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/>
                            <line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                        View Site
                    </a>
                    <a href="../logout.php" class="btn" style="background: var(--admin-danger); color: white; text-decoration: none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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

                <!-- User Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $userStats['total_users']; ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $userStats['admin_users']; ?></div>
                        <div class="stat-label">Administrators</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $userStats['regular_users']; ?></div>
                        <div class="stat-label">Regular Users</div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="users-table-container">
                    <div class="table-header">
                        <h3>All Users</h3>
                        <div style="color: var(--admin-text-light); font-size: 0.85rem;">
                            <?php echo count($users); ?> users found
                        </div>
                    </div>

                    <?php if (!empty($users)): ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th class="user-column">User</th>
                                        <th class="email-column">Email</th>
                                        <th class="role-column">Role</th>
                                        <th class="date-column">Joined</th>
                                        <th class="login-column">Last Login</th>
                                        <th class="actions-column">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): 
                                        $isCurrentUser = $user['id'] == $_SESSION['user_id'];
                                        $rowClass = $isCurrentUser ? 'current-user' : '';
                                        $initials = substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1);
                                    ?>
                                    <tr class="<?php echo $rowClass; ?>">
                                        <td class="user-column">
                                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                                <div class="user-avatar">
                                                    <?php echo strtoupper($initials); ?>
                                                </div>
                                                <div style="min-width: 0;">
                                                    <div style="font-weight: 600; color: var(--admin-text); font-size: 0.9rem; white-space: normal; word-wrap: break-word;">
                                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                                        <?php if ($isCurrentUser): ?>
                                                            <span style="color: var(--admin-warning); font-size: 0.7rem; margin-left: 0.5rem;">(You)</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div style="color: var(--admin-text-light); font-size: 0.75rem;">
                                                        ID: <?php echo $user['id']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="email-column" style="color: var(--admin-text-light); font-size: 0.85rem; white-space: normal; word-wrap: break-word;"><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td class="role-column">
                                            <span class="role-badge role-<?php echo $user['is_admin'] ? 'admin' : 'user'; ?>">
                                                <?php if ($user['is_admin']): ?>
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                                                    </svg>
                                                    Administrator
                                                <?php else: ?>
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                        <circle cx="12" cy="7" r="4"/>
                                                    </svg>
                                                    User
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                        <td class="date-column" style="color: var(--admin-text-light); font-size: 0.85rem;"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                        <td class="login-column" style="color: var(--admin-text-light); font-size: 0.85rem;">
                                            <?php if ($user['last_login']): ?>
                                                <?php echo date('M j, Y', strtotime($user['last_login'])); ?>
                                            <?php else: ?>
                                                <em style="color: var(--admin-text-light); opacity: 0.7; font-size: 0.8rem;">Never</em>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions-column">
                                            <?php if (!$isCurrentUser): ?>
                                                <div class="action-buttons">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="action" value="toggle_admin">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit" class="btn btn-warning btn-sm">
                                                            <?php if ($user['is_admin']): ?>
                                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                                                    <circle cx="9" cy="7" r="4"/>
                                                                </svg>
                                                            <?php else: ?>
                                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                                                    <circle cx="8.5" cy="7" r="4"/>
                                                                    <polyline points="17 11 19 13 23 9"/>
                                                                </svg>
                                                            <?php endif; ?>
                                                            <?php echo $user['is_admin'] ? 'Remove Admin' : 'Make Admin'; ?>
                                                        </button>
                                                    </form>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                            </svg>
                                                            Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <div class="current-session-indicator">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    Current Session
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                            <h3 style="font-size: 1.2rem;">No Users Found</h3>
                            <p style="font-size: 0.9rem;">User accounts will appear here once they register.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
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