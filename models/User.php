<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Mailer.php';

class User {
    private $conn;
    private $table = "users";

    public function __construct($db) {
        $this->conn = $db;
    }

    private function sendEmail($to, $subject, $message) {
        // Use custom SMTP Mailer for Gmail authentication
        $mailer = new Mailer();
        return $mailer->send($to, $subject, $message);
    }

    public function register($username, $email, $password) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $token = bin2hex(random_bytes(16));
        
        $query = "INSERT INTO " . $this->table . " (username, email, password, verification_token) VALUES (:username, :email, :password, :token)";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':token', $token);
        
        try {
            if ($stmt->execute()) {
                $verify_link = "https://" . $_SERVER['HTTP_HOST'] . "/verify.php?token=" . $token;
                $subject = "Verify your Camagru account";
                $message = "Hello $username,\n\nPlease click the link below to verify your account:\n$verify_link";
                if ($this->sendEmail($email, $subject, $message)) {
                    return 'success';
                }

                // Keep account creation successful even if SMTP fails.
                return 'success_email_failed';
            }
        } catch (PDOException $e) {
            // Check for duplicate key violation (MySQL: 23000 or 1062)
            if ($e->getCode() == '23000' || $e->getCode() == '1062') {
                return 'duplicate';
            }
            throw $e;
        }
        return 'error';
    }

    public function verify($token) {
        $query = "UPDATE " . $this->table . " SET is_verified = 1, verification_token = NULL WHERE verification_token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function login($username, $password) {
        $query = "SELECT id, username, password, is_verified FROM " . $this->table . " WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_verified']) {
                return "Please verify your email address first. Check your inbox for the verification link.";
            }
            return $user;
        }
        return false;
    }

    public function requestPasswordReset($email) {
        // Check if email exists
        $query = "SELECT id, username FROM " . $this->table . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Always return true for security (don't reveal if email exists)
        if (!$user) {
            return true;
        }
        
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour expiration
        
        // Save token to database
        $query = "UPDATE " . $this->table . " SET reset_token = :token, reset_token_expires = :expires WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':expires', $expires);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        // Send reset email
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=" . $token;
        $subject = "Reset your Camagru password";
        $message = "Hello " . $user['username'] . ",\n\n";
        $message .= "You requested to reset your password. Click the link below to reset it:\n\n";
        $message .= $reset_link . "\n\n";
        $message .= "This link will expire in 1 hour.\n\n";
        $message .= "If you didn't request this, please ignore this email.\n";
        
        return $this->sendEmail($email, $subject, $message);
    }

    public function validateResetToken($token) {
        $query = "SELECT id, username, reset_token_expires FROM " . $this->table . " 
                  WHERE reset_token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return false;
        }
        
        // Check if token is expired
        if (strtotime($user['reset_token_expires']) < time()) {
            return false;
        }
        
        return $user;
    }

    public function resetPassword($token, $newPassword) {
        // Validate token first
        $user = $this->validateResetToken($token);
        
        if (!$user) {
            return false;
        }
        
        // Hash new password
        $hashed_password = password_hash($newPassword, PASSWORD_BCRYPT);
        
        // Update password and clear reset token
        $query = "UPDATE " . $this->table . " 
                  SET password = :password, reset_token = NULL, reset_token_expires = NULL 
                  WHERE reset_token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':token', $token);
        
        return $stmt->execute();
    }

    /**
     * Get user by ID
     */
    public function getById($userId) {
        $query = "SELECT id, username, email, comment_notification, profile_photo, created_at 
                  FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update user profile photo
     */
    public function updateProfilePhoto($userId, $photoPath) {
        $query = "UPDATE " . $this->table . " SET profile_photo = :photo WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':photo', $photoPath);
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Get user profile photo
     */
    public function getProfilePhoto($userId) {
        $query = "SELECT profile_photo FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['profile_photo'] : null;
    }
}
?>