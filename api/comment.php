<?php
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../config/Mailer.php';
require_once '../config/csrf.php';
require_once '../models/Comment.php';
require_once '../models/Image.php';
require_once '../models/User.php';

$method = $_SERVER['REQUEST_METHOD'];

// Validate CSRF for state-changing methods
if ($method === 'POST' || $method === 'DELETE') {
    if (!validate_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF token']);
        exit;
    }
}

$database = new Database();
$db = $database->getConnection();
$commentModel = new Comment($db);

switch ($method) {
    case 'GET':
        // Get comments for an image (public)
        $imageId = isset($_GET['image_id']) ? intval($_GET['image_id']) : 0;
        if ($imageId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid image ID']);
            exit;
        }
        
        $comments = $commentModel->getByImageId($imageId);
        echo json_encode(['success' => true, 'comments' => $comments]);
        break;
        
    case 'POST':
        // Add a comment (logged-in users only)
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Please login to comment']);
            exit;
        }
        
        $imageId = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        
        if ($imageId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid image ID']);
            exit;
        }
        
        if (empty($content)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Comment cannot be empty']);
            exit;
        }
        
        // Prevent XSS
        $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
        
        $userId = $_SESSION['user_id'];
        $commentId = $commentModel->add($imageId, $userId, $content);
        
        if ($commentId) {
            // Get the new comment with username
            $newComment = $commentModel->getById($commentId);
            
            // Send email notification to image owner
            sendCommentNotification($db, $imageId, $userId, $content);
            
            echo json_encode([
                'success' => true,
                'comment' => $newComment,
                'count' => $commentModel->getCount($imageId)
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to add comment']);
        }
        break;
        
    case 'DELETE':
        // Delete a comment (owner only)
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Please login']);
            exit;
        }
        
        parse_str(file_get_contents('php://input'), $data);
        $commentId = isset($data['comment_id']) ? intval($data['comment_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
        
        if ($commentId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid comment ID']);
            exit;
        }
        
        $userId = $_SESSION['user_id'];
        if ($commentModel->delete($commentId, $userId)) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Cannot delete this comment']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}

/**
 * Send email notification to image owner when someone comments
 */
function sendCommentNotification($db, $imageId, $commenterId, $commentContent) {
    try {
        $imageModel = new Image($db);
        $userModel = new User($db);
        
        // Get image info
        $image = $imageModel->getById($imageId);
        if (!$image) return;
        
        // Don't notify if user comments on their own image
        if ($image['user_id'] == $commenterId) return;
        
        // Get image owner info
        $owner = $userModel->getById($image['user_id']);
        if (!$owner || !$owner['comment_notification']) return;
        
        // Get commenter info
        $commenter = $userModel->getById($commenterId);
        if (!$commenter) return;
        
        // Send email
        $to = $owner['email'];
        $subject = "New comment on your photo - Camagru";
        
        $safeOwnerName = htmlspecialchars($owner['username']);
        $safeCommenterName = htmlspecialchars($commenter['username']);
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; padding: 30px; }
                h1 { color: #833ab4; }
                .comment-box { background: #f0f0f0; padding: 15px; border-radius: 8px; margin: 20px 0; }
                .btn { display: inline-block; background: #833ab4; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <h1>💬 New Comment!</h1>
                <p>Hi {$safeOwnerName},</p>
                <p><strong>@{$safeCommenterName}</strong> commented on your photo:</p>
                <div class='comment-box'>
                    \"{$commentContent}\"
                </div>
                <p><a href='http://{$_SERVER['HTTP_HOST']}/image.php?id={$imageId}' class='btn'>View Photo</a></p>
                <p style='color: #888; font-size: 12px; margin-top: 30px;'>
                    You can disable comment notifications in your profile settings.
                </p>
            </div>
        </body>
        </html>
        ";
        
        // Use SMTP Mailer for reliable email delivery
        $mailer = new Mailer();
        $mailer->send($to, $subject, $message);
        
    } catch (Exception $e) {
        // Log error but don't break the comment flow
        // error_log("Failed to send comment notification: " . $e->getMessage());
    }
}
