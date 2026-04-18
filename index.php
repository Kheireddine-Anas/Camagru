<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'models/Image.php';
require_once 'models/Like.php';

// Initial load - first 5 images (single column feed)
$perPage = 5;
$database = new Database();
$db = $database->getConnection();
$imageModel = new Image($db);
$likeModel = new Like($db);

$images = $imageModel->getAllImages($perPage, 0);
$totalImages = $imageModel->getTotalCount();
$hasMore = $perPage < $totalImages;

$isLoggedIn = isset($_SESSION['user_id']);
$currentUserId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Check if user has liked each image
if ($isLoggedIn) {
    foreach ($images as &$image) {
        $image['has_liked'] = $likeModel->hasLiked($image['id'], $currentUserId);
    }
    unset($image); // Break reference to avoid array corruption
}

require_once 'includes/header.php';
?>

<div class="gallery-container">
    <section id="gallery-content" class="gallery-grid">
        <?php if (empty($images)): ?>
            <div class="empty-state">
                <div class="empty-icon">📷</div>
                <h2>No images yet</h2>
                <p>Be the first to create and share your masterpiece!</p>
                <?php if ($isLoggedIn): ?>
                    <a href="/studio.php" class="btn btn-primary" style="margin-top: 1.5rem; width: auto; display: inline-block;">Create Your First Photo</a>
                <?php else: ?>
                    <a href="/register.php" class="btn btn-primary" style="margin-top: 1.5rem; width: auto; display: inline-block;">Join Now</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($images as $image): ?>
                <div class="gallery-item-wrapper">
                    <!-- User Profile Section -->
                    <div class="gallery-item-header">
                        <?php if (!empty($image['profile_photo'])): ?>
                            <img src="/<?php echo htmlspecialchars($image['profile_photo']); ?>" 
                                 alt="<?php echo htmlspecialchars($image['username']); ?>" 
                                 class="gallery-user-avatar">
                        <?php else: ?>
                            <div class="gallery-user-avatar-placeholder">
                                <span><?php echo strtoupper(substr($image['username'], 0, 1)); ?></span>
                            </div>
                        <?php endif; ?>
                        <span class="gallery-username">@<?php echo htmlspecialchars($image['username']); ?></span>
                    </div>
                    
                    <!-- Image -->
                    <a href="/image.php?id=<?php echo $image['id']; ?>" class="gallery-item" data-image-id="<?php echo $image['id']; ?>">
                        <img src="/<?php echo htmlspecialchars($image['image_path']); ?>" 
                             alt="Photo by <?php echo htmlspecialchars($image['username']); ?>"
                             loading="lazy">
                    </a>
                    
                    <!-- Action Buttons (Like & Comment) -->
                    <?php if ($isLoggedIn): ?>
                        <div class="gallery-item-actions">
                            <button class="gallery-action-btn gallery-like-btn <?php echo ($image['has_liked'] ?? false) ? 'liked' : ''; ?>" 
                                    data-image-id="<?php echo $image['id']; ?>"
                                    title="Like">
                                <span class="action-icon"><?php echo ($image['has_liked'] ?? false) ? '❤️' : '🤍'; ?></span>
                            </button>
                            <button class="gallery-action-btn gallery-comment-btn" 
                                    data-image-id="<?php echo $image['id']; ?>"
                                    title="Comment">
                                <span class="action-icon">💬</span>
                            </button>
                            <span class="gallery-like-count"><?php echo $image['like_count'] ?? 0; ?> likes</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if ($hasMore): ?>
        <div class="infinite-scroll-loader" id="scrollLoader">
            <div class="spinner"></div>
            <p>Loading more photos...</p>
        </div>
    <?php endif; ?>
    
    <div class="end-of-gallery" id="endOfGallery" style="display:none;">
        <p>🎉 You've reached the end!</p>
    </div>
</div>

<script src="/public/js/modal.js"></script>
<script>
let currentPage = 1;
let isLoading = false;
let hasMoreImages = <?php echo $hasMore ? 'true' : 'false'; ?>;

