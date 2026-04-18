// Studio.js - Webcam capture and image processing

let selectedSticker = null;
let stream = null;
let currentDeviceId = null;
let stickerPosition = { x: 0.5, y: 0.5 }; // Center by default (relative: 0-1)
let stickerSize = 0.3; // 30% of image width by default
let stickerRotation = 0; // Rotation in degrees (0-360)
let currentMode = 'camera'; // 'camera' or 'upload'
let uploadedImage = null;

const video = document.getElementById('webcam');
const canvas = document.getElementById('canvas');
const captureBtn = document.getElementById('captureBtn');
const fileInput = document.getElementById('fileInput');
const stickerGrid = document.getElementById('stickerGrid');
const webcamError = document.getElementById('webcamError');
const statusMessage = document.getElementById('statusMessage');
const cameraModeBtn = document.getElementById('cameraModeBtn');
const uploadModeBtn = document.getElementById('uploadModeBtn');
const cameraMode = document.getElementById('cameraMode');
const uploadMode = document.getElementById('uploadMode');
const uploadPreview = document.getElementById('uploadPreview');
const processUploadBtn = document.getElementById('processUploadBtn');
const isPublicCheckbox = document.getElementById('isPublic');
const isPublicUploadCheckbox = document.getElementById('isPublicUpload');
const uploadPrivacyDiv = document.getElementById('uploadPrivacy');

// Drag state
let isDragging = false;
let isResizing = false;
let isRotating = false;
let dragStartX = 0;
let dragStartY = 0;
let initialSize = 0.3;
let initialRotation = 0;
let activePreview = null;

// Initialize webcam with default camera
async function initWebcam() {
    try {
        // Check if getUserMedia is supported
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Camera API not supported');
        }

        // Stop existing stream if any
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
        }

        const constraints = {
            video: {
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        };

        // console.log('Requesting camera with constraints:', constraints);
        stream = await navigator.mediaDevices.getUserMedia(constraints);

        video.srcObject = stream;
        video.style.display = 'block';
        webcamError.style.display = 'none';

        // Ensure video plays with user interaction
        const playPromise = video.play();
        if (playPromise !== undefined) {
            playPromise.then(() => {
                // console.log('Camera started successfully');
            }).catch(err => {
                // console.error('Video play error:', err);
                // Try muted autoplay for iOS
                video.muted = true;
                video.play();
            });
        }

    } catch (err) {
        // console.error('Webcam access denied:', err);
        // console.error('Error name:', err.name);
        // console.error('Error message:', err.message);

        video.style.display = 'none';
        webcamError.style.display = 'flex';

        // Show specific error message
        let errorMessage = '📷 Camera not available';
        let errorDetail = '';

        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            errorMessage = '🚫 Camera Permission Denied';
            errorDetail = 'Please allow camera access in your browser settings and reload the page.';
        } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
            errorMessage = '📷 No Camera Found';
            errorDetail = 'No camera detected on your device.';
        } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
            errorMessage = '⚠️ Camera In Use';
            errorDetail = 'Camera might be in use by another app. Close other camera apps and try again.';
        } else if (err.name === 'OverconstrainedError') {
            errorMessage = '⚙️ Camera Settings Issue';
            errorDetail = 'Camera does not support the requested settings.';
        } else if (err.name === 'SecurityError') {
            errorMessage = '🔒 HTTPS Required';
            errorDetail = 'Camera access requires HTTPS connection. Use Upload Mode instead.';
        } else {
            errorMessage = '❌ Camera Error';
            errorDetail = err.message || 'Unknown error occurred.';
        }

        webcamError.innerHTML = `
            <p style="font-size: 3rem; margin-bottom: 1rem;">${errorMessage.split(' ')[0]}</p>
            <p style="font-size: 1.1rem; font-weight: 600; margin-bottom: 0.5rem;">${errorMessage}</p>
            <p style="font-size: 0.9rem; margin-bottom: 1rem; padding: 0 1rem;">${errorDetail}</p>
            <button onclick="location.reload()" style="padding: 0.75rem 1.5rem; background: var(--primary); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; margin-bottom: 0.5rem;">🔄 Try Again</button>
            <p style="font-size: 0.85rem; margin-top: 1rem; color: #888;">Or switch to Upload Mode to add photos</p>
        `;

        showStatus(`Camera error: ${errorMessage}`, 'error');
    }
}

