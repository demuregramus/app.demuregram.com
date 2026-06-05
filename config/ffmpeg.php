<?php

// Determine standard bundled paths:
$bundledFFmpeg = base_path('storage/ffmpeg/ffmpeg');
$bundledFFprobe = base_path('storage/ffmpeg/ffprobe');

if (str_contains(strtolower(PHP_OS), 'win')) {
    $bundledFFmpeg .= '.exe';
    $bundledFFprobe .= '.exe';
}

// Check if bundled exists
$hasBundledFFmpeg = file_exists($bundledFFmpeg);
$hasBundledFFprobe = file_exists($bundledFFprobe);

// Choose default path: bundled first, then fallback to .env or system paths
$defaultFFmpeg = $hasBundledFFmpeg ? $bundledFFmpeg : env('FFMPEG_PATH', '/usr/bin/ffmpeg');
$defaultFFprobe = $hasBundledFFprobe ? $bundledFFprobe : env('FFPROBE_PATH', '/usr/bin/ffprobe');

return [
    'ffmpeg_path' => $defaultFFmpeg,
    'ffprobe_path' => $defaultFFprobe,
    'timeout' => env('FFMPEG_TIMEOUT', 3600),
    'threads' => env('FFMPEG_THREADS', 12),
    'temporary_directory' => env('FFMPEG_TEMP_DIR', storage_path('ffmpeg-tmp')), // use storage path instead of /var on shared hosting
    
    // Extra metadata for Admin panel
    'bundled_ffmpeg_path' => $bundledFFmpeg,
    'bundled_ffprobe_path' => $bundledFFprobe,
    'has_bundled' => $hasBundledFFmpeg && $hasBundledFFprobe,
];