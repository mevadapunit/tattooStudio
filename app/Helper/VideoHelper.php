<?php

namespace App\Helper;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class VideoHelper
{
    /**
     * Compress video using FFmpeg to ≤$maxSizeMB.
     * Outputs MP4 (H.264 + AAC) with fast-start for web streaming.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $targetFolder (e.g., 'IntroductionVidepos')
     * @param int $maxSizeMB (default: 50)
     * @param int $targetBitrate (default: 2000k = 2Mbps)
     * @return string|null (filename or null on failure)
     */
    public static function compressVideo(
        $file,
        string $targetFolder,
        int $maxSizeMB = 50,
        int $targetBitrate = 2000
    ) {
        try {
            if (!self::isFfmpegAvailable()) {
                Log::error("FFmpeg or FFprobe is not available on this server environment.");
                return null;
            }

            $cleanFolder = str_replace('public/', '', $targetFolder);
            $filename = time() . '_' . uniqid();
            $originalExt = strtolower($file->getClientOriginalExtension());
            
            $tempInPath = sys_get_temp_dir() . '/' . $filename . '_in.' . $originalExt;
            $tempOutPath = sys_get_temp_dir() . '/' . $filename . '_out.mp4';

            // Save upload temporarily onto system scratch-disk
            $file->move(sys_get_temp_dir(), basename($tempInPath));

            $maxSizeBytes = $maxSizeMB * 1024 * 1024;
            $currentSize = filesize($tempInPath);

            // Clean up old string references and prepare paths
            $finalFilename = $filename . '.mp4';

            // If it's already under the limit and a native MP4, copy it straight over
            if ($currentSize <= $maxSizeBytes && $originalExt === 'mp4') {
                Storage::disk('public')->put($cleanFolder . '/' . $finalFilename, file_get_contents($tempInPath));
                unlink($tempInPath);
                return $finalFilename;
            }

            $duration = self::getVideoDuration($tempInPath);
            if (!$duration || $duration <= 0) {
                Log::error("Could not parse video duration.");
                unlink($tempInPath);
                return null;
            }

            // Bitrate Math: (Max Size In Bits / Video Length) minus audio footprint overhead
            $maxTotalBitrate = (int)(($maxSizeBytes * 8) / ($duration * 1000));
            $audioBitrate = 128; // kbps
            $calculatedVideoBitrate = $maxTotalBitrate - $audioBitrate;

            // Clamp video track target safely between 400kbps and configured maximum ceiling
            $bitrate = max(400, min($calculatedVideoBitrate, $targetBitrate));

            // FFmpeg Executable Command Architecture
            // Crucial: CRF flag removed to allow strict target bitrate enforcement
            $command = sprintf(
                'ffmpeg -i %s -c:v libx264 -b:v %dk -preset medium -c:a aac -b:a %dk -movflags +faststart -y %s 2>&1',
                escapeshellarg($tempInPath),
                $bitrate,
                $audioBitrate,
                escapeshellarg($tempOutPath)
            );

            exec($command, $output, $returnVar);

            if ($returnVar !== 0 || !file_exists($tempOutPath)) {
                Log::error("FFmpeg compression failed: " . implode("\n", $output));
                self::cleanupTempFiles([$tempInPath, $tempOutPath]);
                return null;
            }

            // Safety Fallback Strategy: If it still overshoots target bytes boundaries, step down 30%
            if (filesize($tempOutPath) > $maxSizeBytes) {
                $bitrate = (int)($bitrate * 0.7);
                $fallbackOutPath = sys_get_temp_dir() . '/' . $filename . '_fallback.mp4';
                
                $fallbackCommand = sprintf(
                    'ffmpeg -i %s -c:v libx264 -b:v %dk -preset fast -c:a aac -b:a 96k -movflags +faststart -y %s 2>&1',
                    escapeshellarg($tempInPath),
                    $bitrate,
                    escapeshellarg($fallbackOutPath)
                );

                exec($fallbackCommand, $fallbackOutput, $fallbackReturnVar);

                if ($fallbackReturnVar === 0 && file_exists($fallbackOutPath) && filesize($fallbackOutPath) <= $maxSizeBytes) {
                    unlink($tempOutPath);
                    $tempOutPath = $fallbackOutPath; // Switch to the successful file
                } else {
                    self::cleanupTempFiles([$tempInPath, $tempOutPath, $fallbackOutPath ?? '']);
                    Log::warning("Video file size cap could not be realistically reached safely.");
                    return null;
                }
            }

            // Direct transfer file to intended final directory target
            Storage::disk('public')->put($cleanFolder . '/' . $finalFilename, file_get_contents($tempOutPath));
            
            // Wipe system temp allocations completely 
            self::cleanupTempFiles([$tempInPath, $tempOutPath]);

            return $finalFilename;

        } catch (\Exception $e) {
            Log::error("Video processing error: " . $e->getMessage());
            return null;
        }
    }

    /** Get video duration in seconds */
    private static function getVideoDuration(string $filePath): ?float
    {
        $command = sprintf(
            "ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 %s 2>&1",
            escapeshellarg($filePath)
        );
        exec($command, $output, $returnVar);
        
        if ($returnVar !== 0 || empty($output[0])) {
            return null;
        }
        return (float)$output[0];
    }

    /** Check if FFmpeg is installed */
    public static function isFfmpegAvailable(): bool
    {
        exec('ffmpeg -version 2>&1', $out1, $res1);
        exec('ffprobe -version 2>&1', $out2, $res2);
        return ($res1 === 0 && $res2 === 0);
    }

    /** Safe cleanup array helper method */
    private static function cleanupTempFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (!empty($path) && file_exists($path)) {
                unlink($path);
            }
        }
    }
}