<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'models/Image.php';
require_once 'models/Like.php';
require_once 'models/Comment.php';

// Get image ID
$imageId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($imageId <= 0) {
    header('Location: /');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$imageModel = new Image($db);
$likeModel = new Like($db);
$commentModel = new Comment($db);

// Get image data
$image = $imageModel->getById($imageId);

if (!$image) {
    header('Location: /');
    exit;
}

// Check if private image belongs to current user
if (!$image['is_public'] && (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $image['user_id'])) {
    header('Location: /');
    exit;
}

// Get likes and comments
$likeCount = $likeModel->getCount($imageId);
$hasLiked = isset($_SESSION['user_id']) ? $likeModel->hasLiked($imageId, $_SESSION['user_id']) : false;
$comments = $commentModel->getByImageId($imageId);
$commentCount = count($comments);

$isLoggedIn = isset($_SESSION['user_id']);
$currentUserId = $isLoggedIn ? $_SESSION['user_id'] : null;

// If AJAX request, return JSON
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'image' => [
            'id' => $image['id'],
            'image_path' => $image['image_path'],
            'username' => $image['username'],
            'user_id' => $image['user_id'],
            'created_at' => $image['created_at'],
            'is_public' => $image['is_public'],
            'profile_photo' => $image['profile_photo']
        ],
        'like_count' => $likeCount,
        'has_liked' => $hasLiked,
        'comments' => $comments,
        'comment_count' => $commentCount,
        'is_logged_in' => $isLoggedIn,
        'current_user_id' => $currentUserId
    ]);
    exit;
}

require_once 'includes/header.php';
?>

<div class="image-page-container">
    <div class="image-detail-card">
        <!-- Image Section -->
        <div class="image-detail-left">
            <img src="/<?php echo htmlspecialchars($image['image_path']); ?>" 
                 alt="Photo by <?php echo htmlspecialchars($image['username']); ?>">
        </div>
        
        <!-- Info Section -->
        <div class="image-detail-right">
            <!-- Header -->
            <div class="image-detail-header">
                <div class="image-author-info">
                    <?php if (!empty($image['profile_photo'])): ?>
                        <img src="/<?php echo htmlspecialchars($image['profile_photo']); ?>" alt="<?php echo htmlspecialchars($image['username']); ?>" class="author-avatar">
                    <?php else: ?>
                        <span class="author-avatar"><?php echo strtoupper(substr($image['username'], 0, 1)); ?></span>
                    <?php endif; ?>
                    <span class="author-name">@<?php echo htmlspecialchars($image['username']); ?></span>
                </div>
                <div class="image-date">
                    <?php echo date('M j, Y', strtotime($image['created_at'])); ?>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="image-detail-actions">
                <button class="action-btn like-btn <?php echo $hasLiked ? 'liked' : ''; ?>" 
                        data-image-id="<?php echo $imageId; ?>"
                        <?php echo !$isLoggedIn ? 'disabled title="Login to like"' : ''; ?>>
                    <span class="like-icon"><?php echo $hasLiked ? '❤️' : '🤍'; ?></span>
                    <span class="like-count"><?php echo $likeCount; ?></span>
                </button>
                <span class="action-btn comment-count-btn">
                    <span>💬</span>
                    <span class="comment-count-display"><?php echo $commentCount; ?></span>
                </span>
                <button class="action-btn share-btn" id="shareBtn" title="Share">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92 1.61 0 2.92-1.31 2.92-2.92s-1.31-2.92-2.92-2.92z"/>
                    </svg>
                    <span>Share</span>
                </button>
            </div>
            
            <!-- Share Menu -->
            <div class="share-menu-standalone" id="shareMenu" style="display: none;">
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
            <div class="comments-section">
                <h3>Comments</h3>
                
                <div class="comments-list" id="commentsList">
                    <?php if (empty($comments)): ?>
                        <p class="no-comments">No comments yet. Be the first to comment!</p>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment-item" data-comment-id="<?php echo $comment['id']; ?>">
                                <div class="comment-header">
                                    <span class="comment-author">@<?php echo htmlspecialchars($comment['username']); ?></span>
                                    <span class="comment-date"><?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?></span>
                                    <?php if ($isLoggedIn && $comment['user_id'] == $currentUserId): ?>
                                        <button class="delete-comment-btn" data-comment-id="<?php echo $comment['id']; ?>" title="Delete">🗑️</button>
                                    <?php endif; ?>
                                </div>
                                <p class="comment-content"><?php echo htmlspecialchars($comment['content']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Comment Form -->
                <?php if ($isLoggedIn): ?>
                    <form class="comment-form" id="commentForm" data-image-id="<?php echo $imageId; ?>">
                        <div class="comment-input-wrapper">
                            <textarea name="content" id="commentInput" 
                                   placeholder="Add a comment..." 
                                   rows="1"
                                   maxlength="500" required></textarea>
                            <button type="submit" class="comment-send-btn" title="Post">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                    <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" fill="currentColor"/>
                                </svg>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="login-prompt">
                        <a href="/login.php">Login</a> to like and comment
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="back-link">
        <a href="/" class="btn btn-secondary">← Back to Gallery</a>
    </div>
</div>

<script>
// Handle browser back button - redirect to home page
window.addEventListener('popstate', (e) => {
    // If user clicks back from image.php, go to home page
    window.location.href = '/';
});

// Like functionality
document.querySelector('.like-btn')?.addEventListener('click', async function() {
    if (this.disabled) return;
    
    const imageId = this.dataset.imageId;
    const likeIcon = this.querySelector('.like-icon');
    const likeCount = this.querySelector('.like-count');
    
    try {
        const formData = new FormData();
        formData.append('image_id', imageId);
        
        // Add CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) {
            formData.append('csrf_token', csrfToken);
        }
        
        const response = await fetch('/api/like.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            this.classList.toggle('liked', result.liked);
            likeIcon.textContent = result.liked ? '❤️' : '🤍';
            likeCount.textContent = result.count;
        } else if (result.error) {
            alert(result.error);
        }
    } catch (err) {
        //console.error('Like error:', err);
    }
});

