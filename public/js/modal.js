/**
 * Image Modal Viewer (Instagram-style)
 * Handles displaying images in a popup overlay with likes and comments
 */

// Modal state
let currentImageId = null;
let isLoggedIn = false;
let currentUserId = null;

// Initialize modal functionality when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    initializeModal();
    attachGalleryItemListeners();
});

/**
 * Initialize modal event listeners
 */
function initializeModal() {
    const modal = document.getElementById('imageModal');
    const modalOverlay = modal.querySelector('.modal-overlay');
    const modalClose = modal.querySelector('.modal-close');

    // Close modal when clicking overlay
    modalOverlay.addEventListener('click', closeModal);

    // Close modal when clicking close button
    modalClose.addEventListener('click', closeModal);

    // Close modal with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.style.display !== 'none') {
            closeModal();
        }
    });

    // Like button handler
    const likeBtn = document.getElementById('modalLikeBtn');
    likeBtn.addEventListener('click', handleModalLike);

    // Comment form handler
    const commentForm = document.getElementById('modalAddCommentForm');
    commentForm.addEventListener('submit', handleModalComment);

    // Share button handler
    const shareBtn = document.getElementById('modalShareBtn');
    shareBtn.addEventListener('click', toggleShareMenu);

    // Share menu close button
    const shareMenuClose = document.getElementById('shareMenuClose');
    shareMenuClose.addEventListener('click', closeShareMenu);

    // Share options handlers
    document.querySelectorAll('.share-option').forEach(option => {
        option.addEventListener('click', handleShare);
    });

    // Handle browser back button
    window.addEventListener('popstate', (e) => {
        const modal = document.getElementById('imageModal');
        if (modal && modal.style.display === 'flex') {
            closeModal(false); // Don't push history again
        }
    });
}

/**
 * Attach click listeners to gallery items
 */
function attachGalleryItemListeners() {
    document.addEventListener('click', (e) => {
        const galleryItem = e.target.closest('.gallery-item');
        if (galleryItem) {
            e.preventDefault();
            const imageId = galleryItem.dataset.imageId;
            if (imageId) {
                openModal(imageId);
            }
        }
    });
}

/**
 * Open modal and load image data
 */
async function openModal(imageId) {
    currentImageId = imageId;
    const modal = document.getElementById('imageModal');

    // Show modal with loading state
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling

    // Update URL without page reload
    history.pushState({ imageId }, '', `/image.php?id=${imageId}`);

    try {
        // Fetch image data via AJAX
        const response = await fetch(`/image.php?id=${imageId}&ajax=1`);
        const data = await response.json();

        if (data.success) {
            populateModal(data);
        } else {
            // console.error('Failed to load image data');
            closeModal();
        }
    } catch (error) {
        // console.error('Error loading image:', error);
        closeModal();
    }
}

/**
 * Populate modal with image data
 */
function populateModal(data) {
    const { image, like_count, has_liked, comments, comment_count, is_logged_in, current_user_id } = data;

    // Store user state
    isLoggedIn = is_logged_in;
    currentUserId = current_user_id;

    // Set image
    const modalImage = document.getElementById('modalImage');
    modalImage.src = `/${image.image_path}`;
    modalImage.alt = `Photo by ${image.username}`;

    // Set author info
    const authorAvatar = document.getElementById('modalAuthorAvatar');
    const authorName = document.getElementById('modalAuthorName');

    // Set profile photo or placeholder
    if (image.profile_photo) {
        authorAvatar.innerHTML = `<img src="/${image.profile_photo}" alt="${image.username}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">`;
    } else {
        authorAvatar.innerHTML = `<span style="font-size: 14px; font-weight: 600; color: white;">${image.username.charAt(0).toUpperCase()}</span>`;
        authorAvatar.style.background = 'linear-gradient(135deg, var(--primary-color), var(--secondary-color))';
    }

    authorName.textContent = `@${image.username}`;

    // Set date
    const modalDate = document.getElementById('modalDate');
    const createdDate = new Date(image.created_at);
    modalDate.textContent = createdDate.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });

    // Set like button
    const likeBtn = document.getElementById('modalLikeBtn');
    const likeIcon = document.getElementById('modalLikeIcon');
    const likeCount = document.getElementById('modalLikeCount');

    likeBtn.dataset.imageId = image.id;
    likeIcon.textContent = has_liked ? '❤️' : '🤍';
    likeCount.textContent = like_count;

    if (has_liked) {
        likeBtn.classList.add('liked');
    } else {
        likeBtn.classList.remove('liked');
    }

    if (!isLoggedIn) {
        likeBtn.disabled = true;
        likeBtn.title = 'Login to like';
    } else {
        likeBtn.disabled = false;
        likeBtn.title = '';
    }

    // Populate comments
    populateComments(comments, comment_count);

    // Show/hide comment form based on login status
    const commentForm = document.getElementById('modalCommentForm');
    const loginPrompt = document.getElementById('modalLoginPrompt');

    if (isLoggedIn) {
        commentForm.style.display = 'block';
        loginPrompt.style.display = 'none';
        document.getElementById('modalCommentImageId').value = image.id;
    } else {
        commentForm.style.display = 'none';
        loginPrompt.style.display = 'block';
    }
}

