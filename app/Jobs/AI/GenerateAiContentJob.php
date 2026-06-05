<?php

namespace App\Jobs\AI;

use App\Models\User;
use App\Models\Post;
use App\Models\AiGenerationJob;
use App\Enums\Post\PostType;
use App\Services\AI\ContentGeneratorService;
use App\Services\AI\AiCreditManagerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateAiContentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300; // 5 minutes timeout

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected int $userId,
        protected string $jobId,
        protected string $prompt
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        ContentGeneratorService $generatorService,
        AiCreditManagerService $creditManager
    ): void {
        // 1. Fetch Job and User records
        $job = AiGenerationJob::find($this->jobId);
        if (!$job) {
            Log::error("GenerateAiContentJob aborted: AiGenerationJob ID {$this->jobId} not found.");
            return;
        }

        $user = User::find($this->userId);
        if (!$user) {
            $job->update([
                'status' => 'failed',
                'error_message' => 'User not found.'
            ]);
            return;
        }

        // 2. Mark job as processing
        $job->update(['status' => 'processing']);

        try {
            // 3. Create a draft Post to pass to the content generator
            // We want to make sure it is initialised correctly
            $draftPost = Post::create([
                'user_id' => $user->id,
                'content' => '',
                'type' => PostType::TEXT,
                'is_ai_generated' => true,
                'status' => 'draft', // Saved in draft state first for user review if publish_mode is review
            ]);

            // 4. Trigger generation
            $result = $generatorService->generate($this->prompt, $draftPost);

            // Determine if we auto-publish or keep in draft based on config
            $publishMode = config('ai.publish_mode', 'review');
            if ($publishMode === 'publish') {
                $draftPost->update(['status' => 'active']);
            }

            // 5. Update Job record to completed with resulting payload
            $job->update([
                'status' => 'completed',
                'result_data' => [
                    'type' => $result['type'],
                    'text' => $result['text'],
                    'post_id' => $draftPost->id,
                    'post_hash_id' => $draftPost->hashid,
                    'media_paths' => collect($result['media'])->map(fn($m) => $m->source_path)->toArray(),
                ]
            ]);

            // Increment rate limit counter on success
            $creditManager->incrementRateLimit($user, $this->resolveRateLimitType($job->type));

        } catch (\Exception $e) {
            Log::error("GenerateAiContentJob Exception: " . $e->getMessage(), [
                'exception' => $e,
                'job_id' => $this->jobId
            ]);

            // Mark job as failed
            $job->update([
                'status' => 'failed',
                'error_message' => 'AI Generation process encountered an unexpected error: ' . $e->getMessage()
            ]);

            // Refund user credits on fail for premium cost protection!
            try {
                $creditManager->grantCredits(
                    $user,
                    $job->cost,
                    "Refund of {$job->cost} credits for failed AI Generation job ID " . substr($job->id, 0, 8)
                );
            } catch (\Exception $refundEx) {
                Log::error("Failed to refund user {$user->id} for failed AI Job: " . $refundEx->getMessage());
            }
        }
    }

    /**
     * Map job type to rate limit type.
     */
    protected function resolveRateLimitType(string $jobType): string
    {
        if (in_array($jobType, ['text', 'long_text'])) {
            return 'text';
        }
        if (in_array($jobType, ['image', 'hq_image'])) {
            return 'image';
        }
        if (in_array($jobType, ['video', 'personalized_video'])) {
            return 'video';
        }
        return 'text';
    }
}