// Comment functionality
document.getElementById('commentForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const imageId = this.dataset.imageId;
    const input = document.getElementById('commentInput');
    const content = input.value.trim();
    
    if (!content) return;
    
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Posting...';
    
    try {
        const formData = new FormData();
        formData.append('image_id', imageId);
        formData.append('content', content);
        
         // Add CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) {
            formData.append('csrf_token', csrfToken);
        }
        
        const response = await fetch('/api/comment.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Add new comment to list
            const commentsList = document.getElementById('commentsList');
            const noComments = commentsList.querySelector('.no-comments');
            if (noComments) noComments.remove();
            
            const commentHtml = `
                <div class="comment-item" data-comment-id="${result.comment.id}">
                    <div class="comment-header">
                        <span class="comment-author">@${result.comment.username}</span>
                        <span class="comment-date">Just now</span>
                        <button class="delete-comment-btn" data-comment-id="${result.comment.id}" title="Delete">🗑️</button>
                    </div>
                    <p class="comment-content">${escapeHtml(result.comment.content)}</p>
                </div>
            `;
            commentsList.insertAdjacentHTML('beforeend', commentHtml);
            
            // Update count
            document.querySelector('.comment-count-display').textContent = result.count;
            
            // Clear input
            input.value = '';
            
            // Add delete handler to new comment
            attachDeleteHandler(commentsList.lastElementChild.querySelector('.delete-comment-btn'));
        } else if (result.error) {
            alert(result.error);
        }
    } catch (err) {
        //console.error('Comment error:', err);
        alert('Failed to post comment');
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Post';
    }
});

// Delete comment functionality
function attachDeleteHandler(btn) {
    if (!btn) return;
    btn.addEventListener('click', async function() {
        if (!confirm('Delete this comment?')) return;
        
        const commentId = this.dataset.commentId;
        
        try {
            // Add CSRF token
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const params = new URLSearchParams();
            params.append('comment_id', commentId);
            if (csrfToken) {
                params.append('csrf_token', csrfToken);
            }

            const response = await fetch('/api/comment.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            });
            
            const result = await response.json();
            
            if (result.success) {
                const commentItem = this.closest('.comment-item');
                commentItem.remove();
                
                // Update count
                const countEl = document.querySelector('.comment-count-display');
                countEl.textContent = Math.max(0, parseInt(countEl.textContent) - 1);
            } else if (result.error) {
                alert(result.error);
            }
        } catch (err) {
            //console.error('Delete error:', err);
        }
    });
}

// Attach handlers to existing delete buttons
document.querySelectorAll('.delete-comment-btn').forEach(attachDeleteHandler);

// Helper to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Share functionality
const shareBtn = document.getElementById('shareBtn');
const shareMenu = document.getElementById('shareMenu');
const shareMenuClose = document.getElementById('shareMenuClose');

shareBtn.addEventListener('click', (e) => {
    e.preventDefault();
    const isVisible = shareMenu.style.display !== 'none';
    shareMenu.style.display = isVisible ? 'none' : 'block';
});

shareMenuClose.addEventListener('click', () => {
    shareMenu.style.display = 'none';
});

// Handle share options
document.querySelectorAll('.share-option').forEach(option => {
    option.addEventListener('click', async (e) => {
        e.preventDefault();
        const platform = option.dataset.platform;
        
        const imageUrl = window.location.href;
        const imageFullUrl = document.querySelector('.image-detail-left img').src;
        const authorName = document.querySelector('.author-name').textContent;
        const shareText = `Check out this photo by ${authorName} on Camagru!`;
        
        switch (platform) {
            case 'facebook':
                window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(imageUrl)}`, 
                    '_blank', 'width=600,height=400');
                break;
                
            case 'whatsapp':
                window.open(`https://api.whatsapp.com/send?text=${encodeURIComponent(shareText + ' ' + imageUrl)}`, 
                    '_blank');
                break;
                
            case 'copy':
                try {
                    await navigator.clipboard.writeText(imageUrl);
                    showToast('Link copied!');
                    shareMenu.style.display = 'none';
                } catch (err) {
                    //console.error('Failed to copy:', err);
                    // Fallback for older browsers
                    const textarea = document.createElement('textarea');
                    textarea.value = imageUrl;
                    textarea.style.position = 'fixed';
                    textarea.style.opacity = '0';
                    document.body.appendChild(textarea);
                    textarea.select();
                    try {
                        document.execCommand('copy');
                        showToast('Link copied!');
                        shareMenu.style.display = 'none';
                    } catch (err2) {
                        showToast('Failed to copy link', 'error');
                    }
                    document.body.removeChild(textarea);
                }
                break;
        }
        
        if (platform !== 'copy') {
            setTimeout(() => shareMenu.style.display = 'none', 300);
        }
    });
});

/**
 * Show toast notification
 */
function showToast(message, type = 'success') {
    // Remove existing toast if any
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.textContent = message;
    
    // Add to body
    document.body.appendChild(toast);
    
    // Trigger animation
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}
</script>

<?php require_once 'includes/footer.php'; ?>