/**
 * Populate comments section
 */
function populateComments(comments, count) {
    const commentsList = document.getElementById('modalCommentsList');
    const commentCount = document.getElementById('modalCommentCount');

    commentCount.textContent = count;

    if (comments.length === 0) {
        commentsList.innerHTML = '<div class="empty-comments">No comments yet. Be the first to comment!</div>';
        return;
    }

    commentsList.innerHTML = comments.map(comment => {
        const commentDate = new Date(comment.created_at);
        const formattedDate = commentDate.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        const deleteBtn = (isLoggedIn && currentUserId == comment.user_id)
            ? `<button class="comment-delete" data-comment-id="${comment.id}">🗑️</button>`
            : '';

        return `
            <div class="comment-item" data-comment-id="${comment.id}">
                <div class="comment-header">
                    <span class="comment-username">@${escapeHtml(comment.username)}</span>
                    <div>
                        <span class="comment-date">${formattedDate}</span>
                        ${deleteBtn}
                    </div>
                </div>
                <div class="comment-content">${escapeHtml(comment.content)}</div>
            </div>
        `;
    }).join('');

    // Attach delete listeners
    commentsList.querySelectorAll('.comment-delete').forEach(btn => {
        btn.addEventListener('click', handleDeleteComment);
    });
}

/**
 * Handle like button click in modal
 */
async function handleModalLike(e) {
    e.preventDefault();

    if (!isLoggedIn) {
        return;
    }

    const imageId = currentImageId;
    const likeBtn = document.getElementById('modalLikeBtn');
    const likeIcon = document.getElementById('modalLikeIcon');
    const likeCount = document.getElementById('modalLikeCount');

    try {
        const formData = new FormData();
        formData.append('image_id', imageId);

        const response = await fetch('/api/like.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Update UI
            likeIcon.textContent = result.liked ? '❤️' : '🤍';
            likeCount.textContent = result.count;

            if (result.liked) {
                likeBtn.classList.add('liked');
            } else {
                likeBtn.classList.remove('liked');
            }

            // Update gallery item overlay if visible
            updateGalleryItemStats(imageId, result.count, null);
        }
    } catch (error) {
        // console.error('Error toggling like:', error);
    }
}

/**
 * Handle comment form submission in modal
 */
async function handleModalComment(e) {
    e.preventDefault();

    if (!isLoggedIn) {
        return;
    }

    const form = e.target;
    const imageId = document.getElementById('modalCommentImageId').value;
    const content = document.getElementById('modalCommentContent').value.trim();

    if (!content) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('image_id', imageId);
        formData.append('content', content);

        const response = await fetch('/api/comment.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Reload comments
            const imageResponse = await fetch(`/image.php?id=${imageId}&ajax=1`);
            const imageData = await imageResponse.json();

            if (imageData.success) {
                populateComments(imageData.comments, imageData.comment_count);

                // Update gallery item overlay
                updateGalleryItemStats(imageId, null, imageData.comment_count);
            }

            // Clear form
            document.getElementById('modalCommentContent').value = '';
        } else {
            alert(result.message || 'Failed to post comment');
        }
    } catch (error) {
        // console.error('Error posting comment:', error);
        alert('Failed to post comment');
    }
}