// Stop webcam stream
function stopWebcam() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        // console.log('Camera stopped');
    }
}

// Mode switching
function switchMode(mode) {
    currentMode = mode;

    if (mode === 'camera') {
        cameraModeBtn.classList.add('active');
        uploadModeBtn.classList.remove('active');
        cameraMode.style.display = 'block';
        uploadMode.style.display = 'none';
        processUploadBtn.style.display = 'none';
        captureBtn.style.display = 'inline-block';
        uploadPrivacyDiv.style.display = 'none';
        uploadedImage = null;
        clearStickerPreview();
        // Restart camera when switching to camera mode
        initWebcam();
    } else {
        uploadModeBtn.classList.add('active');
        cameraModeBtn.classList.remove('active');
        cameraMode.style.display = 'none';
        uploadMode.style.display = 'block';
        captureBtn.style.display = 'none';
        uploadPrivacyDiv.style.display = 'block';
        processUploadBtn.style.display = 'inline-block';
        clearStickerPreview();
        // Stop camera when switching to upload mode
        stopWebcam();
    }

    // Reset sticker position
    stickerPosition = { x: 0.5, y: 0.5 };
    updatePositionDisplay();
}

cameraModeBtn?.addEventListener('click', () => switchMode('camera'));
uploadModeBtn?.addEventListener('click', () => switchMode('upload'));

// Clear sticker preview
function clearStickerPreview() {
    const existingPreview = document.getElementById('stickerPreview');
    if (existingPreview) {
        existingPreview.remove();
    }
    // Stop live preview
    stopLivePreview();
}

// Show sticker preview on video/image
function showStickerPreview(container, x, y) {
    if (!selectedSticker) return;

    // Remove existing preview
    clearStickerPreview();

    // Create preview element
    const preview = document.createElement('div');
    preview.id = 'stickerPreview';
    preview.style.position = 'absolute';
    preview.style.pointerEvents = 'auto';
    preview.style.zIndex = '1000';
    preview.style.transform = 'translate(-50%, -50%)';
    preview.style.cursor = 'move';
    preview.style.transition = 'none';
    preview.style.display = 'inline-block';
    preview.style.lineHeight = '0';

    const img = document.createElement('img');
    img.src = `/public/stickers/${selectedSticker}`;
    img.style.pointerEvents = 'none';
    img.style.display = 'block';

    // Calculate real size based on container width
    const containerWidth = container.offsetWidth || container.getBoundingClientRect().width;
    const stickerWidth = containerWidth * stickerSize;
    img.style.width = stickerWidth + 'px';
    img.style.height = 'auto';
    img.style.minWidth = stickerWidth + 'px';
    img.style.maxWidth = stickerWidth + 'px';
    img.style.filter = 'drop-shadow(0 2px 8px rgba(0,0,0,0.3))';
    img.style.transform = `rotate(${stickerRotation}deg)`;
    img.style.userSelect = 'none';

    preview.appendChild(img);

    // Add control handles
    const handles = `
        <div class="resize-handle top-left"></div>
        <div class="resize-handle top-right"></div>
        <div class="resize-handle bottom-left"></div>
        <div class="resize-handle bottom-right"></div>
        <div class="rotate-handle"></div>
    `;
    preview.innerHTML += handles;

    container.style.position = 'relative';
    container.appendChild(preview);

    // Position the preview
    preview.style.left = (x * 100) + '%';
    preview.style.top = (y * 100) + '%';

    // Make it interactive
    makeInteractivePreview(preview, container);
}

// Update position display
function updatePositionDisplay() {
    // Position info removed - visual preview is enough
}

