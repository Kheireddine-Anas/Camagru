<?php
/**
 * Animated GIF Processor
 * Handles applying stickers to all frames of animated GIFs
 */

require_once 'ImageConfig.php';

class GifProcessor {
    
    /**
     * Copy image with proper alpha channel support
     */
    private static function imagecopymerge_alpha($dst_im, $src_im, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h) {
        // Get image width and height
        $w = imagesx($src_im);
        $h = imagesy($src_im);
        
        // Create a temporary image
        $cut = imagecreatetruecolor($src_w, $src_h);
        
        // Copy source to temporary
        imagecopy($cut, $dst_im, 0, 0, $dst_x, $dst_y, $src_w, $src_h);
        imagecopy($cut, $src_im, 0, 0, $src_x, $src_y, $src_w, $src_h);
        
        // Blend pixel by pixel
        for ($x = 0; $x < $src_w; $x++) {
            for ($y = 0; $y < $src_h; $y++) {
                $index = imagecolorat($src_im, $x + $src_x, $y + $src_y);
                $rgb = imagecolorsforindex($src_im, $index);
                
                if ($rgb['alpha'] < 127) {
                    $color = imagecolorallocatealpha($cut, $rgb['red'], $rgb['green'], $rgb['blue'], $rgb['alpha']);
                    imagesetpixel($cut, $x, $y, $color);
                }
            }
        }
        
        // Copy back to destination
        imagecopy($dst_im, $cut, $dst_x, $dst_y, 0, 0, $src_w, $src_h);
        imagedestroy($cut);
    }
    
    /**
     * Check if a file is an animated GIF
     */
    public static function isAnimatedGif($filePath) {
        if (!file_exists($filePath)) {
            return false;
        }
        
        $fileContent = file_get_contents($filePath);
        
        // Check for GIF89a header (animated GIFs)
        if (substr($fileContent, 0, 6) !== 'GIF89a') {
            return false;
        }
        
        // Count image blocks (multiple blocks = animated)
        $imageCount = preg_match_all('/\x00\x21\xF9\x04/', $fileContent, $matches);
        
        return $imageCount > 1;
    }
    
    /**
     * Apply sticker to animated GIF (all frames)
     * Returns path to new GIF file
     */
    public static function applyStickerToGif($gifPath, $stickerPath, $params = []) {
        // Default parameters
        $stickerX = $params['x'] ?? 0.5;
        $stickerY = $params['y'] ?? 0.5;
        $stickerSize = $params['size'] ?? 0.3;
        $stickerRotation = $params['rotation'] ?? 0;
        
        // Check if GIF is animated
        if (!self::isAnimatedGif($gifPath)) {
            // If not animated, process as regular image
            return self::applyStickerToStaticImage($gifPath, $stickerPath, $params);
        }
        
        // For animated GIFs, we'll use ImageMagick if available
        // Otherwise, convert first frame only
        if (extension_loaded('imagick')) {
            return self::processWithImageMagick($gifPath, $stickerPath, $params);
        } else {
            // Fallback: process first frame only
            return self::processFirstFrame($gifPath, $stickerPath, $params);
        }
    }
    
    /**
     * Process animated GIF with ImageMagick (if available)
     */
    private static function processWithImageMagick($gifPath, $stickerPath, $params) {
        try {
            $stickerX = $params['x'] ?? 0.5;
            $stickerY = $params['y'] ?? 0.5;
            $stickerSize = $params['size'] ?? 0.3;
            $stickerRotation = $params['rotation'] ?? 0;
            
            // Load GIF
            $gif = new Imagick($gifPath);
            $gif = $gif->coalesceImages();
            
            // Load sticker
            $stickerImg = new Imagick($stickerPath);
            
            // Get GIF dimensions (first frame)
            $gif->setFirstIterator();
            $gifWidth = $gif->getImageWidth();
            $gifHeight = $gif->getImageHeight();
            
            // Calculate sticker dimensions
            $newStickerWidth = (int)($gifWidth * $stickerSize);
            $stickerImg->resizeImage($newStickerWidth, 0, Imagick::FILTER_LANCZOS, 1);
            
            // Apply rotation
            if ($stickerRotation != 0) {
                $stickerImg->rotateImage(new ImagickPixel('none'), -$stickerRotation);
            }
            
            $stickerWidth = $stickerImg->getImageWidth();
            $stickerHeight = $stickerImg->getImageHeight();
            
            // Calculate position
            $destX = (int)(($gifWidth * $stickerX) - ($stickerWidth / 2));
            $destY = (int)(($gifHeight * $stickerY) - ($stickerHeight / 2));
            
            // Apply sticker to each frame
            foreach ($gif as $frame) {
                // Ensure each frame uses a full color palette before compositing
                // This helps preserve sticker colors better
                $frame->setImageFormat('png');
                $frame->compositeImage($stickerImg, Imagick::COMPOSITE_OVER, $destX, $destY);
                $frame->setImageFormat('gif');
            }
            
            // Apply improved color quantization with dithering
            // This helps preserve colors better when converting back to GIF
            $gif = $gif->deconstructImages();
            
            // Use Floyd-Steinberg dithering for better color preservation
            foreach ($gif as $frame) {
                $frame->quantizeImage(256, Imagick::COLORSPACE_RGB, 0, true, false);
            }
            
            $outputPath = tempnam(sys_get_temp_dir(), 'gif_') . '.gif';
            $gif->writeImages($outputPath, true);
            
            return $outputPath;
            
        } catch (Exception $e) {
            // error_log("ImageMagick GIF processing failed: " . $e->getMessage());
            // Fallback to first frame
            return self::processFirstFrame($gifPath, $stickerPath, $params);
        }
    }
    
