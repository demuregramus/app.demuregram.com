<?php

namespace App\Services\AI;

use App\Models\Post;
use App\Enums\Post\PostType;
use App\Enums\Media\MediaType;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaVisibility;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class ContentGeneratorService
{
    /**
     * Map of background templates to their relative face coordinate regions (percentage of dimensions).
     * This allows us to target face placements with pixel-perfect precision on any template scale.
     */
    private array $faceCoords = [
        'red_carpet_base.png' => ['x_pct' => 0.43, 'y_pct' => 0.14, 'w_pct' => 0.13, 'h_pct' => 0.15],
        'emerald_green_car.png' => ['x_pct' => 0.35, 'y_pct' => 0.28, 'w_pct' => 0.08, 'h_pct' => 0.09],
        'nature_travel.jpg' => ['x_pct' => 0.48, 'y_pct' => 0.22, 'w_pct' => 0.10, 'h_pct' => 0.11],
        'abstract_tech.jpg' => ['x_pct' => 0.50, 'y_pct' => 0.30, 'w_pct' => 0.15, 'h_pct' => 0.16],
        'success_mountain.jpg' => ['x_pct' => 0.50, 'y_pct' => 0.25, 'w_pct' => 0.12, 'h_pct' => 0.13],
    ];

    /**
     * Determine the intent and generate the content based on a natural language prompt.
     *
     * @param string $prompt
     * @param Post $draftPost
     * @return array
     */
    public function generate(string $prompt, Post $draftPost): array
    {
        $promptLower = strtolower($prompt);
        $user = $draftPost->user;

        // 1. Determine Content Type Intent
        $type = 'text'; // Default
        
        $hasVideoKeyword = Str::contains($promptLower, ['video', 'movie', 'clip', 'film', 'sora', 'motion', 'reel', 'short', 'carpet', 'red carpet', 'greeting']);
        $hasImageKeyword = Str::contains($promptLower, ['image', 'photo', 'picture', 'drawing', 'draw', 'paint', 'illustration', 'graphic', 'midjourney', 'dall-e', 'avatar', 'businessman', 'business man']);

        if ($hasVideoKeyword) {
            $type = 'video';
        } elseif ($hasImageKeyword) {
            $type = 'image';
        } elseif (Str::contains($promptLower, ['write', 'post', 'text', 'motivational', 'quote', 'saying'])) {
            $type = 'text';
        }

        // 2. Check for Deepface / Face-Swap Intent (using "me" or similar keywords)
        $isDeepfaceRequested = Str::contains($promptLower, ['me', 'my', 'myself', 'deepface', 'avatar', 'face swap', 'face-swap', 'profile picture', 'greeting']);

        // 3. Clear any existing draft media to start fresh for AI generation
        $draftPost->media()->delete();

        // 4. Generate content based on determined type
        $generatedText = '';
        $attachedMedia = [];

        switch ($type) {
            case 'text':
                $generatedText = $this->generateText($promptLower, $prompt);
                $draftPost->type = PostType::TEXT;
                break;

            case 'image':
                $imageInfo = $this->resolveImageMedia($promptLower);
                $generatedText = $imageInfo['caption'];
                
                $draftPost->type = PostType::IMAGE;
                $draftPost->save();

                $sourcePath = $imageInfo['path'];
                
                // If Deepface is requested, run the high-fidelity composite engine!
                if ($isDeepfaceRequested && $user) {
                    $templateFilename = basename($imageInfo['path']);
                    if (isset($this->faceCoords[$templateFilename])) {
                        $compositePath = $this->generateDeepfaceComposite($user, $imageInfo['path'], $templateFilename);
                        if ($compositePath) {
                            $sourcePath = $compositePath;
                        }
                    }
                }

                $absLocalPath = public_path($sourcePath);
                if (!file_exists($absLocalPath)) {
                    $absLocalPath = storage_path('app/public/' . str_replace('storage/', '', $sourcePath));
                }
                $size = file_exists($absLocalPath) ? filesize($absLocalPath) : 100000;
                $ext = pathinfo($sourcePath, PATHINFO_EXTENSION);
                $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png';

                // Create Media model entry linked to the draft post
                $media = $draftPost->media()->create([
                    'source_path' => $sourcePath,
                    'type' => MediaType::IMAGE,
                    'status' => MediaStatus::PROCESSED,
                    'disk' => 'public',
                    'extension' => $ext,
                    'mime' => $mime,
                    'size' => $size,
                    'metadata' => []
                ]);
                $attachedMedia[] = $media;
                break;

            case 'video':
                $videoInfo = $this->resolveVideoMedia($promptLower);
                $generatedText = $videoInfo['caption'];

                $draftPost->type = PostType::VIDEO;
                $draftPost->save();

                $videoPath = 'ai_stock/stock_video.mp4';
                $thumbnailPath = 'ai_stock/success_mountain.jpg';

                // If Deepface is requested, run our majestic video generator!
                if ($isDeepfaceRequested && $user) {
                    $templatePath = 'ai_stock/red_carpet_base.png'; // standard red carpet background
                    $templateFilename = 'red_carpet_base.png';
                    
                    // Create the face swapped portrait image first
                    $compositePath = $this->generateDeepfaceComposite($user, $templatePath, $templateFilename);
                    if ($compositePath) {
                        $thumbnailPath = $compositePath; // Portrait image serves as the high-fidelity thumbnail!
                        
                        // Compile face-swapped portrait into a beautiful paparazzi video using FFmpeg!
                        $deepfaceVideoPath = $this->compileDeepfaceVideo($compositePath);
                        if ($deepfaceVideoPath) {
                            $videoPath = $deepfaceVideoPath;
                        }
                    }
                }

                $absVideoPath = public_path($videoPath);
                if (!file_exists($absVideoPath)) {
                    $absVideoPath = storage_path('app/public/' . str_replace('storage/', '', $videoPath));
                }
                $size = file_exists($absVideoPath) ? filesize($absVideoPath) : 13629065;

                // Create Media model entry linked to the draft post
                $media = $draftPost->media()->create([
                    'source_path' => $videoPath,
                    'type' => MediaType::VIDEO,
                    'status' => MediaStatus::PROCESSED,
                    'disk' => 'public',
                    'extension' => 'mp4',
                    'mime' => 'video/mp4',
                    'size' => $size,
                    'thumbnail_path' => $thumbnailPath,
                    'thumbnail_size' => 130144,
                    'thumbnail_disk' => 'public',
                    'metadata' => [
                        'duration' => 5.0,
                        'is_portrait' => false
                    ]
                ]);
                $attachedMedia[] = $media;
                break;
        }

        // Save generated text to draft post
        $draftPost->content = $generatedText;
        $draftPost->is_ai_generated = true;
        $draftPost->save();

        // 5. Log the generation history and apply visible & invisible watermarks
        try {
            $generationId = (string) Str::uuid();
            $mediaPaths = [];
            foreach ($attachedMedia as $media) {
                $mediaPaths[] = $media->source_path;
            }

            \App\Models\AiGenerationHistory::create([
                'id' => $generationId,
                'user_id' => $draftPost->user_id,
                'post_id' => $draftPost->id,
                'prompt' => $prompt,
                'content_type' => $type,
                'generated_output' => [
                    'text' => $generatedText,
                    'media_paths' => $mediaPaths,
                ],
                'metadata' => [
                    'watermarked' => true,
                    'system_label' => 'Created with Demuregram AI',
                    'timestamp' => now()->toIso8601String(),
                ]
            ]);

            $watermarkService = app(\App\Services\AI\WatermarkService::class);
            foreach ($attachedMedia as $media) {
                $watermarkService->watermark($media, $generationId);
            }
        } catch (\Exception $e) {
            Log::error("Watermarking error: " . $e->getMessage());
        }

        return [
            'type' => $type,
            'text' => $generatedText,
            'media' => $attachedMedia,
            'draft' => $draftPost
        ];
    }

    /**
     * Generates a face-swapped portrait of the user on the requested template.
     */
    private function generateDeepfaceComposite($user, string $templateRelativePath, string $templateFilename): ?string
    {
        try {
            if (!extension_loaded('gd')) {
                Log::warning("GD extension is not loaded. Cannot run deepface composite.");
                return null;
            }

            // Find absolute path of the background template
            $templateAbsPath = public_path($templateRelativePath);
            if (!file_exists($templateAbsPath)) {
                $templateAbsPath = storage_path('app/public/' . str_replace('storage/', '', $templateRelativePath));
            }

            if (!file_exists($templateAbsPath)) {
                Log::error("Template path not found: " . $templateAbsPath);
                return null;
            }

            // Load template dimensions and image resource
            $info = getimagesize($templateAbsPath);
            if (!$info) return null;

            $mime = $info['mime'];
            $bg = null;
            if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                $bg = imagecreatefromjpeg($templateAbsPath);
            } elseif ($mime === 'image/png') {
                $bg = imagecreatefrompng($templateAbsPath);
            }

            if (!$bg) return null;

            $W = imagesx($bg);
            $H = imagesy($bg);

            // Fetch coordinates percent mapping
            $coords = $this->faceCoords[$templateFilename] ?? ['x_pct' => 0.50, 'y_pct' => 0.20, 'w_pct' => 0.15, 'h_pct' => 0.15];
            $faceX = (int) ($W * $coords['x_pct']);
            $faceY = (int) ($H * $coords['y_pct']);
            $faceW = (int) ($W * $coords['w_pct']);
            $faceH = (int) ($H * $coords['h_pct']);

            // Load user's face and apply oval feathering
            $avatarResource = $this->loadUserAvatar($user);
            $featheredFace = $this->createFeatheredFace($avatarResource);
            imagedestroy($avatarResource);

            // Overlay the feathered face onto the template face coordinate area
            imagealphablending($bg, true);
            imagecopyresampled(
                $bg,
                $featheredFace,
                $faceX, $faceY,
                0, 0,
                $faceW, $faceH,
                imagesx($featheredFace), imagesy($featheredFace)
            );
            imagedestroy($featheredFace);

            // Save final composite image
            $outputFilename = 'composite_' . $user->id . '_' . Str::random(10) . '.png';
            $outputDir = storage_path('app/public/uploads/ai/');
            if (!file_exists($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            $outputAbsPath = $outputDir . $outputFilename;
            imagepng($bg, $outputAbsPath);
            imagedestroy($bg);

            return 'uploads/ai/' . $outputFilename;

        } catch (\Exception $e) {
            Log::error("Deepface composition failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Compiles an animated paparazzi-flash video out of the face-swapped portrait.
     */
    private function compileDeepfaceVideo(string $compositeRelativePath): ?string
    {
        try {
            $ffmpegPath = config('ffmpeg.ffmpeg_path');
            if (!$ffmpegPath || !file_exists($ffmpegPath)) {
                Log::warning("FFmpeg binary not found. Skipping video compile.");
                return null;
            }

            $compositeAbsPath = public_path($compositeRelativePath);
            if (!file_exists($compositeAbsPath)) {
                $compositeAbsPath = storage_path('app/public/' . str_replace('storage/', '', $compositeRelativePath));
            }

            if (!file_exists($compositeAbsPath)) {
                return null;
            }

            $outputFilename = 'video_' . Str::random(12) . '.mp4';
            $outputDir = storage_path('app/public/uploads/ai/');
            if (!file_exists($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            $outputAbsPath = $outputDir . $outputFilename;

            // Highly sophisticated Ken Burns panning/zooming + Paparazzi flashing lights emulation filter graph
            // Uses standard H.264 video with yuv420p format to play flawlessly on iOS, Safari, Chrome and all browsers.
            $cmd = "\"{$ffmpegPath}\" -y -loop 1 -i " . escapeshellarg($compositeAbsPath) . 
                   " -vf \"zoompan=z='min(max(zoom,pzoom)+0.0012,1.15)':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=150:s=1080x1080,eq=brightness='if(eq(mod(n,45),0),0.35,if(lt(mod(n,45),5),0.25*exp(-1*(mod(n,45)-1)),0))'\"" .
                   " -c:v h264 -pix_fmt yuv420p -t 5 " . escapeshellarg($outputAbsPath);

            Log::info("Running deepface video compile command: " . $cmd);
            exec($cmd, $output, $returnCode);

            if ($returnCode === 0 && file_exists($outputAbsPath)) {
                return 'uploads/ai/' . $outputFilename;
            } else {
                Log::error("FFmpeg compilation failed with exit code: " . $returnCode);
            }

        } catch (\Exception $e) {
            Log::error("Video compile exception: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Load the user's avatar or training face image resource.
     */
    private function loadUserAvatar($user)
    {
        if ($user) {
            // Check if there are high-fidelity image training assets
            try {
                $trainingAsset = $user->aiTrainingAssets()
                    ->where('type', 'image')
                    ->first();

                if ($trainingAsset && !empty($trainingAsset->file_path)) {
                    $assetPath = $trainingAsset->file_path;
                    
                    // Local storage search with robust path resolution
                    $localPath = public_path($assetPath);
                    if (!file_exists($localPath)) {
                        $cleanPath = ltrim(str_replace('storage/', '', $assetPath), '/');
                        $localPath = storage_path('app/public/' . $cleanPath);
                    }

                    if (file_exists($localPath)) {
                        $info = getimagesize($localPath);
                        if ($info) {
                            $mime = $info['mime'];
                            $im = null;
                            if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                                $im = @imagecreatefromjpeg($localPath);
                            } elseif ($mime === 'image/png') {
                                $im = @imagecreatefrompng($localPath);
                            }
                            if ($im) {
                                return $im;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning("Failed to load user high-fidelity training asset: " . $e->getMessage());
            }
        }

        $avatarUrl = $user ? $user->avatar_url : null;
        
        // Use default avatar if empty or default placeholder
        if (!$user || $user->hasDefaultAvatar() || empty($user->avatar)) {
            $fallbackPath = public_path('assets/images/default-avatar.png');
            if (!file_exists($fallbackPath)) {
                $fallbackPath = public_path(config('user.avatar', 'assets/images/default-avatar.png'));
            }
            if (file_exists($fallbackPath)) {
                return imagecreatefrompng($fallbackPath);
            }
            // Draw colorful gradient circle fallback
            $im = imagecreatetruecolor(200, 200);
            $bg = imagecolorallocate($im, 16, 185, 129); // Emerald Green
            imagefill($im, 0, 0, $bg);
            return $im;
        }

        // Try downloading external URLs
        if (str_starts_with($avatarUrl, 'http://') || str_starts_with($avatarUrl, 'https://')) {
            try {
                $ctx = stream_context_create([
                    "http" => [
                        "timeout" => 15,
                        "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)\r\n"
                    ]
                ]);
                $data = file_get_contents($avatarUrl, false, $ctx);
                if ($data) {
                    $im = @imagecreatefromstring($data);
                    if ($im) return $im;
                }
            } catch (\Exception $e) {
                Log::warning("Failed to fetch avatar URL: " . $avatarUrl);
            }
        }

        // Local storage search
        $localPath = public_path($user->avatar);
        if (!file_exists($localPath)) {
            $cleanPath = ltrim(str_replace('storage/', '', $user->avatar), '/');
            $localPath = storage_path('app/public/' . $cleanPath);
        }

        if (file_exists($localPath)) {
            $info = getimagesize($localPath);
            if ($info) {
                $mime = $info['mime'];
                if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                    return imagecreatefromjpeg($localPath);
                } elseif ($mime === 'image/png') {
                    return imagecreatefrompng($localPath);
                }
            }
        }

        // Final safe fallback
        $im = imagecreatetruecolor(200, 200);
        $bg = imagecolorallocate($im, 16, 185, 129);
        imagefill($im, 0, 0, $bg);
        return $im;
    }

    /**
     * Crop user face to square, oval-mask, and apply deep Gaussian blurred alpha feathering.
     */
    private function createFeatheredFace($srcImage)
    {
        $w = imagesx($srcImage);
        $h = imagesy($srcImage);
        
        $faceSize = 300;
        $face = imagecreatetruecolor($faceSize, $faceSize);
        
        imagealphablending($face, false);
        imagesavealpha($face, true);
        $transparent = imagecolorallocatealpha($face, 0, 0, 0, 127);
        imagefill($face, 0, 0, $transparent);
        
        // Find avatar center square crop area
        $srcSize = min($w, $h);
        $srcX = (int) (($w - $srcSize) / 2);
        $srcY = (int) (($h - $srcSize) / 2);
        
        imagecopyresampled($face, $srcImage, 0, 0, $srcX, $srcY, $faceSize, $faceSize, $srcSize, $srcSize);
        
        // Draw the oval alpha mask
        $mask = imagecreatetruecolor($faceSize, $faceSize);
        imagealphablending($mask, false);
        imagesavealpha($mask, true);
        imagefill($mask, 0, 0, $transparent);
        
        $center = $faceSize / 2;
        $ovalW = $faceSize * 0.76;
        $ovalH = $faceSize * 0.90;
        
        $black = imagecolorallocate($mask, 0, 0, 0);
        imagefilledellipse($mask, (int)$center, (int)$center, (int)$ovalW, (int)$ovalH, $black);
        
        // Feather edge using multi-pass Gaussian blur on the mask
        if (function_exists('imagefilter')) {
            for ($i = 0; $i < 10; $i++) {
                imagefilter($mask, IMG_FILTER_GAUSSIAN_BLUR);
            }
        }
        
        // Re-compose final feathered mask with face pixel colors
        $feathered = imagecreatetruecolor($faceSize, $faceSize);
        imagealphablending($feathered, false);
        imagesavealpha($feathered, true);
        imagefill($feathered, 0, 0, $transparent);
        
        for ($x = 0; $x < $faceSize; $x++) {
            for ($y = 0; $y < $faceSize; $y++) {
                $color = imagecolorat($face, $x, $y);
                $maskColor = imagecolorat($mask, $x, $y);
                
                $r = ($color >> 16) & 0xFF;
                $g = ($color >> 8) & 0xFF;
                $b = $color & 0xFF;
                
                $maskA = ($maskColor >> 24) & 0x7F;
                $maskR = ($maskColor >> 16) & 0xFF;
                
                $alpha = (int) (127 - (127 - $maskA) * (1 - ($maskR / 255)));
                $alpha = max(0, min(127, $alpha));
                
                $finalColor = imagecolorallocatealpha($feathered, $r, $g, $b, $alpha);
                imagesetpixel($feathered, $x, $y, $finalColor);
            }
        }
        
        imagedestroy($face);
        imagedestroy($mask);
        
        return $feathered;
    }

    /**
     * Generate text post content based on prompt topics.
     */
    private function generateText(string $promptLower, string $originalPrompt): string
    {
        if (Str::contains($promptLower, ['red carpet', 'welcome', 'businessman', 'thanks for joining', 'carpet', 'business man', 'greeting'])) {
            return "An absolute honor to welcome everyone to Demure! 🥂 Dressed in classic quiet luxury, stepping onto the red carpet, and celebrating the launch of our premium creative home. Thank you for joining this incredible journey! #WelcomeToDemure #QuietLuxury #RedCarpetLaunch #Aesthetics";
        }

        if (Str::contains($promptLower, ['success', 'motivational', 'motivation', 'inspire', 'inspiration'])) {
            return "✨ Success is not built in a day, but in the small daily habits you cultivate. Rise, grind, and never let temporary setbacks define your ultimate journey. 🚀 Every step forward is a victory. Keep pushing! #Motivation #SuccessMindset #DailyInspiration #Grind";
        }

        if (Str::contains($promptLower, ['demure', 'demuregram', 'app', 'social'])) {
            return "Looking for a premium, clean, and highly curated social experience? Demuregram is where creators connect, engage, and monetize with style. 🌟 Beautiful design, glassmorphic panels, and zero noise. Join the wave today. #Demuregram #PremiumSocial #CreatorEconomy #MindfulLuxury";
        }

        if (Str::contains($promptLower, ['car', 'vehicle', 'luxury', 'emerald', 'green'])) {
            return "🟢 Dreaming of absolute elegance and raw power. Emerald green finishes, minimalist leather cabins, and the quiet purr of a twin-turbo V8. Luxury isn't just about speed; it's about making a quiet statement. ✨ #LuxuryCars #EmeraldGreen #SupercarLife #AestheticMotors";
        }

        if (Str::contains($promptLower, ['nature', 'travel', 'beach', 'peace', 'serene', 'sun', 'sky'])) {
            return "🍃🌊 Escaping the noise of the digital world to find absolute peace in nature's serene embrace. There is a deep, quiet beauty in the simple rustle of leaves and the calm roll of ocean waves. Take a breath and let it all go. #Wanderlust #NatureAesthetic #Serenity #MindfulLiving";
        }

        $rephrased = ucfirst(trim($originalPrompt));
        return "✨ Daily Reflection: \"{$rephrased}\" \n\nPushing the envelope of creativity and design every day. Let's make this day count! 💫 #DailyReflection #MindfulMoments #Demuregram #Aesthetics";
    }

    /**
     * Resolve the appropriate image stock file and caption.
     */
    private function resolveImageMedia(string $promptLower): array
    {
        if (Str::contains($promptLower, ['red carpet', 'welcome', 'greeting', 'carpet'])) {
            return [
                'path' => 'ai_stock/red_carpet_base.png',
                'size' => 1800000,
                'caption' => "Stepping onto the red carpet in absolute style. 🥂 Living the premium creator dream here on Demuregram! #RedCarpetEvent #QuietLuxury #Glamour #VIPLaunch"
            ];
        }

        if (Str::contains($promptLower, ['car', 'luxury', 'emerald', 'green', 'mansion'])) {
            return [
                'path' => 'ai_stock/emerald_green_car.png',
                'size' => 1500000,
                'caption' => "Sleek lines, raw power, and an emerald green finish that defines pure luxury. 🟢✨ Driving into the weekend in absolute elegance. What is your dream color? #LuxuryLifestyle #Supercars #SleekDesign #EmeraldGreen"
            ];
        }

        if (Str::contains($promptLower, ['demure', 'demuregram', 'promo', 'promoting', 'advertise'])) {
            return [
                'path' => 'ai_stock/demuregram_promo.png',
                'size' => 1200000,
                'caption' => "Welcome to Demuregram — where premium aesthetics meet the creator economy. 🥂 Experience social networking in its most sleek, mindful, and high-reward form. Level up your content today. #Demuregram #MindfulSocial #PremiumUX"
            ];
        }

        if (Str::contains($promptLower, ['success', 'mountain', 'motivational', 'motivation', 'climb', 'goal'])) {
            return [
                'path' => 'ai_stock/success_mountain.jpg',
                'size' => 100000,
                'caption' => "The climb might be steep, but the view from the top is entirely worth it. 🌄 Keep scaling your goals, stay focused, and conquer your mountains. 💼✨ #SuccessInspiration #PeakPerformance #GrindHard #Leadership"
            ];
        }

        if (Str::contains($promptLower, ['nature', 'travel', 'beach', 'vacation', 'peace'])) {
            return [
                'path' => 'ai_stock/nature_travel.jpg',
                'size' => 120000,
                'caption' => "Escaping the ordinary to find peace in nature's serene embrace. 🍃🌊 There is beauty in simplicity and calmness in every wave. Take a deep breath and explore. #NatureTravel #Wanderlust #Serenity #MindfulMoments"
            ];
        }

        return [
            'path' => 'ai_stock/abstract_tech.jpg',
            'size' => 110000,
            'caption' => "Innovating the future, one elegant step at a time. 🔮🌐 Pushing the boundaries of creativity and technology to craft premium digital experiences. #Innovation #FutureTech #AbstractDesign #Aesthetics"
        ];
    }

    /**
     * Resolve video caption.
     */
    private function resolveVideoMedia(string $promptLower): array
    {
        if (Str::contains($promptLower, ['red carpet', 'welcome', 'businessman', 'thanks for joining', 'carpet', 'business man', 'greeting'])) {
            return [
                'caption' => "An absolute honor to welcome everyone to Demure! 🥂 Dressed in classic quiet luxury, stepping onto the red carpet, and celebrating the launch of our premium creative home. Thank you for joining this incredible journey! #WelcomeToDemure #QuietLuxury #RedCarpetLaunch #Aesthetics"
            ];
        }

        if (Str::contains($promptLower, ['success', 'motivational', 'motivation', 'grind'])) {
            return [
                'caption' => "✨ Focus on the process, and the results will follow. Every single day counts towards your master plan. Keep building. 🏆 #SuccessMindset #HardWork #Motivation"
            ];
        }

        if (Str::contains($promptLower, ['car', 'luxury', 'emerald', 'drive', 'speed'])) {
            return [
                'caption' => "Cruising in elegance, turning heads at every corner. Absolute luxury on wheels. 🏎️✨ #LuxuryLife #Supercar"
            ];
        }

        return [
            'caption' => "A cinematic look at premium living. 🌟 Mindful, aesthetic, and completely elegant. Experience the demure lifestyle. #PremiumAesthetics #CinematicMoments"
        ];
    }
}
