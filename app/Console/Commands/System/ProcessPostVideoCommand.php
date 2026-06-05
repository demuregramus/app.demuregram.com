<?php

namespace App\Console\Commands\System;

use Illuminate\Console\Command;
use App\Models\Post;
use App\Jobs\User\Timeline\ConvertAndCompressPostVideo;

class ProcessPostVideoCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'post:process-video {post_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process and compress a post video asynchronously';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $postId = $this->argument('post_id');
        $post = Post::find($postId);

        if (!$post) {
            $this->error("Post not found with ID: {$postId}");
            return 1;
        }

        $this->info("Processing video for post ID: {$postId}");
        
        try {
            $job = new ConvertAndCompressPostVideo($post);
            $job->handle();
            $this->info("Video processed successfully!");
        } catch (\Exception $e) {
            $this->error("Video processing failed: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
