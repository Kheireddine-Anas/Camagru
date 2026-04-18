<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Camagru - Social Gallery</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="stylesheet" href="/public/css/style.css?v=<?php echo time(); ?>">
    <?php if (isset($_SESSION['user_id'])): ?>
    <meta name="csrf-token" content="<?php require_once __DIR__ . '/../config/csrf.php'; echo csrf_token(); ?>">
    <?php endif; ?>
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <a href="/" class="logo">
                    <span class="logo-icon">📸</span>
                    <span class="logo-text">Camagru</span>
                </a>
                <div class="nav-links">
                    <a href="/" class="nav-link <?php echo $current_page == 'index' ? 'active' : ''; ?>">Explore</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/studio.php" class="nav-link <?php echo $current_page == 'studio' ? 'active' : ''; ?>">Studio</a>
                        <a href="/profile.php" class="nav-link <?php echo $current_page == 'profile' ? 'active' : ''; ?>">Profile</a>
                        <a href="/logout.php" class="nav-link">Logout</a>
                    <?php else: ?>
                        <a href="/login.php" class="nav-link <?php echo $current_page == 'login' ? 'active' : ''; ?>">Login</a>
                        <a href="/register.php" class="nav-link btn-register <?php echo $current_page == 'register' ? 'active' : ''; ?>">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>
    <main class="main-content">
