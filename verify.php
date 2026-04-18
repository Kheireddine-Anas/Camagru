<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'models/User.php';

$message = "Invalid or expired token.";

if (isset($_GET['token'])) {
    $db = new Database();
    $user = new User($db->getConnection());
    if ($user->verify($_GET['token'])) {
        $message = "Account verified successfully! You can now <a href='/login.php'>Login</a>.";
    }
}

require_once 'includes/header.php';
?>

<div class="form-container">
    <h1>Account Verification</h1>
    <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?> show">
        <?php echo $message; ?>
    </div>
    <?php if (strpos($message, 'successfully') !== false): ?>
        <a href="/login.php" class="btn btn-primary" style="margin-top: 1.5rem;">Go to Login</a>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>