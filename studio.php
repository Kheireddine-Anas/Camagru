<?php
session_start();

// Require authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit();
}

require_once 'config/database.php';
require_once 'models/Image.php';

$db = new Database();
$conn = $db->getConnection();
$imageModel = new Image($conn);

// Get user's images for thumbnail sidebar
$userImages = $imageModel->getUserImages($_SESSION['user_id'], 20);

// Get available stickers
$stickers = [];
$stickerDir = __DIR__ . '/public/stickers/';
if (is_dir($stickerDir)) {
    $files = scandir($stickerDir);
    foreach ($files as $file) {
        if (preg_match('/\.(png|jpg|jpeg|gif)$/i', $file)) {
            $stickers[] = [
                'name' => pathinfo($file, PATHINFO_FILENAME),
                'filename' => $file
            ];
        }
    }
}

require_once 'includes/header.php';
?>

<div class="studio-container">
    <div class="studio-main">
        <!-- Webcam Section -->
        <div id="cameraMode" class="capture-mode">
            <div class="webcam-wrapper">
                <div class="webcam-section">
                    <video id="webcam" autoplay playsinline muted></video>
                    <canvas id="previewCanvas" class="preview-canvas"></canvas>
                    <canvas id="canvas" style="display:none;"></canvas>
                    <div id="webcamError" class="webcam-error" style="display:none;">
                        <p>📷 Camera not available</p>
                        <p>Loading camera...</p>
                    </div>
                </div>
                
                <!-- Camera controls at bottom -->
                <div class="camera-controls-bottom">
                    <div class="privacy-toggle">
                        <label class="privacy-label">
                            <input type="checkbox" id="isPublic" checked>
                            <span>📢 Make Public (visible in gallery)</span>
                        </label>
                    </div>
                    <button id="captureBtn" class="btn btn-primary btn-block" disabled>
                        📸 Capture & Create
                    </button>
                </div>
            </div>
        </div>

        <!-- Upload Section -->
        <div id="uploadMode" class="capture-mode" style="display:none;">
            <div class="upload-wrapper">
                <div class="upload-section">
                    <div class="upload-preview" id="uploadPreview">
                        <div class="upload-placeholder">
                            <p style="color: var(--text-light);">Or upload an image</p>
                        </div>
                    </div>
                </div>
                
                <!-- Upload controls at bottom -->
                <div class="upload-controls-bottom">
                    <input type="file" id="fileInput" accept="image/*" style="display:none;">
                    <div class="privacy-toggle" id="uploadPrivacy" style="display:none;">
                        <label class="privacy-label">
                            <input type="checkbox" id="isPublicUpload" checked>
                            <span>📢 Make Public (visible in gallery)</span>
                        </label>
                    </div>
                    <label for="fileInput" class="btn btn-secondary btn-block">
                        📁 Choose File
                    </label>
                    <button id="processUploadBtn" class="btn btn-primary btn-block" style="display:none;" disabled>
                        📸 Capture & Create
                    </button>
                </div>
            </div>
        </div>

        <!-- Sticker Selection -->
        <div class="sticker-section section-card">
            <h3 class="section-title">Choose a Sticker</h3>
            <div class="sticker-grid" id="stickerGrid">
                <?php if (empty($stickers)): ?>
                    <p class="empty-state">No stickers available yet.</p>
                <?php else: ?>
                    <?php foreach ($stickers as $sticker): ?>
                        <div class="sticker-item" data-sticker="<?php echo htmlspecialchars($sticker['filename']); ?>">
                            <img src="/public/stickers/<?php echo htmlspecialchars($sticker['filename']); ?>" 
                                 alt="<?php echo htmlspecialchars($sticker['name']); ?>">
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mode Selector at bottom -->
        <div class="mode-selector">
            <button id="cameraModeBtn" class="mode-btn active">
                📷 Camera Mode
            </button>
            <button id="uploadModeBtn" class="mode-btn">
                📤 Upload Mode
            </button>
        </div>

        <div id="statusMessage" class="status-message"></div>
    </div>

    <!-- Sidebar with thumbnails -->
    <aside class="thumbnail-sidebar">
        <h3>Your Creations (<?php echo count($userImages); ?>)</h3>
        <div id="thumbnails" class="thumbnails-grid">
            <?php if (empty($userImages)): ?>
                <p class="empty-state">No photos yet. Create your first masterpiece!</p>
            <?php else: ?>
                <?php foreach ($userImages as $img): ?>
                    <div class="thumbnail-item" data-image-id="<?php echo $img['id']; ?>">
                        <img src="/<?php echo htmlspecialchars($img['image_path']); ?>" 
                             alt="Your photo">
                        <button class="delete-btn" data-image-id="<?php echo $img['id']; ?>" title="Delete">
                            🗑️
                        </button>
                        <div class="thumbnail-date">
                            <?php echo date('M j, Y', strtotime($img['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>
</div>

<script src="/public/js/studio.js"></script>
<?php require_once 'includes/footer.php'; ?>