// Make sticker preview interactive
function makeInteractivePreview(preview, container) {
    activePreview = preview;

    // Dragging - Mouse events
    preview.addEventListener('mousedown', (e) => {
        if (e.target.classList.contains('resize-handle') || e.target.classList.contains('rotate-handle')) return;
        isDragging = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        preview.style.cursor = 'grabbing';
        e.preventDefault();
    });

    // Dragging - Touch events
    preview.addEventListener('touchstart', (e) => {
        if (e.target.classList.contains('resize-handle') || e.target.classList.contains('rotate-handle')) return;
        if (e.touches.length === 1) {
            isDragging = true;
            const touch = e.touches[0];
            dragStartX = touch.clientX;
            dragStartY = touch.clientY;
            preview.style.cursor = 'grabbing';
            e.preventDefault();
        }
    }, { passive: false });

    // Resize handles - Mouse events
    const resizeHandles = preview.querySelectorAll('.resize-handle');
    resizeHandles.forEach(handle => {
        handle.addEventListener('mousedown', (e) => {
            isResizing = true;
            dragStartX = e.clientX;
            dragStartY = e.clientY;
            initialSize = stickerSize;
            e.stopPropagation();
            e.preventDefault();
        });

        // Resize handles - Touch events
        handle.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                isResizing = true;
                const touch = e.touches[0];
                dragStartX = touch.clientX;
                dragStartY = touch.clientY;
                initialSize = stickerSize;
                e.stopPropagation();
                e.preventDefault();
            }
        }, { passive: false });
    });

    // Rotate handle - Mouse events
    const rotateHandle = preview.querySelector('.rotate-handle');
    if (rotateHandle) {
        rotateHandle.addEventListener('mousedown', (e) => {
            isRotating = true;
            initialRotation = stickerRotation;
            const rect = preview.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            dragStartX = e.clientX - centerX;
            dragStartY = e.clientY - centerY;
            e.stopPropagation();
            e.preventDefault();
        });

        // Rotate handle - Touch events
        rotateHandle.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                isRotating = true;
                initialRotation = stickerRotation;
                const rect = preview.getBoundingClientRect();
                const centerX = rect.left + rect.width / 2;
                const centerY = rect.top + rect.height / 2;
                const touch = e.touches[0];
                dragStartX = touch.clientX - centerX;
                dragStartY = touch.clientY - centerY;
                e.stopPropagation();
                e.preventDefault();
            }
        }, { passive: false });
    }
}

// Global mouse move and up handlers
document.addEventListener('mousemove', handleMove);
document.addEventListener('mouseup', handleEnd);

// Touch event support for mobile
document.addEventListener('touchmove', (e) => {
    if (e.touches.length === 1 && (isDragging || isResizing || isRotating)) {
        const touch = e.touches[0];
        handleMove({ clientX: touch.clientX, clientY: touch.clientY });
        e.preventDefault();
    }
}, { passive: false });

document.addEventListener('touchend', handleEnd);

function handleMove(e) {
    if (!activePreview) return;

    if (isDragging) {
        const container = activePreview.parentElement;
        const rect = container.getBoundingClientRect();
        const clickX = e.clientX - rect.left;
        const clickY = e.clientY - rect.top;

        // Clamp to container bounds
        const clampedX = Math.max(0, Math.min(rect.width, clickX));
        const clampedY = Math.max(0, Math.min(rect.height, clickY));

        const displayX = clampedX / rect.width;
        const displayY = clampedY / rect.height;

        // Update visual position
        activePreview.style.left = (displayX * 100) + '%';
        activePreview.style.top = (displayY * 100) + '%';

        // Store position (both modes use same coordinate system with object-fit: contain)
        stickerPosition.x = displayX;
        stickerPosition.y = displayY;

        // Maintain the image size during drag - prevent any recalculation
        const img = activePreview.querySelector('img');
        if (img) {
            if (!img.dataset.width) {
                img.dataset.width = img.offsetWidth + 'px';
            }
            // Force the width to stay constant during drag
            img.style.width = img.dataset.width;
            img.style.minWidth = img.dataset.width;
            img.style.maxWidth = img.dataset.width;
        }
    }

    if (isResizing) {
        const deltaX = e.clientX - dragStartX;
        const container = activePreview.parentElement;
        const containerWidth = container.offsetWidth || container.getBoundingClientRect().width;
        const sizeChange = deltaX / containerWidth;

        stickerSize = Math.max(0.1, Math.min(0.8, initialSize + sizeChange));

        const img = activePreview.querySelector('img');
        const stickerWidth = containerWidth * stickerSize;
        img.style.width = stickerWidth + 'px';
        img.style.minWidth = stickerWidth + 'px';
        img.style.maxWidth = stickerWidth + 'px';

        // Update position to keep sticker centered at the same visual point
        const rect = container.getBoundingClientRect();
        const previewRect = activePreview.getBoundingClientRect();
        const centerX = previewRect.left + previewRect.width / 2;
        const centerY = previewRect.top + previewRect.height / 2;

        const relX = centerX - rect.left;
        const relY = centerY - rect.top;

        // Clamp to bounds
        const clampedX = Math.max(0, Math.min(rect.width, relX));
        const clampedY = Math.max(0, Math.min(rect.height, relY));

        stickerPosition.x = clampedX / rect.width;
        stickerPosition.y = clampedY / rect.height;
    }

    if (isRotating) {
        const rect = activePreview.getBoundingClientRect();
        const centerX = rect.left + rect.width / 2;
        const centerY = rect.top + rect.height / 2;
        const currentX = e.clientX - centerX;
        const currentY = e.clientY - centerY;

        const startAngle = Math.atan2(dragStartY, dragStartX) * (180 / Math.PI);
        const currentAngle = Math.atan2(currentY, currentX) * (180 / Math.PI);

        stickerRotation = (initialRotation + (currentAngle - startAngle)) % 360;
        if (stickerRotation < 0) stickerRotation += 360;

        const img = activePreview.querySelector('img');
        img.style.transform = `rotate(${stickerRotation}deg)`;
    }
}

