<?php
require_once 'config/database.php';
require_once 'config/csrf.php';
require_once 'models/User.php';

session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token()) {
        $error = "Invalid form submission. Please try again.";
    } else {
    // Server-side validation
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = "Both username and password are required.";
    } elseif (strlen($username) < 3) {
        $error = "Invalid username.";
    } else {
        $db = new Database();
        $user = new User($db->getConnection());
        
        $result = $user->login($username, $password);
        if (is_array($result)) {
            $_SESSION['user_id'] = $result['id'];
            $_SESSION['username'] = $result['username'];
            header("Location: /");
            exit();
        } else {
            $error = $result ? $result : "Invalid username or password.";
        }
    }
    } // End CSRF validation
}

require_once 'includes/header.php';
?>

<div class="form-container">
    <h1>Welcome Back</h1>
    <p class="form-subtitle">Sign in to your account to continue</p>

    <?php if ($error): ?>
        <div class="message error show"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                required
                autocomplete="username"
                placeholder="Enter your username"
                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter your password"
            >
        </div>

        <div style="text-align: right; margin-bottom: 1rem;">
            <a href="/forgot_password.php" style="color: var(--primary-color); text-decoration: none; font-size: 0.9rem;">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-primary">Sign In</button>
    </form>

    <p class="form-footer">
        Don't have an account? <a href="/register.php">Create one</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>