/**
 * Handle comment deletion
 */
async function handleDeleteComment(e) {
    e.preventDefault();

    const commentId = e.target.dataset.commentId;

    if (!confirm('Are you sure you want to delete this comment?')) {
        return;
    }

    try {
        const response = await fetch(`/api/comment.php?id=${commentId}`, {
            method: 'DELETE'
        });

        const result = await response.json();

        if (result.success) {
            // Reload comments
            const imageResponse = await fetch(`/image.php?id=${currentImageId}&ajax=1`);
            const imageData = await imageResponse.json();

            if (imageData.success) {
                populateComments(imageData.comments, imageData.comment_count);

                // Update gallery item overlay
                updateGalleryItemStats(currentImageId, null, imageData.comment_count);
            }
        } else {
            alert(result.message || 'Failed to delete comment');
        }
    } catch (error) {
        // console.error('Error deleting comment:', error);
        alert('Failed to delete comment');
    }
}

/**
 * Update gallery item stats overlay (likes/comments count)
 */
function updateGalleryItemStats(imageId, likeCount, commentCount) {
    const galleryItem = document.querySelector(`.gallery-item[data-image-id="${imageId}"]`);
    if (!galleryItem) return;

    const overlay = galleryItem.querySelector('.gallery-item-overlay');
    if (!overlay) return;

    const stats = overlay.querySelectorAll('.stat-count');
    if (likeCount !== null && stats[0]) {
        stats[0].textContent = likeCount;
    }
    if (commentCount !== null && stats[1]) {
        stats[1].textContent = commentCount;
    }
}

/**
 * Close modal
 */
function closeModal(updateHistory = true) {
    const modal = document.getElementById('imageModal');
    modal.style.display = 'none';
    document.body.style.overflow = ''; // Restore scrolling
    currentImageId = null;

    // Update URL back to gallery
    if (updateHistory) {
        history.pushState({}, '', '/');
    }
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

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

/**
 * Toggle share menu visibility
 */
function toggleShareMenu(e) {
    e.preventDefault();
    e.stopPropagation();

    const shareMenu = document.getElementById('modalShareMenu');
    const isVisible = shareMenu.style.display !== 'none';

    if (isVisible) {
        closeShareMenu();
    } else {
        shareMenu.style.display = 'block';
    }
}

/**
 * Close share menu
 */
function closeShareMenu() {
    const shareMenu = document.getElementById('modalShareMenu');
    shareMenu.style.display = 'none';
}

/**
 * Handle share button clicks
 */
async function handleShare(e) {
    e.preventDefault();
    const platform = e.currentTarget.dataset.platform;

    if (!currentImageId) return;

    // Build the share URL (full URL to the image)
    const protocol = window.location.protocol;
    const host = window.location.host;
    const imageUrl = `${protocol}//${host}/image.php?id=${currentImageId}`;

    // Get image details for sharing
    const modalImage = document.getElementById('modalImage');
    const imageFullUrl = modalImage.src;
    const authorName = document.getElementById('modalAuthorName').textContent;
    const shareText = `Check out this photo by ${authorName} on Camagru!`;

    switch (platform) {
        case 'facebook':
            // Facebook Share Dialog
            const facebookUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(imageUrl)}`;
            window.open(facebookUrl, '_blank', 'width=600,height=400');
            break;

        case 'whatsapp':
            // WhatsApp Share
            const whatsappUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(shareText + ' ' + imageUrl)}`;
            window.open(whatsappUrl, '_blank');
            break;

        case 'copy':
            // Copy link to clipboard
            try {
                await navigator.clipboard.writeText(imageUrl);
                showToast('Link copied!');
                closeShareMenu();
            } catch (err) {
                // console.error('Failed to copy:', err);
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
                    closeShareMenu();
                } catch (err2) {
                    showToast('Failed to copy link', 'error');
                }
                document.body.removeChild(textarea);
            }
            break;
    }

    // Close share menu after action (except for copy which shows feedback)
    if (platform !== 'copy') {
        setTimeout(closeShareMenu, 300);
    }
}