function handleEnd() {
    if (isDragging || isResizing || isRotating) {
        if (activePreview) {
            activePreview.style.cursor = 'move';
            // Clear the stored width so next drag captures fresh size
            const img = activePreview.querySelector('img');
            if (img && isDragging) {
                delete img.dataset.width;
            }
            // Update stored width after resize
            if (img && isResizing) {
                img.dataset.width = img.offsetWidth + 'px';
            }
        }
        isDragging = false;
        isResizing = false;
        isRotating = false;
    }
}

// Sticker selection
stickerGrid.addEventListener('click', (e) => {
    const stickerItem = e.target.closest('.sticker-item');
    if (stickerItem) {
        // Remove previous selection
        document.querySelectorAll('.sticker-item').forEach(item => {
            item.classList.remove('selected');
        });

        // Mark as selected
        stickerItem.classList.add('selected');
        selectedSticker = stickerItem.dataset.sticker;

        // Clear old sticker preview when selecting a new sticker
        clearStickerPreview();

        // Reset sticker position to center
        stickerPosition = { x: 0.5, y: 0.5 };

        // Start live preview for camera mode
        if (currentMode === 'camera') {
            startLivePreview();
        }

        // Enable capture button if webcam is active
        if (stream && currentMode === 'camera') {
            captureBtn.disabled = false;
        }

        // Enable upload processing if image uploaded
        if (uploadedImage && currentMode === 'upload') {
            processUploadBtn.disabled = false;
        }

        updatePositionDisplay();
        showStatus('Sticker selected! Click on the image to place it 🎯', 'success');
    }
});

// Position sticker on webcam click
video.addEventListener('click', (e) => {
    if (!selectedSticker || currentMode !== 'camera') return;
    if (document.getElementById('stickerPreview')) return; // Already placed

    const rect = video.getBoundingClientRect();
    const clickX = e.clientX - rect.left;
    const clickY = e.clientY - rect.top;

    // Clamp to container bounds
    const clampedX = Math.max(0, Math.min(rect.width, clickX));
    const clampedY = Math.max(0, Math.min(rect.height, clickY));

    stickerPosition.x = clampedX / rect.width;
    stickerPosition.y = clampedY / rect.height;

    // Show preview overlay
    const videoContainer = video.parentElement;
    showStickerPreview(videoContainer, stickerPosition.x, stickerPosition.y);

    updatePositionDisplay();
    showStatus('Sticker placed! Drag to move, corners to resize, top to rotate ✨', 'success');
});

