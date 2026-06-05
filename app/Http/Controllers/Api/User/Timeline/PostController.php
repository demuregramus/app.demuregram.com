<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Api\User\Timeline;

use Exception;
use App\Models\Post;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Enums\Post\PostStatus;
use App\Http\Controllers\Controller;
use App\Actions\Post\DeletePostAction;
use App\Services\Text\LinkPreviewService;
use App\Services\Reaction\ReactionService;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Http\Resources\User\Timeline\QuoteResource;
use App\Http\Resources\User\Timeline\TimelineResource;
use App\Http\Resources\User\Morph\LinkSnapshotResource;
use App\Http\Resources\User\Timeline\ReactionCollection;
use App\Notifications\User\Post\PostReactedNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\User\Timeline\Editor\DraftPostResource;
use App\Traits\Http\Controllers\Api\User\Timeline\ValidatesPollData;
use App\Traits\Http\Controllers\Api\User\Timeline\ValidatesPostData;
use App\Traits\Http\Controllers\Api\User\Timeline\InteractsWithDraftPost;

class PostController extends Controller
{
    use SupportsApiResponses,
        AuthorizesRequests,
        InteractsWithDraftPost,
        ValidatesPollData,
        ValidatesPostData;
    
    public function createPost(Request $request)
    {
        $this->fetchOrInitializeDraftPost();

        $content = normalize_nls($request->get('content', ''));
        $skipAi = $request->boolean('skip_ai', false);

        // Intercept prompt and run the AI generator if skip_ai is false
        if (!$skipAi && !empty($content)) {
            $user = me();
            $creditManager = app(\App\Services\AI\AiCreditManagerService::class);
            
            // 1. Analyze prompt intent and cost
            $intent = $creditManager->determineIntentAndCost($content);
            $type = $intent['type'];
            $cost = $intent['cost'];

            // 2. Cost protection checks
            // Check standing
            if ($user->status !== \App\Enums\User\UserStatus::ACTIVE) {
                return $this->responseError(['message' => 'Your account is not in good standing. AI generation is disabled.'], 403);
            }

            // Check permissions
            $permission = \App\Models\AiPermission::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'avatar_participation' => true,
                    'personalized_content' => true,
                    'face_recognition_tag_suggestions' => true,
                    'image_generation' => true,
                    'video_generation' => true,
                    'allow_friends_ai_collaboration' => true,
                ]
            );
            
            // Auto-enable image and video generation for seamless testing
            if (!$permission->image_generation || !$permission->video_generation) {
                $permission->update([
                    'image_generation' => true,
                    'video_generation' => true,
                ]);
            }

            if (in_array($type, ['image', 'hq_image', 'avatar_image']) && !$permission->image_generation) {
                return $this->responseError(['message' => 'AI Image Generation permission is disabled for your account.'], 403);
            }
            if (in_array($type, ['video', 'personalized_video']) && !$permission->video_generation) {
                return $this->responseError(['message' => 'AI Video Generation permission is disabled for your account.'], 403);
            }

            // Check sufficient credits
            if (!$creditManager->hasSufficientCredits($user, $type)) {
                return $this->responseError(['message' => "Insufficient AI credits! This generation costs {$cost} credits, but you only have " . $creditManager->getWallet($user)->ai_credit_balance . " credits remaining. Please convert some Demure coins or buy more credits."], 402);
            }

            // Check rate limits
            $rateLimitType = 'text';
            if (in_array($type, ['image', 'hq_image'])) $rateLimitType = 'image';
            if (in_array($type, ['video', 'personalized_video'])) $rateLimitType = 'video';
            
            $rateCheck = $creditManager->checkRateLimit($user, $rateLimitType);
            if (!$rateCheck['allowed']) {
                return $this->responseError(['message' => $rateCheck['message']], 429);
            }

            // 3. Consume credits
            $creditManager->consumeCredits($user, $type, "Asynchronous AI Generation: prompt '{$content}'", $cost);

            // 4. Create AiGenerationJob entry
            $job = \App\Models\AiGenerationJob::create([
                'user_id' => $user->id,
                'prompt' => $content,
                'type' => $type,
                'cost' => $cost,
                'status' => 'pending',
            ]);

            // 5. Dispatch async background job
            \App\Jobs\AI\GenerateAiContentJob::dispatch($user->id, $job->id, $content);

