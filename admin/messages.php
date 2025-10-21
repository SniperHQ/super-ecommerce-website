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

// Handle message actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $messageId = $_POST['message_id'] ?? '';
    
    try {
        switch ($action) {
            case 'mark_read':
                $query = "UPDATE messages SET status = 'read' WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$messageId]);
                $message = 'Message marked as read';
                break;
                
            case 'mark_replied':
                $query = "UPDATE messages SET status = 'replied' WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$messageId]);
                $message = 'Message marked as replied';
                break;
                
            case 'delete':
                $query = "DELETE FROM messages WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$messageId]);
                $message = 'Message deleted successfully';
                break;
                
            case 'send_reply':
                $replyContent = trim($_POST['reply_content'] ?? '');
                if (!empty($replyContent)) {
                    $query = "UPDATE messages SET admin_reply = ?, status = 'replied', replied_at = NOW() WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$replyContent, $messageId]);
                    $message = 'Reply sent successfully!';
                } else {
                    $error = 'Please enter a reply message.';
                }
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all messages with user information
try {
    $messages = $db->query("
        SELECT m.*, u.name as user_name, u.email as user_email 
        FROM messages m 
        LEFT JOIN users u ON m.user_id = u.id 
        WHERE m.parent_id IS NULL
        ORDER BY m.created_at DESC
    ")->fetchAll();
} catch (Exception $e) {
    $messages = $db->query("SELECT * FROM messages WHERE parent_id IS NULL ORDER BY created_at DESC")->fetchAll();
}

// Statistics
$totalMessages = count($messages);
$unreadCount = count(array_filter($messages, fn($m) => $m['status'] === 'unread'));
$repliedCount = count(array_filter($messages, fn($m) => $m['status'] === 'replied'));
$readCount = count(array_filter($messages, fn($m) => $m['status'] === 'read'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Messages - TechShop Admin</title>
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
            --customer-message-bg: #e7f3ff;
            --admin-message-bg: #e8f5e8;
            --reply-form-bg: #fff3cd;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            padding: 12px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon.messages { background: #e3f2fd; color: #1976d2; }
        .stat-icon.unread { background: #fff3e0; color: #f57c00; }
        .stat-icon.replied { background: #e8f5e8; color: #388e3c; }
        .stat-icon.read { background: #f5f5f5; color: #666; }

        .stat-info h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--admin-text);
        }

        .stat-info p {
            margin: 0.25rem 0 0 0;
            color: var(--admin-text-light);
            font-size: 0.9rem;
        }

        .admin-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--admin-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            margin: 0;
            color: var(--admin-text);
            font-size: 1.25rem;
            font-weight: 600;
        }

        .messages-container {
            padding: 0;
        }

        .message-item {
            padding: 2rem;
            border-bottom: 1px solid var(--admin-border);
            transition: background-color 0.3s ease;
        }

        .message-item:last-child {
            border-bottom: none;
        }

        .message-item:hover {
            background: #fafbfc;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .message-sender {
            flex: 1;
        }

        .sender-name {
            font-weight: 600;
            color: var(--admin-text);
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }

        .sender-email {
            color: var(--admin-text-light);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .user-badge, .guest-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .user-badge {
            background: #e3f2fd;
            color: #1976d2;
        }

        .guest-badge {
            background: #f5f5f5;
            color: #666;
        }

        .message-meta {
            text-align: right;
        }

        .message-date {
            color: var(--admin-text-light);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-unread { background: #ffebee; color: #c62828; }
        .status-read { background: #f5f5f5; color: #666; }
        .status-replied { background: #e8f5e8; color: #2e7d32; }

        .message-content {
            margin: 1.5rem 0;
        }

        .customer-message {
            background: var(--customer-message-bg);
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid #1976d2;
            margin-bottom: 1rem;
        }

        .customer-message-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #1976d2;
            font-weight: 600;
        }

        .admin-reply {
            background: var(--admin-message-bg);
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid #388e3c;
            margin: 1rem 0;
        }

        .admin-reply-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #388e3c;
            font-weight: 600;
        }

        .reply-date {
            color: var(--admin-text-light);
            font-size: 0.875rem;
            margin-left: auto;
        }

        .reply-form {
            background: var(--reply-form-bg);
            padding: 1.5rem;
            border-radius: 12px;
            border: 2px dashed #f39c12;
            margin: 1rem 0;
        }

        .reply-form-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #f39c12;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--admin-text);
        }

        .form-control {
            width: 100%;
            padding: 1rem;
            border: 1px solid var(--admin-border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.9rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            resize: vertical;
            min-height: 120px;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--admin-accent);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            min-width: 120px;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
            min-width: 100px;
        }

        .btn-success { background: var(--admin-success); color: white; }
        .btn-warning { background: var(--admin-warning); color: white; }
        .btn-danger { background: var(--admin-danger); color: white; }
        .btn-outline { background: transparent; border: 1px solid var(--admin-border); color: var(--admin-text); }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--admin-text-light);
        }

        .empty-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            opacity: 0.5;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .action-form {
            margin: 0;
        }

        .message-subject {
            font-weight: 600;
            color: var(--admin-text);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .message-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .message-meta {
                text-align: left;
                width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                min-width: auto;
                width: 100%;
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
                <a href="orders.php" class="admin-nav-item">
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
                <a href="messages.php" class="admin-nav-item active">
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
                    <h1 style="margin: 0; color: var(--admin-text);">Customer Messages</h1>
                    <p style="margin: 0.25rem 0 0 0; color: var(--admin-text-light);">Manage and respond to customer inquiries</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <a href="../index.php" class="btn btn-outline" style="text-decoration: none;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                            <polyline points="15 3 21 3 21 9"/>
                            <line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                        View Site
                    </a>
                    <a href="../logout.php" class="btn btn-danger" style="text-decoration: none;">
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
                    <div class="alert alert-success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="15" y1="9" x2="9" y2="15"/>
                            <line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon messages">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalMessages; ?></h3>
                            <p>Total Messages</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon unread">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $unreadCount; ?></h3>
                            <p>Unread Messages</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon replied">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                <path d="M8 10h8"/>
                                <path d="M8 14h6"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $repliedCount; ?></h3>
                            <p>Replied Messages</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon read">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $readCount; ?></h3>
                            <p>Read Messages</p>
                        </div>
                    </div>
                </div>

                <!-- Messages List -->
                <div class="admin-card">
                    <div class="card-header">
                        <h2>Customer Conversations</h2>
                        <a href="../contact.php" target="_blank" class="btn btn-success" style="text-decoration: none;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14M5 12h14"/>
                            </svg>
                            Test Contact Form
                        </a>
                    </div>

                    <?php if (empty($messages)): ?>
                        <div class="empty-state">
                            <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            <h3>No Messages Yet</h3>
                            <p>No customer messages found in the database.</p>
                            <a href="../contact.php" class="btn btn-success" target="_blank">Test Contact Form</a>
                        </div>
                    <?php else: ?>
                        <div class="messages-container">
                            <?php foreach ($messages as $msg): 
                                $statusClass = 'status-' . $msg['status'];
                                $isRegisteredUser = !empty($msg['user_id']);
                                $hasReply = !empty($msg['admin_reply']);
                            ?>
                            <div class="message-item">
                                <div class="message-header">
                                    <div class="message-sender">
                                        <div class="sender-name"><?php echo htmlspecialchars($msg['name']); ?></div>
                                        <div class="sender-email"><?php echo htmlspecialchars($msg['email']); ?></div>
                                        <?php if ($isRegisteredUser): ?>
                                            <span class="user-badge">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                    <circle cx="12" cy="7" r="4"/>
                                                </svg>
                                                Registered User
                                            </span>
                                        <?php else: ?>
                                            <span class="guest-badge">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="8" r="5"/>
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                </svg>
                                                Guest
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="message-meta">
                                        <div class="message-date">
                                            <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?>
                                        </div>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <?php if ($msg['status'] == 'unread'): ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="10"/>
                                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                                </svg>
                                            <?php elseif ($msg['status'] == 'read'): ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                                </svg>
                                            <?php else: ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                                    <path d="M8 10h8"/>
                                                    <path d="M8 14h6"/>
                                                </svg>
                                            <?php endif; ?>
                                            <?php echo ucfirst($msg['status']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="message-content">
                                    <div class="message-subject"><?php echo htmlspecialchars($msg['subject']); ?></div>
                                    
                                    <!-- Customer Message -->
                                    <div class="customer-message">
                                        <div class="customer-message-header">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                <circle cx="12" cy="7" r="4"/>
                                            </svg>
                                            Customer Message
                                        </div>
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                    </div>

                                    <!-- Admin Reply -->
                                    <?php if ($hasReply): ?>
                                        <div class="admin-reply">
                                            <div class="admin-reply-header">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                                                </svg>
                                                Your Reply
                                                <span class="reply-date">
                                                    <?php echo date('M j, Y g:i A', strtotime($msg['replied_at'])); ?>
                                                </span>
                                            </div>
                                            <?php echo nl2br(htmlspecialchars($msg['admin_reply'])); ?>
                                        </div>
                                    <?php else: ?>
                                        <!-- Reply Form -->
                                        <div class="reply-form">
                                            <div class="reply-form-header">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                                    <path d="M13 8H7"/>
                                                    <path d="M17 12H7"/>
                                                </svg>
                                                Send Reply
                                            </div>
                                            <form method="POST" action="">
                                                <input type="hidden" name="action" value="send_reply">
                                                <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                                <div class="form-group">
                                                    <label for="reply_<?php echo $msg['id']; ?>">Your response to <?php echo htmlspecialchars($msg['name']); ?>:</label>
                                                    <textarea 
                                                        id="reply_<?php echo $msg['id']; ?>" 
                                                        name="reply_content" 
                                                        class="form-control" 
                                                        placeholder="Type your professional reply here. Be helpful and courteous..."
                                                        rows="4"
                                                    ></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-success">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <line x1="22" y1="2" x2="11" y2="13"/>
                                                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                                    </svg>
                                                    Send Reply
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="action-buttons">
                                    <?php if ($msg['status'] == 'unread'): ?>
                                        <form method="POST" class="action-form">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                                </svg>
                                                Mark Read
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" class="action-form" onsubmit="return confirm('Are you sure you want to delete this conversation? This action cannot be undone.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            </svg>
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stats cards on load
            const stats = document.querySelectorAll('.stat-card');
            stats.forEach((stat, index) => {
                stat.style.opacity = '0';
                stat.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    stat.style.transition = 'all 0.6s ease';
                    stat.style.opacity = '1';
                    stat.style.transform = 'translateY(0)';
                }, index * 200);
            });

            // Animate message items
            const messages = document.querySelectorAll('.message-item');
            messages.forEach((message, index) => {
                message.style.opacity = '0';
                message.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    message.style.transition = 'all 0.5s ease';
                    message.style.opacity = '1';
                    message.style.transform = 'translateX(0)';
                }, index * 100 + 600);
            });
        });

        // Auto-expand textarea as user types
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('form-control')) {
                e.target.style.height = 'auto';
                e.target.style.height = (e.target.scrollHeight) + 'px';
            }
        });
    </script>
</body>
</html>