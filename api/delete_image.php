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

if (!isset($input['image_id'])) {
    echo json_encode(['success' => false, 'error' => 'Missing image ID']);
    exit();
}

$userId = $_SESSION['user_id'];
$imageId = (int)$input['image_id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    $imageModel = new Image($conn);
    
    // Delete image (includes ownership verification)
    $result = $imageModel->delete($imageId, $userId);
    
    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete image or unauthorized']);
    }
    
} catch (Exception $e) {
    // error_log('Delete error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
?>
