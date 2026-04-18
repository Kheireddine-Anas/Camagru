<?php
require_once 'config/database.php';
require_once 'config/csrf.php';
require_once 'models/User.php';

session_start();

// If already logged in, redirect to home
if (isset($_SESSION['user_id'])) {
    header("Location: /index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$user = new User($conn);

$error = '';
$success = false;
$token = $_GET['token'] ?? '';

// Validate token on page load
if (empty($token)) {
    $error = "Invalid or missing reset token.";
} else {
    $userData = $user->validateResetToken($token);
    if (!$userData) {
        $error = "This password reset link is invalid or has expired. Please request a new one.";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token()) {
        $error = "Invalid form submission. Please try again.";
    } else {
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($password)) {
        $error = "Password is required.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        // Reset password
        $result = $user->resetPassword($token, $password);
        
        if ($result) {
            $success = true;
        } else {
            $error = "This password reset link is invalid or has expired. Please request a new one.";
        }
    }
    } // End CSRF validation
}

include 'includes/header.php';
?>

<div class="form-container">
    <h1>Reset Password</h1>
    <p class="form-subtitle">Enter your new password below</p>
    
    <?php if ($success): ?>
        <div class="message success show">
            Your password has been reset successfully! You can now login with your new password.
        </div>
        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="/login.php" class="btn btn-primary">Go to Login</a>
        </div>
    <?php elseif ($error && empty($token)): ?>
        <div class="message error show"><?php echo htmlspecialchars($error); ?></div>
        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="/forgot_password.php" class="btn btn-secondary">Request New Reset Link</a>
        </div>
    <?php else: ?>
        <?php if ($error): ?>
            <div class="message error show"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter new password"
                        required
                    >
                    <div class="password-hint">
                        At least 8 characters with uppercase, lowercase, and a number
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        placeholder="Confirm new password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>

            <p class="form-footer">
                Remember your password? <a href="/login.php">Login</a>
            </p>
        <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
