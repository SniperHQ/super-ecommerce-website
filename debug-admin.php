<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Admin Access Debug</h1>";

// Check session data
echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    echo "<p style='color: green;'>✓ User ID is set: " . $_SESSION['user_id'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ User ID is NOT set</p>";
}

// Check if user is admin
if (isset($_SESSION['is_admin'])) {
    echo "<p style='color: green;'>✓ is_admin is set: " . ($_SESSION['is_admin'] ? 'TRUE' : 'FALSE') . "</p>";
} else {
    echo "<p style='color: red;'>✗ is_admin is NOT set</p>";
}

// Check database for admin users
try {
    include_once 'includes/config.php';
    include_once 'includes/Database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    $adminUsers = $db->query("SELECT id, email, first_name, last_name, is_admin FROM users WHERE is_admin = 1")->fetchAll();
    
    echo "<h3>Admin Users in Database:</h3>";
    if (count($adminUsers) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Email</th><th>Name</th><th>is_admin</th></tr>";
        foreach ($adminUsers as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . $user['email'] . "</td>";
            echo "<td>" . $user['first_name'] . " " . $user['last_name'] . "</td>";
            echo "<td>" . ($user['is_admin'] ? 'YES' : 'NO') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No admin users found in database!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

// Test links
echo "<h3>Test Links:</h3>";
echo '<a href="login.php">Go to Login</a><br>';
echo '<a href="admin/">Try Admin Panel</a><br>';
echo '<a href="debug-admin.php">Refresh This Page</a>';
?>