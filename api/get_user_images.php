<?php
session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

require_once '../config/database.php';
require_once '../models/Image.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    $imageModel = new Image($conn);
    
    $userId = $_SESSION['user_id'];
    $images = $imageModel->getUserImages($userId, 20);
    
    echo json_encode([
        'success' => true,
        'images' => $images
    ]);
    
} catch (Exception $e) {
    // error_log('Get images error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to load images']);
}
?>
