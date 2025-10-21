<?php
session_start();

// Include database connection
include_once 'includes/config.php';
include_once 'includes/Database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h1>Admin Access Test</h1>";

// Check session
echo "<h3>Session Status:</h3>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "Is Admin: " . ($_SESSION['is_admin'] ?? 'NOT SET') . "<br>";
echo "User Name: " . ($_SESSION['user_name'] ?? 'NOT SET') . "<br>";

// Check database for admin users
echo "<h3>Admin Users in Database:</h3>";
$stmt = $db->query("SELECT id, email, first_name, last_name, is_admin FROM users WHERE is_admin = 1");
$adminUsers = $stmt->fetchAll();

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
    echo "<p style='color: red;'>No admin users found!</p>";
}

// Test login form
echo "<h3>Test Login:</h3>";
echo '<form method="POST" action="login.php">';
echo 'Email: <input type="email" name="email" value="admin@techshop.com"><br>';
echo 'Password: <input type="password" name="password" value="password123"><br>';
echo '<button type="submit">Test Login</button>';
echo '</form>';

echo "<br><a href='admin/'>Try Admin Panel</a>";
?>