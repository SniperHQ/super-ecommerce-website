<?php
session_start();
include_once 'includes/Database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>🔍 Users Table Debug</h2>";
echo "<pre>";

try {
    // Check table structure
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📊 USERS TABLE STRUCTURE:\n";
    foreach ($columns as $col) {
        echo "{$col['Field']} | {$col['Type']} | {$col['Null']} | {$col['Key']}\n";
    }
    
    echo "\n👥 CURRENT USERS:\n";
    $stmt = $db->query("SELECT id, email, first_name, last_name, role, is_admin, user_type FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "No users found in database!\n";
    } else {
        foreach ($users as $user) {
            echo "ID: {$user['id']} | Email: {$user['email']} | ";
            echo "Name: {$user['first_name']} {$user['last_name']} | ";
            echo "Role: " . ($user['role'] ?? 'NULL') . " | ";
            echo "is_admin: " . ($user['is_admin'] ?? 'NULL') . " | ";
            echo "user_type: " . ($user['user_type'] ?? 'NULL') . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "</pre>";

// Test login directly
echo "<h3>🧪 Test Login</h3>";
include_once 'includes/Auth.php';
$auth = new Auth($database);

if ($_POST['test_login'] ?? false) {
    try {
        $user = $auth->login($_POST['email'], $_POST['password']);
        echo "✅ Login SUCCESS! User: " . $user['first_name'] . "\n";
        echo "Session data: ";
        print_r($_SESSION);
    } catch (Exception $e) {
        echo "❌ Login FAILED: " . $e->getMessage() . "\n";
    }
}
?>

<form method="POST">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="hidden" name="test_login" value="1">
    <button type="submit">Test Login</button>
</form>