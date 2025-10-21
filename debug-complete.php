<?php
// Start session at the VERY TOP
session_start();

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Admin Debug - TechShop</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }";
echo ".section { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo "a { color: #007bff; text-decoration: none; }";
echo "a:hover { text-decoration: underline; }";
echo "pre { background: #f8f9fa; padding: 10px; border-radius: 3px; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🔧 Complete Admin Access Debug</h1>";

// Basic server info
echo "<div class='section'>";
echo "<h2>Server Information</h2>";
echo "<p><strong>Current URL:</strong> " . $_SERVER['REQUEST_URI'] . "</p>";
echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";
echo "</div>";

// Session information
echo "<div class='section'>";
echo "<h2>Session Information</h2>";
echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
echo "<p><strong>Session Status:</strong> " . session_status() . " (2 = PHP_SESSION_ACTIVE)</p>";
echo "<p><strong>Session Name:</strong> " . session_name() . "</p>";

// Show all session data
echo "<h3>Session Data:</h3>";
if (empty($_SESSION)) {
    echo "<p class='error'>❌ Session is EMPTY - No user data found</p>";
} else {
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    
    // Check specific session values
    if (isset($_SESSION['user_id'])) {
        echo "<p class='success'>✅ user_id is set: " . $_SESSION['user_id'] . "</p>";
    } else {
        echo "<p class='error'>❌ user_id is NOT set</p>";
    }
    
    if (isset($_SESSION['is_admin'])) {
        echo "<p class='success'>✅ is_admin is set: " . ($_SESSION['is_admin'] ? 'TRUE (You are admin)' : 'FALSE (Not admin)') . "</p>";
    } else {
        echo "<p class='error'>❌ is_admin is NOT set</p>";
    }
}
echo "</div>";

// File existence check
echo "<div class='section'>";
echo "<h2>File System Check</h2>";
$files = [
    'includes/config.php' => 'Database configuration',
    'includes/Database.php' => 'Database connection class',
    'includes/Auth.php' => 'Authentication class', 
    'includes/Cart.php' => 'Shopping cart class',
    'admin/index.php' => 'Admin panel main page',
    'admin/' => 'Admin directory'
];

foreach ($files as $file => $description) {
    if (file_exists($file)) {
        echo "<p class='success'>✅ $description - $file exists</p>";
    } else {
        echo "<p class='error'>❌ $description - $file is MISSING</p>";
    }
}
echo "</div>";

// Database connection test
echo "<div class='section'>";
echo "<h2>Database Connection Test</h2>";
try {
    if (!file_exists('includes/config.php')) {
        throw new Exception('config.php file missing');
    }
    
    include_once 'includes/config.php';
    include_once 'includes/Database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<p class='success'>✅ Database connection successful</p>";
    
    // Check if users table exists and has admin users
    $tables = $db->query("SHOW TABLES LIKE 'users'")->fetch();
    if ($tables) {
        echo "<p class='success'>✅ Users table exists</p>";
        
        // Check admin users
        $adminUsers = $db->query("SELECT id, email, first_name, is_admin FROM users WHERE is_admin = 1")->fetchAll();
        if (count($adminUsers) > 0) {
            echo "<p class='success'>✅ Admin users found in database:</p>";
            echo "<ul>";
            foreach ($adminUsers as $user) {
                echo "<li>ID: {$user['id']} - Email: {$user['email']} - Name: {$user['first_name']} - is_admin: {$user['is_admin']}</li>";
            }
            echo "</ul>";
        } else {
            echo "<p class='warning'>⚠️ No admin users found in database (is_admin = 1)</p>";
        }
        
        // Show all users
        $allUsers = $db->query("SELECT id, email, first_name, is_admin FROM users LIMIT 10")->fetchAll();
        echo "<p><strong>First 10 users in database:</strong></p>";
        echo "<ul>";
        foreach ($allUsers as $user) {
            echo "<li>ID: {$user['id']} - Email: {$user['email']} - is_admin: {$user['is_admin']}</li>";
        }
        echo "</ul>";
        
    } else {
        echo "<p class='error'>❌ Users table does not exist</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Quick actions
echo "<div class='section'>";
echo "<h2>Quick Actions</h2>";
echo "<p><a href='force-admin.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 3px; display: inline-block;'>🚀 Force Admin Access</a></p>";
echo "<p><a href='admin/' style='background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 3px; display: inline-block;'>🛠️ Try Admin Panel</a></p>";
echo "<p><a href='login.php' style='background: #6c757d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 3px; display: inline-block;'>🔑 Go to Login</a></p>";
echo "<p><a href='index.php' style='background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 3px; display: inline-block;'>🏠 Back to Home</a></p>";
echo "</div>";

echo "</body>";
echo "</html>";
?>