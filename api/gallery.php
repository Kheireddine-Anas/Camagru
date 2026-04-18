<?php
/**
 * API endpoint for infinite scroll gallery
 * Returns JSON array of images for AJAX loading
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Image.php';
require_once __DIR__ . '/../models/Like.php';

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 5;
$offset = ($page - 1) * $perPage;

try {
    $database = new Database();
    $db = $database->getConnection();
    $imageModel = new Image($db);
    $likeModel = new Like($db);
    
    // Get images
    $images = $imageModel->getAllImages($perPage, $offset);
    $totalImages = $imageModel->getTotalCount();
    $hasMore = ($offset + $perPage) < $totalImages;
    
    // Check if logged-in user has liked each image
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    if ($userId) {
        foreach ($images as &$image) {
            $image['has_liked'] = $likeModel->hasLiked($image['id'], $userId);
        }
        unset($image); // Break reference to avoid array corruption
    }
    
    echo json_encode([
        'success' => true,
        'images' => $images,
        'has_more' => $hasMore,
        'current_page' => $page,
        'total_images' => $totalImages
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load images'
    ]);
}
