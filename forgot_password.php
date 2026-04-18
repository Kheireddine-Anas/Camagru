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
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token()) {
        $error = "Invalid form submission. Please try again.";
    } else {
        $email = trim($_POST['email'] ?? '');
        
        // Validate email
        if (empty($email)) {
            $error = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Request password reset
            $result = $user->requestPasswordReset($email);
            
            if ($result) {
                $success = "If an account exists with this email, a password reset link has been sent. Please check your inbox.";
                // Note: We always show success message for security (don't reveal if email exists)
            } else {
                $error = "An error occurred. Please try again later.";
            }
        }
    } // End CSRF validation
}

include 'includes/header.php';
?>

<div class="form-container">
    <h1>Forgot Password</h1>
    <p class="form-subtitle">Enter your email address and we'll send you a link to reset your password.</p>

    <?php if ($error): ?>
        <div class="message error show"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="message success show"><?php echo htmlspecialchars($success); ?></div>
        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="/login.php" class="btn btn-secondary">Back to Login</a>
        </div>
    <?php else: ?>
            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        placeholder="Enter your email"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </form>

        <p class="form-footer">
            Remember your password? <a href="/login.php">Login</a>
        </p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
