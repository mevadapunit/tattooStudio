<?php

namespace App\Helper;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageHelper
{
    /**
     * Resize an image to ensure it does not exceed the max file size (in KB).
     * Forces output to .jpg for perfect size vs quality optimization.
     * FIXES EXIF ORIENTATION ISSUE - images no longer rotate incorrectly!
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $targetFolder (e.g., 'ProfileImage')
     * @param int $maxSizeKB (default: 500)
     * @param int $maxWidth (default: 1200)
     * @param int $maxHeight (default: 1200)
     * @return string|null (filename or null on failure)
     */
    public static function resizeToMaxSize(
        $file,
        string $targetFolder,
        int $maxSizeKB = 500,
        int $maxWidth = 1200,
        int $maxHeight = 1200
    ) {
        try {
            // Force .jpg extension because we use imagejpeg compression loops
            $filename = time() . '_' . uniqid() . '.jpg';
            $tempPath = sys_get_temp_dir() . '/' . $filename;

            // Save the original file temporarily
            $file->move(sys_get_temp_dir(), $filename);

            if (!file_exists($tempPath)) {
                return null;
            }

            // Get image dimensions, type, and EXIF orientation
            list($width, $height, $type) = getimagesize($tempPath);
            $exif = @exif_read_data($tempPath);
            $orientation = $exif['Orientation'] ?? 1;

            // Load original image resource
            switch ($type) {
                case IMAGETYPE_JPEG:
                    $source = imagecreatefromjpeg($tempPath);
                    break;
                case IMAGETYPE_PNG:
                    $source = imagecreatefrompng($tempPath);
                    // Add clean white background underneath transparent PNG assets
                    break;
                case IMAGETYPE_GIF:
                    $source = imagecreatefromgif($tempPath);
                    break;
                default:
                    unlink($tempPath);
                    return null;
            }

            if (!$source) {
                unlink($tempPath);
                return null;
            }

            // ===== FIX ORIENTATION BEFORE RESIZING =====
            // Apply rotation based on EXIF orientation
            switch ($orientation) {
                case 3: // 180° rotation
                    $source = imagerotate($source, 180, 0);
                    break;
                case 6: // 90° CW rotation
                    $source = imagerotate($source, -90, 0);
                    // Swap width and height after rotation
                    [$width, $height] = [$height, $width];
                    break;
                case 8: // 90° CCW rotation
                    $source = imagerotate($source, 90, 0);
                    // Swap width and height after rotation
                    [$width, $height] = [$height, $width];
                    break;
                case 5: // 90° CW + flip
                    $source = imagerotate($source, -90, 0);
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                    [$width, $height] = [$height, $width];
                    break;
                case 7: // 90° CW + flip
                    $source = imagerotate($source, 180, 0);
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                    break;
                case 4: // flip vertical
                    imageflip($source, IMG_FLIP_VERTICAL);
                    break;
                case 2: // flip horizontal
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                    break;
            }
            // ===== END ORIENTATION FIX =====

            // Calculate new dimensions (maintain crisp aspect ratio)
            $ratio = $width / $height;
            $newWidth = $width;
            $newHeight = $height;

            if ($newWidth > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = (int) ($newWidth / $ratio);
            }

            if ($newHeight > $maxHeight) {
                $newHeight = $maxHeight;
                $newWidth = (int) ($newHeight * $ratio);
            }

            // Create canvas with high truecolor depth
            $resizedImage = imagecreatetruecolor($newWidth, $newHeight);

            // For PNG/GIF with transparency, preserve transparency
            if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_GIF) {
                imagealphablending($resizedImage, false);
                imagesavealpha($resizedImage, true);
                $transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
                imagefilledrectangle($resizedImage, 0, 0, $newWidth, $newHeight, $transparent);
            } else {
                // For JPEG, use white background
                $white = imagecolorallocate($resizedImage, 255, 255, 255);
                imagefill($resizedImage, 0, 0, $white);
            }

            // High quality resampled resize
            imagecopyresampled(
                $resizedImage, $source,
                0, 0, 0, 0,
                $newWidth, $newHeight, $width, $height
            );

            $maxSizeBytes = $maxSizeKB * 1024;
            $quality = 90; // Starting at 90 avoids massive file bloat from 100 quality overhead
            $imageData = '';

            // Run compression loop
            do {
                ob_start();
                imagejpeg($resizedImage, null, $quality);
                $imageData = ob_get_clean();
                $currentSize = strlen($imageData);
                $quality -= 5;
            } while ($currentSize > $maxSizeBytes && $quality >= 15);

            // Resource Clean Up
            imagedestroy($source);
            imagedestroy($resizedImage);
            unlink($tempPath);

            // If even at lowest fallback quality it exceeds size limit, return null safety protection
            if ($currentSize > $maxSizeBytes) {
                Log::warning("Image could not be compressed under {$maxSizeKB}KB.");
                return null;
            }

            // Save cleanly via Laravel Storage abstraction layers
            $cleanFolder = str_replace('public/', '', $targetFolder);
            $finalStoragePath = $cleanFolder . '/' . $filename;

            Storage::disk('public')->put($finalStoragePath, $imageData);

            return $filename;
        } catch (\Exception $e) {
            Log::error("Image resizing failed: " . $e->getMessage());
            return null;
        }
    }
}