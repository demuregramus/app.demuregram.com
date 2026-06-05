<?php

namespace App\Services\Filesystem\FFMpeg;

use FFMpeg\FFMpeg;
use FFMpeg\FFProbe;

class FFMpegService
{
    protected $ffmpeg;
    protected $ffprobe;

    public function __construct()
    {
        $this->initializeFFmpeg();
    }

    /**
     * Initialize FFmpeg and FFprobe instances with configuration.
     *
     * @return void
     * @throws RuntimeException
     */
    private function initializeFFmpeg()
    {
        ini_set('memory_limit', '512M');

        $ffmpegPath = config('ffmpeg.ffmpeg_path');
        $ffprobePath = config('ffmpeg.ffprobe_path');
        $tempDir = config('ffmpeg.temporary_directory');

        // Automatically create the temporary directory if missing
        if (!file_exists($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        // Automatically set executable permissions on non-Windows environments if utilizing bundled binaries
        if (!str_contains(strtolower(PHP_OS), 'win')) {
            if (str_starts_with($ffmpegPath, base_path())) {
                if (file_exists($ffmpegPath) && !is_executable($ffmpegPath)) {
                    @chmod($ffmpegPath, 0755);
                }
            }
            if (str_starts_with($ffprobePath, base_path())) {
                if (file_exists($ffprobePath) && !is_executable($ffprobePath)) {
                    @chmod($ffprobePath, 0755);
                }
            }
        }
        
        $this->ffmpeg = FFMpeg::create([
            'ffmpeg.binaries' => $ffmpegPath,
            'ffprobe.binaries' => $ffprobePath,
            'timeout' => config('ffmpeg.timeout'),
            'ffmpeg.threads' => config('ffmpeg.threads'),
            'temporary_directory' => $tempDir
        ]);

        $this->ffprobe = FFProbe::create([
            'ffprobe.binaries' => $ffprobePath
        ]);

        $this->ffmpeg->setFFProbe($this->ffprobe);
    }

    /**
     * Get the FFmpeg instance.
     *
     * @return FFMpeg
     */
    public function getFFMpeg()
    {
        return $this->ffmpeg;
    }

    /**
     * Get the FFprobe instance.
     *
     * @return FFProbe
     */
    public function getFFProbe()
    {
        return $this->ffprobe;
    }
}
