<?php
/**
 * Image Processing Configuration
 * Defines standard dimensions and processing settings
 */
class ImageConfig {
    // Standard output dimensions (all images will be resized to this)
    const OUTPUT_WIDTH = 800;
    const OUTPUT_HEIGHT = 600;
    
    // Maximum upload size (5MB)
    const MAX_UPLOAD_SIZE = 5 * 1024 * 1024;
    
    // Supported formats
    const SUPPORTED_FORMATS = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    
    // Quality settings
    const JPEG_QUALITY = 90;
    const PNG_COMPRESSION = 6; // 0-9, where 9 is maximum compression
    
    // Default sticker settings
    const DEFAULT_STICKER_SIZE = 0.3; // 30% of image width
    const DEFAULT_STICKER_X = 0.5;    // Centered horizontally
    const DEFAULT_STICKER_Y = 0.5;    // Centered vertically
    const DEFAULT_STICKER_ROTATION = 0;
    
    /**
     * Resize image to standard dimensions with aspect ratio preservation
     * Uses letterboxing (black bars) to maintain aspect ratio
     */
    public static function resizeToStandardDimensions($sourceImage, $fillColor = null) {
        $srcWidth = imagesx($sourceImage);
        $srcHeight = imagesy($sourceImage);
        
        // Calculate scaling to fit within standard dimensions
        $scaleX = self::OUTPUT_WIDTH / $srcWidth;
        $scaleY = self::OUTPUT_HEIGHT / $srcHeight;
        $scale = min($scaleX, $scaleY); // Use smaller scale to fit both dimensions
        
        // Calculate new dimensions maintaining aspect ratio
        $newWidth = (int)($srcWidth * $scale);
        $newHeight = (int)($srcHeight * $scale);
        
        // Create standard-sized canvas
        $canvas = imagecreatetruecolor(self::OUTPUT_WIDTH, self::OUTPUT_HEIGHT);
        
        // Set background color (white for JPG, transparent for PNG/GIF)
        if ($fillColor === null) {
            $fillColor = imagecolorallocate($canvas, 255, 255, 255); // White background
        }
        imagefill($canvas, 0, 0, $fillColor);
        
        // Enable alpha blending for transparency
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);
        
        // Calculate centering offsets (letterboxing/pillarboxing)
        $offsetX = (int)((self::OUTPUT_WIDTH - $newWidth) / 2);
        $offsetY = (int)((self::OUTPUT_HEIGHT - $newHeight) / 2);
        
        // Copy and resize source image to center of canvas
        imagecopyresampled(
            $canvas, $sourceImage,
            $offsetX, $offsetY, 0, 0,
            $newWidth, $newHeight,
            $srcWidth, $srcHeight
        );
        
        return $canvas;
    }
    
    /**
     * Get aspect ratio info for image
     */
    public static function getAspectRatioInfo($width, $height) {
        $scaleX = self::OUTPUT_WIDTH / $width;
        $scaleY = self::OUTPUT_HEIGHT / $height;
        $scale = min($scaleX, $scaleY);
        
        $newWidth = (int)($width * $scale);
        $newHeight = (int)($height * $scale);
        $offsetX = (int)((self::OUTPUT_WIDTH - $newWidth) / 2);
        $offsetY = (int)((self::OUTPUT_HEIGHT - $newHeight) / 2);
        
        return [
            'scale' => $scale,
            'newWidth' => $newWidth,
            'newHeight' => $newHeight,
            'offsetX' => $offsetX,
            'offsetY' => $offsetY
        ];
    }
}
