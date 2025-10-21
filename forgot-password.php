<?php
include 'includes/header.php';
include_once 'includes/Database.php';
include_once 'includes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    
    try {
        $token = $auth->forgotPassword($email);
        $message = "Password reset instructions have been sent to your email.";
        // In a real application, you would send an email with the reset link
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="page-header">
    <div class="container">
        <h1>Forgot Password</h1>
        <p>Reset your account password</p>
    </div>
</div>

<div class="container page-content">
    <div class="form-container">
        <?php if ($message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <div style="text-align: center;">
                <a href="login.php" class="btn">Back to Login</a>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Enter your email address</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="your@email.com">
                    <small>We'll send you a link to reset your password.</small>
                </div>

                <button type="submit" class="btn btn-success" style="width: 100%;">Send Reset Link</button>
                
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="login.php" style="color: #007bff;">← Back to Login</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>