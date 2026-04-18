<?php
session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

require_once '../config/database.php';
require_once '../config/csrf.php';
require_once '../models/Image.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate CSRF
if (empty($input['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF token']);
    exit();
}

if (!isset($input['image_id']) || !isset($input['is_public'])) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit();
}

$userId = $_SESSION['user_id'];
$imageId = intval($input['image_id']);
$isPublic = intval($input['is_public']);

// Validate is_public value (0 or 1)
if ($isPublic !== 0 && $isPublic !== 1) {
    echo json_encode(['success' => false, 'error' => 'Invalid privacy value']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    $imageModel = new Image($conn);
    
    // Verify ownership
    if (!$imageModel->isOwner($imageId, $userId)) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        exit();
    }
    
    // Update privacy
    if ($imageModel->updatePrivacy($imageId, $isPublic)) {
        echo json_encode([
            'success' => true,
            'message' => 'Privacy updated successfully',
            'is_public' => $isPublic
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update privacy']);
    }
    
} catch (Exception $e) {
    // error_log('Update privacy error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
?>
