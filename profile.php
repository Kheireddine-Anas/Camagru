<?php
require_once 'config/database.php';
require_once 'config/csrf.php';
require_once 'models/User.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';

$userId = $_SESSION['user_id'];

// Fetch current data
$stmt = $conn->prepare("SELECT username, email, comment_notification, profile_photo FROM users WHERE id = :id");
$stmt->bindParam(':id', $userId);
$stmt->execute();
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token for all POST requests
    if (!validate_csrf_token()) {
        $error = "Invalid form submission. Please try again.";
    } else {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'upload_profile_photo') {
        // Handle profile photo upload
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_photo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            // Validate file type
            if (!in_array($file['type'], $allowedTypes)) {
                $error = "Only JPG and PNG files are allowed.";
            }
            // Validate file size
            elseif ($file['size'] > $maxSize) {
                $error = "File size must be less than 5MB.";
            }
            else {
                // Generate unique filename
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
                $uploadPath = 'uploads/profiles/' . $filename;
                
                // Delete old profile photo if exists
                if (!empty($userData['profile_photo']) && file_exists($userData['profile_photo'])) {
                    unlink($userData['profile_photo']);
                }
                
                // Move uploaded file
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Update database
                    $userModel = new User($conn);
                    if ($userModel->updateProfilePhoto($userId, $uploadPath)) {
                        $success = "Profile photo updated successfully.";
                        $userData['profile_photo'] = $uploadPath;
                    } else {
                        $error = "Failed to update profile photo in database.";
                    }
                } else {
                    $error = "Failed to upload profile photo.";
                }
            }
        } else {
            $error = "Please select a photo to upload.";
        }
    }
    elseif ($action === 'update_profile') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $notification = isset($_POST['comment_notification']) ? 1 : 0;
        
        // Validate username
        if (empty($username)) {
            $error = "Username is required.";
        } elseif (strlen($username) < 4) {
            $error = "Username must be at least 4 characters.";
        } elseif (strlen($username) > 20) {
            $error = "Username must not exceed 20 characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = "Username can only contain letters, numbers, and underscores.";
        }
        // Validate email
        elseif (empty($email)) {
            $error = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        }
        else {
            try {
                $stmt = $conn->prepare("UPDATE users SET username = :username, email = :email, comment_notification = :notification WHERE id = :id");
                $stmt->bindParam(':notification', $notification);
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':id', $userId);
                
                if ($stmt->execute()) {
                    $_SESSION['username'] = $username;
                    $success = "Profile updated successfully.";
                    $userData['username'] = $username;
                    $userData['email'] = $email;
                    $userData['comment_notification'] = isset($_POST['comment_notification']);
                }
            } catch (PDOException $e) {
                $error = ($e->getCode() == '23000' || $e->getCode() == '1062') ? "Username or email already taken." : "Update failed.";
            }
        }
    } elseif ($action === 'update_password') {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate password
        if (empty($new_password)) {
            $error = "Password is required.";
        } elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters.";
        } elseif (!preg_match('/[A-Z]/', $new_password)) {
            $error = "Password must contain at least one uppercase letter.";
        } elseif (!preg_match('/[a-z]/', $new_password)) {
            $error = "Password must contain at least one lowercase letter.";
        } elseif (!preg_match('/[0-9]/', $new_password)) {
            $error = "Password must contain at least one number.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmt->bindParam(':password', $hashed);
            $stmt->bindParam(':id', $userId);
            if ($stmt->execute()) {
                $success = "Password updated successfully.";
            }
        }
    }
    } // End CSRF validation
}

require_once 'includes/header.php';
?>

<div class="profile-container">
    <h2>User Profile</h2>
    
    <?php if ($error): ?>
        <div class="message error show"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message success show"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="form-section">
        <h3>Profile Photo</h3>
        <div class="profile-photo-section">
            <div class="current-photo">
                <?php if (!empty($userData['profile_photo'])): ?>
                    <img src="/<?php echo htmlspecialchars($userData['profile_photo']); ?>" alt="Profile Photo" class="profile-photo-preview">
                <?php else: ?>
                    <div class="profile-photo-placeholder">
                        <span><?php echo strtoupper(substr($userData['username'], 0, 1)); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <form method="POST" enctype="multipart/form-data" class="profile-photo-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="upload_profile_photo">
                <div class="form-group">
                    <label for="profile_photo">Upload New Photo (JPG/PNG, max 5MB)</label>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/jpg" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload Photo</button>
            </form>
        </div>
    </div>

    <div class="form-section">
        <h3>Account Information</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($userData['username']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userData['email']); ?>" required>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" name="comment_notification" id="notif" <?php echo $userData['comment_notification'] ? 'checked' : ''; ?>>
                <label for="notif">Receive email notifications for comments</label>
            </div>
            <button type="submit" class="btn btn-primary">Update Information</button>
        </form>
    </div>

    <div class="form-section">
        <h3>Change Password</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_password">
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                <div class="password-hint">
                    At least 8 characters with uppercase, lowercase, and a number
                </div>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>