// Capture photo from webcam
captureBtn.addEventListener('click', async () => {
    if (!selectedSticker) {
        showStatus('Please select a sticker first!', 'error');
        return;
    }

    captureBtn.disabled = true;
    captureBtn.textContent = '⏳ Processing...';

    try {
        // Standard output dimensions (must match PHP ImageConfig)
        const OUTPUT_WIDTH = 800;
        const OUTPUT_HEIGHT = 600;

        // Set canvas to standard dimensions
        canvas.width = OUTPUT_WIDTH;
        canvas.height = OUTPUT_HEIGHT;
        const context = canvas.getContext('2d');

        // Get video dimensions
        const videoWidth = video.videoWidth;
        const videoHeight = video.videoHeight;

        // Calculate scaling to fit video within standard canvas (maintain aspect ratio)
        const scaleX = OUTPUT_WIDTH / videoWidth;
        const scaleY = OUTPUT_HEIGHT / videoHeight;
        const scale = Math.min(scaleX, scaleY);

        // Calculate dimensions maintaining aspect ratio
        const scaledWidth = videoWidth * scale;
        const scaledHeight = videoHeight * scale;

        // Calculate centering offsets (letterboxing/pillarboxing)
        const offsetX = (OUTPUT_WIDTH - scaledWidth) / 2;
        const offsetY = (OUTPUT_HEIGHT - scaledHeight) / 2;

        // Fill background with white (for letterboxing)
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, OUTPUT_WIDTH, OUTPUT_HEIGHT);

        // Save context state before transforming
        context.save();

        // Move to offset position
        context.translate(offsetX + scaledWidth, offsetY);

        // Flip horizontally to match mirror view
        context.scale(-1, 1);

        // Draw video to canvas at calculated size
        context.drawImage(video, 0, 0, scaledWidth, scaledHeight);

        // Restore context
        context.restore();

        // Convert to blob
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));
        if (!blob) {
            throw new Error('Could not generate image data from camera frame');
        }

        // Send to server
        await sendToServer(blob, selectedSticker);

    } catch (err) {
        // console.error('Capture error:', err);
        showStatus('❌ ' + (err.message || 'Failed to capture photo. Please try again.'), 'error');
    } finally {
        captureBtn.disabled = false;
        captureBtn.textContent = '📸 Capture Photo';
    }
});

// File upload preview
fileInput.addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    // Validate file type
    if (!file.type.startsWith('image/')) {
        showStatus('❌ Please select an image file (JPG, PNG, GIF)!', 'error');
        shakeUploadPreview();
        e.target.value = '';
        return;
    }

    // Validate file size (5MB max)
    if (file.size > 5 * 1024 * 1024) {
        showStatus('❌ File too large! Maximum allowed is 5MB', 'error');
        shakeUploadPreview();
        e.target.value = '';
        return;
    }

    // Switch to upload mode and preview
    switchMode('upload');

    // Load image preview
    const reader = new FileReader();
    reader.onload = (e) => {
        uploadedImage = file;
        uploadPreview.innerHTML = `<img src="${e.target.result}" alt="Upload preview" style="width:100%; height:100%; object-fit:contain;" id="previewImage">`;

        // Show process button
        processUploadBtn.style.display = 'inline-block';
        processUploadBtn.disabled = selectedSticker ? false : true;

        // Enable positioning on preview
        const previewImg = document.getElementById('previewImage');
        previewImg.addEventListener('click', (event) => {
            if (!selectedSticker) {
                showStatus('Please select a sticker first!', 'error');
                return;
            }
            if (document.getElementById('stickerPreview')) return; // Already placed

            const rect = previewImg.getBoundingClientRect();
            stickerPosition.x = (event.clientX - rect.left) / rect.width;
            stickerPosition.y = (event.clientY - rect.top) / rect.height;

            // Show preview overlay
            showStickerPreview(uploadPreview, stickerPosition.x, stickerPosition.y);

            updatePositionDisplay();
            showStatus('Sticker placed! Now drag/resize/rotate it ✨', 'success');
        });

        // Enable process button if sticker selected
        if (selectedSticker) {
            processUploadBtn.disabled = false;
        }

        showStatus('Image loaded! Select a sticker and click to position it', 'success');
    };
    reader.readAsDataURL(file);
});

// Process upload button
processUploadBtn.addEventListener('click', async () => {
    if (!uploadedImage || !selectedSticker) {
        const msg = !uploadedImage ? 'Please upload an image first!' : 'Please select a sticker!';
        showStatus('❌ ' + msg, 'error');
        if (!uploadedImage) shakeUploadPreview();
        return;
    }

    processUploadBtn.disabled = true;
    processUploadBtn.textContent = '⏳ Processing...';

    try {
        await sendToServer(uploadedImage, selectedSticker, true);

        // Reset
        uploadedImage = null;
        uploadPreview.innerHTML = '<div class="upload-placeholder">📁 Choose a file to get started</div>';
        fileInput.value = '';
    } catch (err) {
        // console.error('Upload error:', err);
        showStatus('❌ ' + (err.message || 'Failed to process upload'), 'error');
        shakeUploadPreview();
    } finally {
        processUploadBtn.disabled = false;
        processUploadBtn.textContent = '✨ Process Photo';
    }
});