    /**
     * Fallback: Process first frame only (no ImageMagick)
     */
    private static function processFirstFrame($gifPath, $stickerPath, $params) {
        $stickerX = $params['x'] ?? 0.5;
        $stickerY = $params['y'] ?? 0.5;
        $stickerSize = $params['size'] ?? 0.3;
        $stickerRotation = $params['rotation'] ?? 0;
        
        // Load first frame
        $baseImage = imagecreatefromgif($gifPath);
        if ($baseImage === false) {
            throw new Exception('Failed to load GIF');
        }
        
        // Load sticker
        $sticker = imagecreatefrompng($stickerPath);
        if ($sticker === false) {
            imagedestroy($baseImage);
            throw new Exception('Failed to load sticker');
        }
        
        // Enable alpha blending
        imagealphablending($baseImage, true);
        imagesavealpha($baseImage, true);
        
        // Get dimensions
        $baseWidth = imagesx($baseImage);
        $baseHeight = imagesy($baseImage);
        $stickerWidth = imagesx($sticker);
        $stickerHeight = imagesy($sticker);
        
        // Resize sticker
        $newStickerWidth = (int)($baseWidth * $stickerSize);
        $newStickerHeight = (int)($stickerHeight * ($newStickerWidth / $stickerWidth));
        
        $resizedSticker = imagecreatetruecolor($newStickerWidth, $newStickerHeight);
        
        // Make background transparent
        $transparent = imagecolorallocatealpha($resizedSticker, 0, 0, 0, 127);
        imagefill($resizedSticker, 0, 0, $transparent);
        
        imagealphablending($resizedSticker, false);
        imagesavealpha($resizedSticker, true);
        
        imagecopyresampled($resizedSticker, $sticker, 0, 0, 0, 0,
                          $newStickerWidth, $newStickerHeight, $stickerWidth, $stickerHeight);
        
        // Apply rotation
        if ($stickerRotation > 0) {
            $transparent = imagecolorallocatealpha($resizedSticker, 0, 0, 0, 127);
            $rotatedSticker = imagerotate($resizedSticker, -$stickerRotation, $transparent);
            imagedestroy($resizedSticker);
            $resizedSticker = $rotatedSticker;
            imagealphablending($rotatedSticker, false);
            imagesavealpha($resizedSticker, true);
            $newStickerWidth = imagesx($resizedSticker);
            $newStickerHeight = imagesy($resizedSticker);
        }
        
        // Calculate position
        $destX = (int)(($baseWidth * $stickerX) - ($newStickerWidth / 2));
        $destY = (int)(($baseHeight * $stickerY) - ($newStickerHeight / 2));
        
        // Copy sticker onto base image with alpha blending
        self::imagecopymerge_alpha($baseImage, $resizedSticker, $destX, $destY, 0, 0, $newStickerWidth, $newStickerHeight);
        
        // Save as PNG (losing animation, but better quality than GIF first frame)
        $outputPath = tempnam(sys_get_temp_dir(), 'gif_') . '.png';
        imagepng($baseImage, $outputPath);
        
        // Cleanup
        imagedestroy($baseImage);
        imagedestroy($sticker);
        imagedestroy($resizedSticker);
        
        return $outputPath;
    }
    
    /**
     * Apply sticker to static image (non-animated GIF or other formats)
     */
    private static function applyStickerToStaticImage($imagePath, $stickerPath, $params) {
        return self::processFirstFrame($imagePath, $stickerPath, $params);
    }
}
