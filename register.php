<?php
require_once 'config/database.php';
require_once 'config/csrf.php';
require_once 'models/User.php';

session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token()) {
        $error = "Invalid form submission. Please try again.";
    } else {
    // Server-side validation
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate all fields are present
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    }
    // Validate username
    elseif (strlen($username) < 4) {
        $error = "Username must be at least 4 characters.";
    }
    elseif (strlen($username) > 20) {
        $error = "Username must not exceed 20 characters.";
    }
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Username can only contain letters, numbers, and underscores.";
    }
    // Validate email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    }
    // Validate password
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    }
    elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter.";
    }
    elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter.";
    }
    elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number.";
    }
    else {
        // All validation passed, try to register
        $db = new Database();
        $user = new User($db->getConnection());
        
        $registrationResult = $user->register($username, $email, $password);

        if ($registrationResult === 'success') {
            $success = "Registration successful! Please check your email for your verification link.";
        } elseif ($registrationResult === 'success_email_failed') {
            $success = "Registration successful, but we could not send the verification email right now. Please try again later or contact support.";
        } elseif ($registrationResult === 'duplicate') {
            $error = "Registration failed. Username or email might already be taken.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
    } // End CSRF validation
}

require_once 'includes/header.php';
?>

<div class="form-container">
    <h1>Join the Community</h1>
    <p class="form-subtitle">Create an account to start sharing your creations</p>

    <?php if ($error): ?>
        <div class="message error show"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message success show"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                required
                autocomplete="email"
                placeholder="you@example.com"
                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
            >
        </div>

        <div class="form-group">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                required
                autocomplete="username"
                placeholder="Choose your username"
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
                autocomplete="new-password"
                placeholder="Enter a strong password"
            >
            <div class="password-hint">
                At least 8 characters with uppercase, lowercase, and a number
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Create Account</button>
    </form>

    <p class="form-footer">
        Already have an account? <a href="/login.php">Sign in</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>