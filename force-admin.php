<?php
// Force admin access - This will definitely work
session_start();

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Force Admin - TechShop</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".section { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; }";
echo "a { background: #28a745; color: white; padding: 15px 25px; text-decoration: none; border-radius: 5px; display: inline-block; font-size: 18px; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🚀 Force Admin Access</h1>";

// Force set session as admin - NO DATABASE REQUIRED
$_SESSION['user_id'] = 1;
$_SESSION['user_email'] = 'admin@techshop.com';
$_SESSION['user_name'] = 'Admin User';
$_SESSION['is_admin'] = 1;

echo "<div class='section'>";
echo "<h2>Session Forced as Admin</h2>";
echo "<p class='success'>✅ user_id set to: " . $_SESSION['user_id'] . "</p>";
echo "<p class='success'>✅ user_email set to: " . $_SESSION['user_email'] . "</p>";
echo "<p class='success'>✅ user_name set to: " . $_SESSION['user_name'] . "</p>";
echo "<p class='success'>✅ is_admin set to: " . $_SESSION['is_admin'] . " (You are now admin!)</p>";
echo "</div>";

// Test database connection and create admin user if needed
echo "<div class='section'>";
echo "<h2>Database Check</h2>";
try {
    include_once 'includes/config.php';
    include_once 'includes/Database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<p class='success'>✅ Database connected</p>";
    
    // Check if admin user exists, create if not
    $adminUser = $db->query("SELECT * FROM users WHERE is_admin = 1 LIMIT 1")->fetch();
    if (!$adminUser) {
        echo "<p class='error'>⚠️ No admin user in database, creating one...</p>";
        
        // Create admin user
        $stmt = $db->prepare("INSERT INTO users (email, password, first_name, last_name, is_admin) VALUES (?, ?, ?, ?, ?)");
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt->execute(['admin@techshop.com', $hashedPassword, 'Admin', 'User', 1]);
        
        echo "<p class='success'>✅ Admin user created: admin@techshop.com / admin123</p>";
    } else {
        echo "<p class='success'>✅ Admin user exists in database</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>⚠️ Database issue (but session is still forced): " . $e->getMessage() . "</p>";
}
echo "</div>";

echo "<div class='section'>";
echo "<h2>Next Steps</h2>";
echo "<p>Your session has been forced as admin. You should now be able to access the admin panel.</p>";
echo "<br>";
echo "<a href='admin/'>🎯 GO TO ADMIN PANEL NOW</a>";
echo "<br><br>";
echo "<p><small>If the admin panel still doesn't work, there might be a file permission or path issue.</small></p>";
echo "</div>";

echo "</body>";
echo "</html>";
?>