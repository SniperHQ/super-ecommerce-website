<?php
session_start();
include_once 'includes/config.php';
include_once 'includes/Database.php';
include_once 'includes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

echo "<h1>Test Login</h1>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    try {
        $user = $auth->login($email, $password);
        echo "<p style='color: green;'>✓ Login successful!</p>";
        echo "<p>Redirecting to admin panel...</p>";
        echo "<script>setTimeout(function() { window.location.href = 'admin/'; }, 2000);</script>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Login failed: " . $e->getMessage() . "</p>";
        echo "<a href='force-admin.php'>Use Force Admin Instead</a>";
    }
}
?>