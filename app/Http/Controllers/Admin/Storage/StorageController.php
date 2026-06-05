<?php

namespace App\Http\Controllers\Admin\Storage;

use App\Models\DataStat;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Filesystem\RoundRobin\RoundRobinService;

class StorageController extends Controller
{
    private $roundRobinService;

    public function __construct(RoundRobinService $roundRobinService)
    {
        $this->roundRobinService = $roundRobinService;
    }

    public function index()
    {
        $roundRobinDisks = $this->roundRobinService->getRoundRobinDisks();

        return view('admin::config.storage.index.index', [
            'roundRobinDisks' => collect($roundRobinDisks)->map(function ($diskData, $key) {
                $diskData['id'] = $key;

                return $diskData;
            })->toArray(),
        ]);
    }

    public function show(string $diskId)
    {
        $dataStats = DataStat::where('disk', $diskId)->get();

        $diskStats = [
            'image' => [
                'content_size' => 0,
                'content_items' => 0,
            ],
            'video' => [
                'content_size' => 0,
                'content_items' => 0,
            ],
            'audio' => [
                'content_size' => 0,
                'content_items' => 0,
            ],
            'document' => [
                'content_size' => 0,
                'content_items' => 0,
            ],
        ];

        foreach($dataStats as $dataStat) {
            $diskStats[$dataStat->media_type->value]['content_size'] += $dataStat->content_size;
            $diskStats[$dataStat->media_type->value]['content_items'] += $dataStat->content_items;
        }

        return view('admin::config.storage.show.index', [
            'diskStats' => $diskStats,
            'diskId' => $diskId,
        ]);
    }

    public function ffmpeg()
    {
        $ffmpegPath = config('ffmpeg.ffmpeg_path');
        $ffprobePath = config('ffmpeg.ffprobe_path');
        $bundledFFmpeg = config('ffmpeg.bundled_ffmpeg_path');
        $bundledFFprobe = config('ffmpeg.bundled_ffprobe_path');
        $isUsingBundled = ($ffmpegPath === $bundledFFmpeg);

        $ffmpegExists = file_exists($ffmpegPath);
        $ffprobeExists = file_exists($ffprobePath);
        $bundledExists = config('ffmpeg.has_bundled');

        $ffmpegVersion = 'Not Detected';
        $ffprobeVersion = 'Not Detected';
        $execAvailable = function_exists('exec');

        if ($execAvailable && $ffmpegExists) {
            try {
                @exec(escapeshellarg($ffmpegPath) . ' -version', $output, $returnCode);
                if (isset($output[0])) {
                    $ffmpegVersion = $output[0];
                }
            } catch (\Throwable $e) {
                $ffmpegVersion = 'Execution Error: ' . $e->getMessage();
            }
        }

        if ($execAvailable && $ffprobeExists) {
            try {
                @exec(escapeshellarg($ffprobePath) . ' -version', $output2, $returnCode2);
                if (isset($output2[0])) {
                    $ffprobeVersion = $output2[0];
                }
            } catch (\Throwable $e) {
                $ffprobeVersion = 'Execution Error: ' . $e->getMessage();
            }
        }

        return view('admin::config.storage.ffmpeg.index', [
            'ffmpegPath' => $ffmpegPath,
            'ffprobePath' => $ffprobePath,
            'bundledFFmpeg' => $bundledFFmpeg,
            'bundledFFprobe' => $bundledFFprobe,
            'isUsingBundled' => $isUsingBundled,
            'ffmpegExists' => $ffmpegExists,
            'ffprobeExists' => $ffprobeExists,
            'bundledExists' => $bundledExists,
            'ffmpegVersion' => $ffmpegVersion,
            'ffprobeVersion' => $ffprobeVersion,
            'execAvailable' => $execAvailable,
        ]);
    }

    public function testEncoding(Request $request)
    {
        $request->validate([
            'test_video' => ['required', 'file', 'mimes:mp4,mov,avi,webm', 'max:20480'] // Max 20MB
        ]);

        $file = $request->file('test_video');
        $tempPath = $file->getRealPath();

        try {
            $ffmpegService = app(\App\Services\Filesystem\FFMpeg\FFMpegService::class);
            $ffmpeg = $ffmpegService->getFFMpeg();
            $ffprobe = $ffmpegService->getFFProbe();

            // Try probe
            $duration = $ffprobe->format($tempPath)->get('duration');
            $durationText = is_numeric($duration) ? round($duration, 2) . ' seconds' : 'Unknown';

            // Try small compress/convert to verify write and output
            $outDir = storage_path('ffmpeg-tmp');
            if (!file_exists($outDir)) {
                @mkdir($outDir, 0755, true);
            }
            $outPath = $outDir . '/' . uniqid('test_') . '.mp4';

            $video = $ffmpeg->open($tempPath);
            $format = new \FFMpeg\Format\Video\X264();
            $format = $format->setKiloBitrate(500);

            // Save test video
            $video->save($format, $outPath);

            if (file_exists($outPath)) {
                @unlink($outPath); // clean up test
                return redirect()->back()->with('flashMessage', (new \App\Support\Views\Flash(content: "FFmpeg Test Succeeded! Binary is executable and successfully converted a {$durationText} video."))->get());
            } else {
                throw new \Exception("Video conversion complete but output file was not found.");
            }

        } catch (\Throwable $e) {
            return redirect()->back()->withErrors([
                'test_video' => 'FFmpeg Test Failed: ' . $e->getMessage()
            ]);
        }
    }
}