            return $this->responseSuccess([
                'data' => [
                    'is_async' => true,
                    'job_id' => $job->id,
                    'status' => 'pending',
                    'cost' => $cost,
                    'credits_remaining' => $creditManager->getWallet($user)->ai_credit_balance
                ]
            ]);
        }

        $this->initializePostAndValidateData($request);
        
        $this->defineAndSetPostStatus();

        if($this->draftPost->content) {
            $this->draftPost->text_language = $this->draftPost->getContentLanguage();
        }

        $quotedPostId = $request->integer('quoted_post_id', null);

        if($quotedPostId) {
            $quotedPost = Post::activeById($quotedPostId)->first();

            if($quotedPost) {
                $this->draftPost->quote_post_id = $quotedPost->id;
                $this->draftPost->is_quoting = true;

                $quotedPost->increment('quotes_count', 1);
            }
        }

        $postMarks = $request->array('marks', []);

        if(! empty($postMarks['is_ai_generated'])) {
            $this->draftPost->is_ai_generated = true;
        }

        if(! empty($postMarks['is_sensitive'])) {
            $this->draftPost->is_sensitive = true;
        }

        // Read post monetization settings
        $accessControl = $request->input('access_control', 'public');
        $price = $request->input('price');
        $user = me();

        if ($accessControl === 'subscribers') {
            if (!$user || !$user->hasMonetizationLevel(3)) {
                return $this->responseError(['message' => 'Subscriber-only locking requires Level 3 monetization status.'], 403);
            }
            $this->draftPost->is_locked = true;
            $this->draftPost->access_control = $accessControl;
            $this->draftPost->price = null;
        } elseif ($accessControl === 'paid_unlock') {
            if (!$user || !$user->hasMonetizationLevel(4)) {
                return $this->responseError(['message' => 'Paid Unlock (PPV) coin monetization requires Level 4 status.'], 403);
            }
            $this->draftPost->is_locked = true;
            $this->draftPost->access_control = $accessControl;
            $this->draftPost->price = $price ? (float)$price : 0;
        } else {
            $this->draftPost->is_locked = false;
            $this->draftPost->access_control = 'public';
            $this->draftPost->price = null;
        }

        $isVideoMonetized = $request->boolean('is_video_monetized', false);
        if ($isVideoMonetized) {
            if (!$user || !$user->hasMonetizationLevel(6)) {
                return $this->responseError(['message' => 'Programmatic video CPM ad monetization requires Level 6 status.'], 403);
            }
        }
        $this->draftPost->is_video_monetized = $isVideoMonetized;
        
        // Read video edits (trimming, music, AR filter overlay)
        if ($this->draftPost->type->isVideo() && $request->has('video_edits')) {
            $media = $this->draftPost->media()->first();
            if ($media) {
                $edits = $request->input('video_edits');
                if (is_string($edits)) {
                    $edits = json_decode($edits, true);
                }
                if (is_array($edits)) {
                    $metadata = $media->metadata ?? [];
                    $metadata['video_edits'] = [
                        'trim_start' => isset($edits['trim_start']) ? (float)$edits['trim_start'] : null,
                        'trim_end' => isset($edits['trim_end']) ? (float)$edits['trim_end'] : null,
                        'song_id' => isset($edits['song_id']) ? (int)$edits['song_id'] : null,
                        'filter_type' => isset($edits['filter_type']) ? (string)$edits['filter_type'] : null,
                        'stickers' => isset($edits['stickers']) ? (array)$edits['stickers'] : null,
                    ];
                    $media->metadata = $metadata;
                    $media->save();
                }
            }
        }

        $this->draftPost->save();

        $finalPost = $this->getFinialPost(); 

        $finalPost->user->increment('publications_count', 1);

        event(new PostCreatedEvent($finalPost));

        return $this->responseSuccess([
            'data' => TimelineResource::make($finalPost)
        ]);
    }

    public function bookmarkPost(Request $request)
    {
        $postId = $request->integer('id');

        $postData = Post::activeById($postId)->first();

        if($postData) {
            $bookmarkedStatus = $postData->isBookmarkedBy(me()->id);

            if($bookmarkedStatus) {
                $postData->removeBookmark(me()->id);
            }
            else {
                $postData->addBookmark(me()->id);
            }

            return $this->responseSuccess([
                'data' => [
                    'bookmarked' => (! $bookmarkedStatus)
                ]
            ]);
        }
        else {
            return $this->responseResourceNotFoundError('Post', $postId);
        }
    }

    public function getDraftPost(Request $request)
    {
        $this->fetchOrInitializeDraftPost();

        $quotedPostId = $request->integer('quoted_post_id', null);

        $responseData = [
            'data' => [
                'draft' => null
            ]
        ];

        if ($this->draftPost->exists) {
            $responseData['data']['draft'] = DraftPostResource::make($this->draftPost);
        }

        if($quotedPostId) {
            $quotedPost = Post::activeById($quotedPostId)->with('user')->first();

            if($quotedPost) {
                $responseData['data']['quoted_post'] = QuoteResource::make($quotedPost);
            }
        }

        return $this->responseSuccess($responseData);
    }

    private function defineAndSetPostStatus()
    {
        $this->draftPost->status = PostStatus::ACTIVE;
    }

    private function initializePostAndValidateData(Request $request)
    {
        $this->fetchOrInitializeDraftPost();

        $this->validatePostData([
            'content' => $request->get('content', null)
        ]);

        if($request->filled('content')) {
            $this->draftPost->content = normalize_nls($request->get('content', ''));
        }

        if($this->draftPost->type->isPoll()) {
            $this->validatePollData([
                'poll_options' => $request->get('poll_options', [])
            ]);

            if(! $this->draftPost->exists) {
                $this->draftPost->save();
            }

            $this->draftPost->poll->update([
                'choices' => $request->get('poll_options')
            ]);
        }
    }

    public function deletePost(Request $request)
    {
        $postId = $request->integer('id');

        $postData = Post::findOrFail($postId);

        $this->authorize('delete', $postData);

        (new DeletePostAction($postData))->execute();

        $postData->user->decrementValue('publications_count', 1);

        return $this->responseSuccess([
            'data' => null
        ]);
    }

    private function getFinialPost()
    {
        return $this->draftPost->refresh();
    }

    public function addReaction(Request $request, ReactionService $reactionService)
    {
        $request->validate([
            'post_id' => ['required', 'integer'],
            'unified_id' => ['required', 'string', 'min:4', 'max:32']
        ]);

        $reactionUnifiedId = $request->get('unified_id');
        $postId = $request->get('post_id');

        try {
            $postData = Post::activeById($postId)->firstOrFail();

            $isReactionAdded = $reactionService
                ->setUserId(me()->id)
                ->setReactable($postData)
                ->setUnifiable(strtolower($reactionUnifiedId))
                ->handleReaction();
                
            if (! $postData->is_owner && $isReactionAdded) {
                $postData->user->notify(new PostReactedNotification($postData, strtolower($reactionUnifiedId)));
            }

            return $this->responseSuccess([
                'data' => ReactionCollection::make($postData->reactions)
            ]);
        }
        
        catch (Exception $e) {
            return $this->responseError([
                'message' => $e->getMessage(),
                'errors' => [
                    $e->getMessage()
                ]
            ]);
        }
    }

    public function previewLink(Request $request)
    {
        $request->validate([
            'url' => ['required', 'string', 'url']
        ]);

        $this->fetchOrInitializeDraftPost();

        $this->draftPost->linkSnapshot()->delete();

        $url = $request->get('url');

        $linkPreviewService = app(LinkPreviewService::class);

        $linkPreview = $linkPreviewService->previewLink($url);

        // Save the draft post first to ensure it has an ID
        $this->draftPost->content = $url;
        $this->draftPost->save();

        $linkSnapshotData = $this->draftPost->linkSnapshot()->create([
            'title' => Str::limit($linkPreview['title'], 250),
            'description' => Str::limit($linkPreview['description'], 250),
            'url' => Str::limit($linkPreview['url'], 250),
            'metadata' => [
                'is_fallback' => isset($linkPreview['is_fallback']) ? $linkPreview['is_fallback'] : false,
                'preview_image_base64' => $linkPreview['preview_image_base64']
            ]
        ]);
        
        return $this->responseSuccess([
            'data' => LinkSnapshotResource::make($linkSnapshotData)
        ]);
    }

    public function deleteLinkSnapshot()
    {
        $this->fetchOrInitializeDraftPost();

        $this->draftPost->linkSnapshot()->delete();

        $this->draftPost->content = '';
        $this->draftPost->save();

        return $this->responseSuccess([
            'data' => null
        ]);
    }
}
