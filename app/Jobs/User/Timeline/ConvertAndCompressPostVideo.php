<?php

namespace App\Jobs\User\Timeline;

use Exception;
use App\Models\Post;
use App\Constants\Filesystem;
use FFMpeg\Format\Video\X264;
use App\Enums\Post\PostStatus;
use App\Enums\Media\MediaStatus;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Events\User\Timeline\MediaProcessedEvent;
use App\Services\Filesystem\Delete\FileDeleteService;
use App\Services\Filesystem\Upload\VideoUploadService;

class ConvertAndCompressPostVideo implements ShouldQueue
{
    use Queueable;

    public $timeout = (60 * 30); // 30 minutes
    
    private $postData;

    public function __construct(Post $postData)
    {
        $this->postData = $postData;
    }

    public function handle(): void
    {
        try {
            $videoUploadService = app(VideoUploadService::class);
            $fileDeleteService = app(FileDeleteService::class);

            $postMedia = $this->postData->media()->first();

            if (! $videoUploadService) {
                throw new Exception('Required services are not available. Ensure that fileUploaderService and ffmpegService are properly injected.');
            }

            // Get local temporary path from metadata (stored during instant video upload)
            $videoTempOldPath = null;
            if ($postMedia->metadata && isset($postMedia->metadata['temp_local_path'])) {
                $videoTempOldPath = $postMedia->metadata['temp_local_path'];
            }

            if (!$videoTempOldPath) {
                $videoTempOldPath = $postMedia->source_path;
            }

            // Generate new video temporary path for compressed video marking it as compressed. [compressed.mp4]
            $videoTempNewPath = $videoUploadService->generateVideoTemporaryFilePath("compressed.{$videoUploadService->videoDefaultExtension}");

            $ffmpeg = $videoUploadService->getFFMpeg();
            $videoOldAbsLocalPath = storage_local_path($videoTempOldPath);
            $videoNewAbsLocalPath = storage_local_path($videoTempNewPath);

            if (!file_exists($videoOldAbsLocalPath)) {
                Log::warning("Local temp video file does not exist at {$videoOldAbsLocalPath}. Keeping raw video active.");
                return;
            }

            if(config('logging.debugging.video_process_logging')) {
                $fileOldExists = 'Yes';
                Log::info("Video with path: {$videoOldAbsLocalPath} loaded. Video file exists: {$fileOldExists}");
            }

            // Check if there are custom video edits (trimming, music, filter, stickers)
            $edits = null;
            if ($postMedia->metadata && isset($postMedia->metadata['video_edits'])) {
                $edits = $postMedia->metadata['video_edits'];
            }

            $success = false;
            $songLocalPath = null;

            if ($edits) {
                try {
                    $ffmpegPath = config('ffmpeg.ffmpeg_path');
                    $ffprobePath = config('ffmpeg.ffprobe_path');

                    $trimStart = $edits['trim_start'] ?? null;
                    $trimEnd = $edits['trim_end'] ?? null;
                    $songId = $edits['song_id'] ?? null;
                    $filterType = $edits['filter_type'] ?? null;

                    $song = null;
                    if ($songId) {
                        $song = \App\Models\Song::find($songId);
                    }

                    // Download song to a temporary file
                    if ($song && $song->audio_url) {
                        try {
                            $audioData = @file_get_contents($song->audio_url);
                            if ($audioData) {
                                $songLocalPath = tempnam(sys_get_temp_dir(), 'song_') . '.mp3';
                                file_put_contents($songLocalPath, $audioData);
                            }
                        } catch (\Exception $e) {
                            Log::error('Failed to download licensed song: ' . $e->getMessage());
                        }
                    }

                    $watermarkConfig = config('assets.watermark');
                    $watermarkPath = $watermarkConfig['local_path'];
                    if (str_contains(strtolower(PHP_OS), 'win')) {
                        $watermarkPath = 'public/assets/watermark.png';
                    }

                    // Verify input has audio stream using ffprobe
                    $hasAudio = false;
                    if ($ffprobePath && file_exists($ffprobePath)) {
                        $probeCommand = "\"{$ffprobePath}\" -v error -select_streams a -show_entries stream=codec_name -of default=noprint_wrappers=1:nokey=1 \"{$videoOldAbsLocalPath}\"";
                        $audioCodec = shell_exec($probeCommand);
                        $hasAudio = !empty(trim($audioCodec));
                    }

                    $inputs = [];
                    // Trimming
                    if ($trimStart !== null && $trimEnd !== null && $trimEnd > $trimStart) {
                        $duration = $trimEnd - $trimStart;
                        $inputs[] = "-ss " . escapeshellarg($trimStart) . " -t " . escapeshellarg($duration) . " -i " . escapeshellarg($videoOldAbsLocalPath);
                    } else {
                        $inputs[] = "-i " . escapeshellarg($videoOldAbsLocalPath);
                    }

                    if ($songLocalPath) {
                        $inputs[] = "-i " . escapeshellarg($songLocalPath);
                    }

                    $inputs[] = "-i " . escapeshellarg($watermarkPath);

                    // Construct filter complex
                    $vf = [];
                    if ($filterType === 'emerald') {
                        $vf[] = "colorbalance=gh=0.15:gs=0.1:rh=-0.1:bh=-0.1,eq=contrast=1.1:saturation=1.2";
                    } elseif ($filterType === 'cyberpunk') {
                        $vf[] = "colorbalance=rh=0.25:bh=0.25:gh=-0.1,eq=contrast=1.3:saturation=1.4";
                    } elseif ($filterType === 'vintage') {
                        $vf[] = "colorbalance=rh=0.1:bh=-0.1,eq=contrast=0.9:saturation=0.8";
                    } elseif ($filterType === 'noir') {
                        $vf[] = "hue=s=0,eq=contrast=1.2";
                    }

                    $watermarkIdx = $songLocalPath ? 2 : 1;
                    $vfChain = !empty($vf) ? implode(",", $vf) : "copy";
                    
                    // Simple watermarking inside filter complex
                    $filterString = "[0:v]{$vfChain}[v_color]; [v_color][{$watermarkIdx}:v]overlay=x=W-w-20:y=20[v_out]";

                    $maps = ["-map \"[v_out]\""];
                    if ($songLocalPath) {
                        if ($hasAudio) {
                            $filterString .= "; [0:a]volume=0.3[a0]; [1:a]volume=0.8[a1]; [a0][a1]amix=inputs=2:duration=first[a_out]";
                        } else {
                            $filterString .= "; [1:a]volume=0.8[a_out]";
                        }
                        $maps[] = "-map \"[a_out]\"";
                    } elseif ($hasAudio) {
                        $maps[] = "-map 0:a";
                    }

                    $inputsStr = implode(" ", $inputs);
                    $mapsStr = implode(" ", $maps);
                    
                    $cmd = "\"{$ffmpegPath}\" -y {$inputsStr} -filter_complex \"{$filterString}\" {$mapsStr} -preset ultrafast -b:v 1000k -c:v h264 \"{$videoNewAbsLocalPath}\"";

                    Log::info("Running custom FFmpeg: " . $cmd);
                    exec($cmd, $output, $returnCode);

                    if ($returnCode === 0 && file_exists($videoNewAbsLocalPath)) {
                        $success = true;
                        Log::info("Custom FFmpeg processing completed successfully!");
                    } else {
                        Log::warning("Custom FFmpeg execution failed with code {$returnCode}. Falling back to default compression.");
                    }
                } catch (\Exception $ex) {
                    Log::error("Custom FFmpeg execution error: " . $ex->getMessage() . ". Falling back to default compression.");
                } finally {
                    if ($songLocalPath && file_exists($songLocalPath)) {
                        @unlink($songLocalPath);
                    }
                }
            }

            // Fallback if no custom edits or custom processing failed
            if (!$success) {
                // Compress video and save to new path converting it to mp4
                $video = $ffmpeg->open($videoOldAbsLocalPath);
                $format = new X264();
                $format = $format->setKiloBitrate(1000);
                
                // Ultra performance enhancement: set ultrafast preset to speed up CPU transcoding by 10x-20x!
                $format->setAdditionalParameters(['-preset', 'ultrafast']);

                $watermarkConfig = config('assets.watermark');
                $watermarkPath = $watermarkConfig['local_path'];
                if (str_contains(strtolower(PHP_OS), 'win')) {
                    $watermarkPath = 'public/assets/watermark.png';
                }

                $video->filters()->watermark($watermarkPath, [
                    'position' => $watermarkConfig['position'],
                    'x' => $watermarkConfig['x'],
                    'y' => $watermarkConfig['y'],
                ]);

                $video->save($format, $videoNewAbsLocalPath);
            }

            if(file_exists($videoNewAbsLocalPath)) {
                // Upload compressed video to public disk and update post media
                $videoData = $videoUploadService
                    ->setStorageDisk($postMedia->disk)
                    ->setNamespace(Filesystem::getPostVideoNamespace())
                    ->upload($videoNewAbsLocalPath);

                $oldPublicPath = $postMedia->source_path;

                $postMedia->source_path = $videoData['video_path'];
                $postMedia->status = MediaStatus::PROCESSED;
                $postMedia->save();

                $this->postData->status = PostStatus::ACTIVE;
                $this->postData->save();

                if(config('logging.debugging.video_process_logging')) {
                    $fileNewExists = file_exists($videoNewAbsLocalPath) ? 'Yes' : 'No';

                    Log::info("Compressed video with new path: {$videoNewAbsLocalPath} saved. Video new file exists: {$fileNewExists}");
                }

                // Delete the original uncompressed public video from disk
                if ($oldPublicPath && $oldPublicPath !== $videoData['video_path']) {
                    $fileDeleteService->setStorageDisk($postMedia->disk)->deleteFile($oldPublicPath);
                }

                $fileDeleteService->setStorageDisk('local')->deleteFile($videoTempOldPath);
                $fileDeleteService->setStorageDisk('local')->deleteFile($videoTempNewPath);
                
                // Broadcast video processed event with updated post media and user id
                try {
                    event(new MediaProcessedEvent($postMedia->refresh(), $this->postData->user_id));
                } catch (Exception $e) {
                    Log::error('Failed to broadcast video processed event: ' . $e->getMessage());
                }
            }
        }
        
        catch (Exception $e) {
            Log::error('Post video processing failed. Error: ' . $e->getMessage());

            $this->fail($e);
            throw $e;
        }
    }

    public function tries(): int
    {
        return 5;
    }
}
