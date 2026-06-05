<?php

namespace App\Services\AI;

use App\Models\Media;
use App\Models\AiGenerationHistory;
use Illuminate\Support\Str;

class WatermarkService
{
    /**
     * Watermark the generated media item.
     * Apply visible watermark "Demuregram AI" and invisible metadata containing the Generation Record ID.
     */
    public function watermark(Media $media, string $generationId): void
    {
        // 1. Inject invisible watermark metadata into the DB record
        $metadata = $media->metadata ?? [];
        $metadata['watermark'] = [
            'visible_text' => 'Demuregram AI',
            'has_logo_overlay' => true,
            'invisible_metadata' => [
                'generation_id' => $generationId,
                'platform' => 'Demuregram',
                'licensed_use' => 'Personal AI Avatar output',
                'timestamp' => now()->toIso8601String(),
            ]
        ];
        $media->metadata = $metadata;
        $media->save();

        // 2. Perform physical image watermarking if file exists and GD extension is enabled
        if ($media->type->isImage() && extension_loaded('gd')) {
            try {
                $path = public_path($media->source_path);
                if (!file_exists($path)) {
                    // Try storage path fallback
                    $path = storage_path('app/public/' . str_replace('storage/', '', $media->source_path));
                }

                if (file_exists($path)) {
                    $info = getimagesize($path);
                    if ($info) {
                        $mime = $info['mime'];
                        $image = null;

                        if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                            $image = imagecreatefromjpeg($path);
                        } elseif ($mime === 'image/png') {
                            $image = imagecreatefrompng($path);
                        }

                        if ($image) {
                            $width = imagesx($image);
                            $height = imagesy($image);

                            // Colors: Premium Emerald Green and clean white drop-shadow
                            $emerald = imagecolorallocatealpha($image, 16, 185, 129, 20); // semi-translucent emerald (#10b981)
                            $white = imagecolorallocate($image, 255, 255, 255);
                            $shadow = imagecolorallocate($image, 0, 0, 0);

                            // Draw a stylish frosted dark emerald bar at the bottom
                            imagefilledrectangle($image, 0, $height - 40, $width, $height, $emerald);

                            // Write visible watermark text "Created with Demuregram AI"
                            $text = "Created with Demuregram AI  |  Record ID: " . substr($generationId, 0, 8);
                            
                            // Use built-in font
                            imagestring($image, 4, 15, $height - 28, $text, $white);

                            // Save image back
                            if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                                imagejpeg($image, $path, 90);
                            } elseif ($mime === 'image/png') {
                                imagepng($image, $path);
                            }
                            imagedestroy($image);
                        }
                    }
                }
            } catch (\Exception $e) {
                // If physical image watermarking fails, fallback safely to metadata watermarking
            }
        }
    }
}