// Infinite scroll implementation
window.addEventListener('scroll', () => {
    if (isLoading || !hasMoreImages) return;
    
    const loader = document.getElementById('scrollLoader');
    if (!loader) return;
    
    const loaderPosition = loader.getBoundingClientRect().top;
    const screenHeight = window.innerHeight;
    
    // Load more when loader is 200px from viewport
    if (loaderPosition < screenHeight + 200) {
        loadMoreImages();
    }
});

async function loadMoreImages() {
    if (isLoading || !hasMoreImages) return;
    
    isLoading = true;
    currentPage++;
    
    const loader = document.getElementById('scrollLoader');
    if (loader) loader.style.display = 'flex';
    
    try {
        const response = await fetch(`/api/gallery.php?page=${currentPage}`);
        const result = await response.json();
        
        if (result.success && result.images.length > 0) {
            const gallery = document.getElementById('gallery-content');
            const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
            
            result.images.forEach(image => {
                // Profile photo HTML
                const profilePhotoHtml = image.profile_photo 
                    ? `<img src="/${escapeHtml(image.profile_photo)}" alt="${escapeHtml(image.username)}" class="gallery-user-avatar">`
                    : `<div class="gallery-user-avatar-placeholder"><span>${image.username.charAt(0).toUpperCase()}</span></div>`;
                
                // Like button with correct icon and class
                const likeIcon = image.has_liked ? '❤️' : '🤍';
                const likedClass = image.has_liked ? 'liked' : '';
                
                // Action buttons (only for logged-in users)
                const actionsHtml = isLoggedIn 
                    ? `<div class="gallery-item-actions">
                            <button class="gallery-action-btn gallery-like-btn ${likedClass}" data-image-id="${image.id}" title="Like">
                                <span class="action-icon">${likeIcon}</span>
                            </button>
                            <button class="gallery-action-btn gallery-comment-btn" data-image-id="${image.id}" title="Comment">
                                <span class="action-icon">💬</span>
                            </button>
                            <span class="gallery-like-count">${image.like_count || 0} likes</span>
                       </div>`
                    : '';
                
                const imageHtml = `
                    <div class="gallery-item-wrapper">
                        <div class="gallery-item-header">
                            ${profilePhotoHtml}
                            <span class="gallery-username">@${escapeHtml(image.username)}</span>
                        </div>
                        <a href="/image.php?id=${image.id}" class="gallery-item" data-image-id="${image.id}">
                            <img src="/${escapeHtml(image.image_path)}" 
                                 alt="Photo by ${escapeHtml(image.username)}"
                                 loading="lazy">
                        </a>
                        ${actionsHtml}
                    </div>
                `;
                gallery.insertAdjacentHTML('beforeend', imageHtml);
            });
            
            // Attach event listeners to new like/comment buttons
            if (isLoggedIn) {
                attachGalleryActionListeners();
            }
            
            hasMoreImages = result.has_more;
            
            if (!hasMoreImages) {
                if (loader) loader.style.display = 'none';
                document.getElementById('endOfGallery').style.display = 'block';
            }
        }
    } catch (err) {
        //console.error('Failed to load more images:', err);
    } finally {
        isLoading = false;
        if (loader && hasMoreImages) loader.style.display = 'flex';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Attach event listeners to gallery action buttons
function attachGalleryActionListeners() {
    // Like buttons
    document.querySelectorAll('.gallery-like-btn').forEach(btn => {
        if (!btn.dataset.listenerAttached) {
            btn.addEventListener('click', handleGalleryLike);
            btn.dataset.listenerAttached = 'true';
        }
    });
    
    // Comment buttons
    document.querySelectorAll('.gallery-comment-btn').forEach(btn => {
        if (!btn.dataset.listenerAttached) {
            btn.addEventListener('click', handleGalleryComment);
            btn.dataset.listenerAttached = 'true';
        }
    });
}

// Handle like button click in gallery
async function handleGalleryLike(e) {
    e.preventDefault();
    e.stopPropagation();
    
    const button = e.currentTarget;
    const imageId = button.dataset.imageId;
    const icon = button.querySelector('.action-icon');
    const likeCountSpan = button.parentElement.querySelector('.gallery-like-count');
    
    try {
        const formData = new FormData();
        formData.append('image_id', imageId);
        
        const response = await fetch('/api/like.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            icon.textContent = result.liked ? '❤️' : '🤍';
            if (result.liked) {
                button.classList.add('liked');
            } else {
                button.classList.remove('liked');
            }
            likeCountSpan.textContent = `${result.count} likes`;
        }
    } catch (error) {
        //console.error('Error toggling like:', error);
    }
}

// Handle comment button click - opens modal
function handleGalleryComment(e) {
    e.preventDefault();
    e.stopPropagation();
    
    const button = e.currentTarget;
    const imageId = button.dataset.imageId;
    
    // Open modal (from modal.js)
    if (typeof openModal === 'function') {
        openModal(imageId);
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    attachGalleryActionListeners();
});
</script>

<!-- Image Modal (Instagram-style) -->
<div id="imageModal" class="modal" style="display: none;">
    <div class="modal-overlay"></div>
    <button class="modal-close" aria-label="Close">&times;</button>
    <div class="modal-content">
        <div class="modal-image-section">
            <img id="modalImage" src="" alt="">
        </div>
        
        <div class="modal-sidebar">
            <!-- Header -->
            <div class="modal-header">
                <div class="modal-author-info">
                    <div class="author-avatar" id="modalAuthorAvatar"></div>
                    <span class="author-name" id="modalAuthorName"></span>
                </div>
                <div class="modal-date" id="modalDate"></div>
            </div>
            
            <!-- Actions -->
            <div class="modal-actions">
                <button class="action-btn like-btn" id="modalLikeBtn" data-image-id="">
                    <span class="like-icon" id="modalLikeIcon">🤍</span>
                    <span class="like-count" id="modalLikeCount">0</span>
                </button>
                <button class="action-btn share-btn" id="modalShareBtn" title="Share">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92 1.61 0 2.92-1.31 2.92-2.92s-1.31-2.92-2.92-2.92z"/>
                    </svg>
                </button>
            </div>
            
            <!-- Share Menu (hidden by default) -->
            <div class="share-menu" id="modalShareMenu" style="display: none;">
                <div class="share-menu-header">
                    <span>Share this photo</span>
                    <button class="share-menu-close" id="shareMenuClose">&times;</button>
                </div>
                <div class="share-menu-options">
                    <button class="share-option" data-platform="facebook">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="#1877F2">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                        <span>Facebook</span>
                    </button>
                    <button class="share-option" data-platform="whatsapp">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="#25D366">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                        </svg>
                        <span>WhatsApp</span>
                    </button>
                    <button class="share-option" data-platform="copy">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="#666">
                            <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
                        </svg>
                        <span>Copy Link</span>
                    </button>
                </div>
            </div>
            
            <!-- Comments Section -->
            <div class="modal-comments-section">
                <h3>Comments (<span id="modalCommentCount">0</span>)</h3>
                <div class="modal-comments-list" id="modalCommentsList">
                    <!-- Comments will be dynamically inserted here -->
                </div>
            </div>
            
            <!-- Add Comment Form -->
            <div class="modal-comment-form" id="modalCommentForm" style="display: none;">
                <form id="modalAddCommentForm">
                    <input type="hidden" id="modalCommentImageId" name="image_id">
                    <div class="comment-input-wrapper">
                        <textarea 
                            id="modalCommentContent" 
                            name="content" 
                            placeholder="Add a comment..." 
                            rows="1" 
                            maxlength="500"
                            required></textarea>
                        <button type="submit" class="comment-send-btn" title="Post">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" fill="currentColor"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="modal-login-prompt" id="modalLoginPrompt" style="display: none;">
                <p>Please <a href="/login.php">login</a> to like or comment</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>