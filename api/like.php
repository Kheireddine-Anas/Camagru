<?php
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../models/Like.php';

// Only logged-in users can like
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please login to like photos']);
    exit;
}

require_once '../config/csrf.php';

// Validate CSRF token
if (!validate_csrf_token()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF token']);
    exit;
}

// Only POST requests allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get image ID
$imageId = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
if ($imageId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid image ID']);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $database = new Database();
    $db = $database->getConnection();
    $likeModel = new Like($db);
    
    // Toggle the like
    $result = $likeModel->toggle($imageId, $userId);
    
    echo json_encode([
        'success' => true,
        'liked' => $result['liked'],
        'count' => $result['count']
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to process like']);
}