// Send image to server for processing
async function sendToServer(imageData, sticker, isUpload = false) {
    const formData = new FormData();
    formData.append('image', imageData);
    formData.append('sticker', sticker);
    formData.append('stickerX', stickerPosition.x);
    formData.append('stickerY', stickerPosition.y);
    formData.append('stickerSize', stickerSize);
    formData.append('stickerRotation', stickerRotation);

    // Use correct privacy checkbox based on current mode
    const privacyCheckbox = currentMode === 'camera' ? isPublicCheckbox : isPublicUploadCheckbox;
    formData.append('isPublic', privacyCheckbox.checked ? '1' : '0');

    // Add CSRF token
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (csrfToken) {
        formData.append('csrf_token', csrfToken);
    }

    const endpoint = isUpload ? '/api/upload.php' : '/api/capture.php';

    const response = await fetch(endpoint, {
        method: 'POST',
        body: formData
    });

    const responseText = await response.text();
    let result;
    try {
        result = JSON.parse(responseText);
    } catch (parseErr) {
        // Surface non-JSON responses (often PHP warnings/notices) to ease debugging.
        const preview = (responseText || '').trim().slice(0, 200);
        throw new Error(preview || 'Server returned an invalid response');
    }

    if (result.success) {
        showStatus('✅ Photo created successfully!', 'success');
        // Reload thumbnails
        await loadThumbnails();
        // Clear selection
        clearSelection();
    } else {
        const message = result.error || 'Failed to process image';
        showStatus('❌ ' + message, 'error');
        throw new Error(message);
    }
}

// Load user thumbnails
async function loadThumbnails() {
    try {
        const response = await fetch('/api/get_user_images.php');
        const result = await response.json();

        const thumbnailsDiv = document.getElementById('thumbnails');

        if (result.success && result.images.length > 0) {
            thumbnailsDiv.innerHTML = result.images.map(img => `
                <div class="thumbnail-item" data-image-id="${img.id}">
                    <img src="/${img.image_path}" alt="Your photo">
                    <div class="thumbnail-actions">
                        <button class="privacy-btn" data-image-id="${img.id}" data-is-public="${img.is_public}" title="${img.is_public == 1 ? 'Public - Click to make private' : 'Private - Click to make public'}">
                            ${img.is_public == 1 ? '📢' : '🔒'}
                        </button>
                        <button class="delete-btn" data-image-id="${img.id}" title="Delete">
                            🗑️
                        </button>
                    </div>
                    <div class="thumbnail-date">
                        ${formatDate(img.created_at)}
                    </div>
                </div>
            `).join('');

            // Update count
            document.querySelector('.thumbnail-sidebar h3').textContent =
                `Your Creations (${result.images.length})`;
        } else {
            thumbnailsDiv.innerHTML = '<p class="empty-state">No photos yet. Create your first masterpiece!</p>';
            document.querySelector('.thumbnail-sidebar h3').textContent = 'Your Creations (0)';
        }
    } catch (err) {
        // console.error('Failed to load thumbnails:', err);
    }
}

