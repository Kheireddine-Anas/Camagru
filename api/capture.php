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
require_once '../config/ImageConfig.php';
require_once '../config/csrf.php';

// Validate CSRF
if (!validate_csrf_token()) {
    echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF token']);
    exit();
}

// Check if image and sticker are provided
if (!isset($_FILES['image']) || !isset($_POST['sticker'])) {
    echo json_encode(['success' => false, 'error' => 'Missing image or sticker']);
    exit();
}

$userId = $_SESSION['user_id'];
$stickerFile = basename($_POST['sticker']); // Sanitize filename

try {
    // Get image data from uploaded file
    $imageData = file_get_contents($_FILES['image']['tmp_name']);
    
    if ($imageData === false) {
        throw new Exception('Failed to read image data');
    }
    
    // Create image from string
    $sourceImage = imagecreatefromstring($imageData);
    if ($sourceImage === false) {
        throw new Exception('Invalid image format');
    }
    
    // Resize to standard dimensions (800x600) with aspect ratio preservation
    $baseImage = ImageConfig::resizeToStandardDimensions($sourceImage);
    imagedestroy($sourceImage); // Free original image memory
    
    // Load sticker
    $stickerPath = "../public/stickers/" . $stickerFile;
    if (!file_exists($stickerPath)) {
        imagedestroy($baseImage);
        throw new Exception('Sticker not found');
    }
    
    $sticker = imagecreatefrompng($stickerPath);
    if ($sticker === false) {
        imagedestroy($baseImage);
        throw new Exception('Failed to load sticker');
    }
    
    // Enable alpha blending for transparency
    imagealphablending($baseImage, true);
    imagesavealpha($baseImage, true);
    
    // Get dimensions (now standardized)
    $baseWidth = ImageConfig::OUTPUT_WIDTH;
    $baseHeight = ImageConfig::OUTPUT_HEIGHT;
    $stickerWidth = imagesx($sticker);
    $stickerHeight = imagesy($sticker);
    
    // Get custom position from POST (default to center if not provided)
    $stickerX = isset($_POST['stickerX']) ? floatval($_POST['stickerX']) : ImageConfig::DEFAULT_STICKER_X;
    $stickerY = isset($_POST['stickerY']) ? floatval($_POST['stickerY']) : ImageConfig::DEFAULT_STICKER_Y;
    $stickerSize = isset($_POST['stickerSize']) ? floatval($_POST['stickerSize']) : ImageConfig::DEFAULT_STICKER_SIZE;
    
    // Resize sticker based on size parameter (relative to base image width)
    $newStickerWidth = (int)($baseWidth * $stickerSize);
    $newStickerHeight = (int)($stickerHeight * ($newStickerWidth / $stickerWidth));
    
    // Create resized sticker
    $resizedSticker = imagecreatetruecolor($newStickerWidth, $newStickerHeight);
    imagealphablending($resizedSticker, false);
    imagesavealpha($resizedSticker, true);
    imagecopyresampled($resizedSticker, $sticker, 0, 0, 0, 0, 
                       $newStickerWidth, $newStickerHeight, $stickerWidth, $stickerHeight);
    
    // Apply rotation if specified
    $stickerRotation = isset($_POST['stickerRotation']) ? floatval($_POST['stickerRotation']) : ImageConfig::DEFAULT_STICKER_ROTATION;
    if ($stickerRotation > 0) {
        $transparent = imagecolorallocatealpha($resizedSticker, 0, 0, 0, 127);
        $rotatedSticker = imagerotate($resizedSticker, -$stickerRotation, $transparent);
        imagedestroy($resizedSticker);
        $resizedSticker = $rotatedSticker;
        imagesavealpha($resizedSticker, true);
        // Update dimensions after rotation
        $newStickerWidth = imagesx($resizedSticker);
        $newStickerHeight = imagesy($resizedSticker);
    }
    
    // Calculate position based on relative coordinates (subtract half sticker size to center on click point)
    $destX = (int)(($baseWidth * $stickerX) - ($newStickerWidth / 2));
    $destY = (int)(($baseHeight * $stickerY) - ($newStickerHeight / 2));
    
    // Allow stickers to be partially outside image bounds
    // Only copy the visible portion
    $srcX = 0;
    $srcY = 0;
    $srcWidth = $newStickerWidth;
    $srcHeight = $newStickerHeight;
    $copyDestX = $destX;
    $copyDestY = $destY;
    
    // Adjust if sticker goes beyond left edge
    if ($destX < 0) {
        $srcX = -$destX;
        $srcWidth -= $srcX;
        $copyDestX = 0;
    }
    
    // Adjust if sticker goes beyond top edge
    if ($destY < 0) {
        $srcY = -$destY;
        $srcHeight -= $srcY;
        $copyDestY = 0;
    }
    
    // Adjust if sticker goes beyond right edge
    if ($destX + $newStickerWidth > $baseWidth) {
        $srcWidth = $baseWidth - $destX;
    }
    
    // Adjust if sticker goes beyond bottom edge
    if ($destY + $newStickerHeight > $baseHeight) {
        $srcHeight = $baseHeight - $destY;
    }
    
    // Copy sticker onto base image (only visible portion)
    if ($srcWidth > 0 && $srcHeight > 0) {
        imagecopy($baseImage, $resizedSticker, $copyDestX, $copyDestY, $srcX, $srcY, $srcWidth, $srcHeight);
    }
    
    // Generate unique filename
    $filename = time() . '_' . $userId . '_' . bin2hex(random_bytes(8)) . '.jpg';
    $uploadDir = '../public/uploads/';
    $filepath = $uploadDir . $filename;
    
    // Ensure upload directory exists and is writable (important for Linux bind mounts)
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        throw new Exception('Upload directory could not be created');
    }

    if (!is_writable($uploadDir)) {
        @chmod($uploadDir, 0775);
    }

    if (!is_writable($uploadDir)) {
        throw new Exception('Upload directory is not writable by web server');
    }
    
    // Save final image with standard quality
    if (!imagejpeg($baseImage, $filepath, ImageConfig::JPEG_QUALITY)) {
        imagedestroy($baseImage);
        imagedestroy($sticker);
        imagedestroy($resizedSticker);
        $lastError = error_get_last();
        $details = $lastError && isset($lastError['message']) ? ' (' . $lastError['message'] . ')' : '';
        throw new Exception('Failed to save image' . $details);
    }
    
    // Clean up
    imagedestroy($baseImage);
    imagedestroy($sticker);
    imagedestroy($resizedSticker);
    
    // Get privacy setting
    $isPublic = isset($_POST['isPublic']) ? intval($_POST['isPublic']) : 1;
    
    // Save to database
    $db = new Database();
    $conn = $db->getConnection();
    $imageModel = new Image($conn);
    
    $imagePath = 'public/uploads/' . $filename;
    $imageId = $imageModel->create($userId, $imagePath, null, $isPublic);
    
    if ($imageId) {
        echo json_encode([
            'success' => true,
            'image_id' => $imageId,
            'path' => '/' . $imagePath
        ]);
    } else {
        // Delete file if database insert failed
        unlink($filepath);
        throw new Exception('Failed to save to database');
    }
    
} catch (Exception $e) {
    // error_log('Capture error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