// Delete image
document.addEventListener('click', async (e) => {
    if (e.target.classList.contains('delete-btn') || e.target.closest('.delete-btn')) {
        const btn = e.target.closest('.delete-btn');
        const imageId = btn.dataset.imageId;

        if (!confirm('Are you sure you want to delete this photo?')) {
            return;
        }

        btn.disabled = true;
        btn.textContent = '⏳';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/api/delete_image.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    image_id: imageId,
                    csrf_token: csrfToken
                })
            });

            const result = await response.json();

            if (result.success) {
                showStatus('✅ Photo deleted successfully', 'success');
                await loadThumbnails();
            } else {
                showStatus('❌ Failed to delete photo', 'error');
                btn.disabled = false;
                btn.textContent = '🗑️';
            }
        } catch (err) {
            // console.error('Delete error:', err);
            showStatus('❌ Failed to delete photo', 'error');
            btn.disabled = false;
            btn.textContent = '🗑️';
        }
    }

    // Handle privacy toggle
    if (e.target.classList.contains('privacy-btn') || e.target.closest('.privacy-btn')) {
        const btn = e.target.closest('.privacy-btn');
        const imageId = btn.dataset.imageId;
        const currentIsPublic = btn.dataset.isPublic;
        const newIsPublic = currentIsPublic == 1 ? 0 : 1;

        btn.disabled = true;
        const originalIcon = btn.textContent;
        btn.textContent = '⏳';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/api/update_privacy.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    image_id: imageId,
                    is_public: newIsPublic,
                    csrf_token: csrfToken
                })
            });

            const result = await response.json();

            if (result.success) {
                const statusText = newIsPublic == 1 ? 'Photo is now public 📢' : 'Photo is now private 🔒';
                showStatus('✅ ' + statusText, 'success');
                await loadThumbnails();
            } else {
                showStatus('❌ Failed to update privacy', 'error');
                btn.disabled = false;
                btn.textContent = originalIcon;
            }
        } catch (err) {
            // console.error('Privacy update error:', err);
            showStatus('❌ Failed to update privacy', 'error');
            btn.disabled = false;
            btn.textContent = originalIcon;
        }
    }
});

// Show status message
function showStatus(message, type = 'info') {
    statusMessage.textContent = message;
    statusMessage.className = 'status-message show ' + type;

    setTimeout(() => {
        statusMessage.classList.remove('show');
    }, 5000);
}

// Clear sticker selection
function clearSelection() {
    document.querySelectorAll('.sticker-item').forEach(item => {
        item.classList.remove('selected');
    });
    selectedSticker = null;
    activePreview = null;
    clearStickerPreview();
    if (stream) {
        captureBtn.disabled = true;
    }
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return `${months[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()}`;
}

// Live Preview Functions
let livePreviewInterval = null;
let stickerImage = null;

function startLivePreview() {
    if (!selectedSticker || currentMode !== 'camera') return;

    // Stop any existing preview
    stopLivePreview();

    // Load sticker image
    stickerImage = new Image();
    stickerImage.src = `/public/stickers/${selectedSticker}`;

    stickerImage.onload = () => {
        // Start drawing loop
        livePreviewInterval = setInterval(drawLivePreview, 1000 / 30); // 30 FPS
    };
}

function stopLivePreview() {
    if (livePreviewInterval) {
        clearInterval(livePreviewInterval);
        livePreviewInterval = null;
    }

    // Clear preview canvas
    const previewCanvas = document.getElementById('previewCanvas');
    if (previewCanvas) {
        const ctx = previewCanvas.getContext('2d');
        ctx.clearRect(0, 0, previewCanvas.width, previewCanvas.height);
    }
}

function drawLivePreview() {
    const video = document.getElementById('webcam');
    const previewCanvas = document.getElementById('previewCanvas');

    if (!video || !previewCanvas || !stickerImage || !selectedSticker) {
        stopLivePreview();
        return;
    }

    // Match canvas size to video display size
    const rect = video.getBoundingClientRect();
    previewCanvas.width = rect.width;
    previewCanvas.height = rect.height;

    const ctx = previewCanvas.getContext('2d');
    ctx.clearRect(0, 0, previewCanvas.width, previewCanvas.height);

    // Calculate sticker dimensions
    const stickerWidth = previewCanvas.width * stickerSize;
    const stickerHeight = (stickerImage.height / stickerImage.width) * stickerWidth;

    // Calculate sticker position
    const x = stickerPosition.x * previewCanvas.width;
    const y = stickerPosition.y * previewCanvas.height;

    // Save context for rotation
    ctx.save();
    ctx.translate(x, y);
    ctx.rotate((stickerRotation * Math.PI) / 180);

    // Draw sticker
    ctx.drawImage(
        stickerImage,
        -stickerWidth / 2,
        -stickerHeight / 2,
        stickerWidth,
        stickerHeight
    );

    ctx.restore();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    // Start webcam
    initWebcam();

    // Load user thumbnails
    loadThumbnails();
});

// Add visual shake effect for errors
function shakeUploadPreview() {
    const preview = document.getElementById('uploadPreview');
    if (preview) {
        preview.classList.remove('error-shake');
        void preview.offsetWidth; // Trigger reflow
        preview.classList.add('error-shake');

        // Remove class after animation
        setTimeout(() => {
            preview.classList.remove('error-shake');
        }, 500);
    }
}
