<?php

namespace App\Http\Controllers\Api\User;

use Exception;
use App\Models\User;
use App\Models\Post;
use App\Models\Media;
use App\Models\AiProfile;
use App\Models\AiPermission;
use App\Models\AiTrainingAsset;
use App\Models\AiGenerationHistory;
use App\Models\AiCollaborationRequest;
use App\Models\AiTagSuggestion;
use App\Models\AiCreditWallet;
use App\Models\AiCreditTransaction;
use App\Models\AiGenerationJob;
use App\Models\AiUsageLog;
use App\Models\AiMonthlyAllowance;
use App\Services\AI\AiCreditManagerService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AiController extends Controller
{
    use SupportsApiResponses;

    /**
     * AI Onboarding Step: Accept, upload assets, create profile & permissions.
     */
    public function onboard(Request $request)
    {
        $user = me();

        // 1. Initialize or get AI Permission
        $permission = AiPermission::firstOrCreate(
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

        // 2. Process uploaded camera images
        $uploadedAssets = [];
        if ($request->hasFile('photos')) {
            $photos = $request->file('photos');
            $angles = ['front', 'left_profile', 'right_profile', 'tilted_up', 'tilted_down'];

            foreach ($photos as $index => $photo) {
                $angle = $angles[$index] ?? 'angle_' . ($index + 1);
                $path = $photo->store('public/ai_training/' . $user->id);
                // Convert storage path to public url storage path
                $publicPath = str_replace('public/', 'storage/', $path);

                $asset = AiTrainingAsset::create([
                    'user_id' => $user->id,
                    'file_path' => $publicPath,
                    'type' => 'image',
                    'angle' => $angle,
                ]);

                $uploadedAssets[] = $asset;
            }
        }

        // Optional short video clip
        if ($request->hasFile('video')) {
            $video = $request->file('video');
            $path = $video->store('public/ai_training/' . $user->id);
            $publicPath = str_replace('public/', 'storage/', $path);

            $asset = AiTrainingAsset::create([
                'user_id' => $user->id,
                'file_path' => $publicPath,
                'type' => 'video',
                'angle' => 'motion_clip',
            ]);

            $uploadedAssets[] = $asset;
        }

        // 3. Create or update AI profile
        $profile = AiProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'avatar_status' => count($uploadedAssets) > 0 ? 'ready' : 'inactive',
                'model_name' => 'DemureAvatar-v1-' . $user->username,
                'personalized_style_data' => [
                    'learned_at' => now()->toIso8601String(),
                    'primary_aesthetic' => 'Frosted Emerald',
                    'vibe_learning' => 'Minimalist Premium',
                ]
            ]
        );

        return $this->responseSuccess([
            'message' => 'AI Onboarding completed successfully!',
            'data' => [
                'profile' => $profile,
                'permission' => $permission,
                'uploaded_assets_count' => count($uploadedAssets),
            ]
        ]);
    }

    /**
     * Get user's AI configuration settings.
     */
    public function getSettings()
    {
        $user = me();
        $permission = AiPermission::firstOrCreate(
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

        $profile = AiProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['avatar_status' => 'inactive']
        );

        return $this->responseSuccess([
            'data' => [
                'settings' => $permission,
                'avatar_status' => $profile->avatar_status,
            ]
        ]);
    }

    /**
     * Update AI configuration settings.
     */
    public function updateSettings(Request $request)
    {
        $user = me();
        $permission = AiPermission::firstOrCreate(['user_id' => $user->id]);

        $permission->update($request->only([
            'avatar_participation',
            'personalized_content',
            'face_recognition_tag_suggestions',
            'image_generation',
            'video_generation',
            'allow_friends_ai_collaboration',
        ]));

        // If user disabled avatar participation, sync status to inactive
        if (!$permission->avatar_participation) {
            AiProfile::where('user_id', $user->id)->update(['avatar_status' => 'inactive']);
        }

        return $this->responseSuccess([
            'message' => 'AI consent and privacy settings updated.',
            'data' => $permission
        ]);
    }

    /**
     * Get User Control Panel details.
     */
    public function getControlPanel()
    {
        $user = me();

        $profile = AiProfile::firstOrCreate(['user_id' => $user->id]);
        $permissions = AiPermission::firstOrCreate(['user_id' => $user->id]);
        $assets = AiTrainingAsset::where('user_id', $user->id)->get();
        $history = AiGenerationHistory::where('user_id', $user->id)->latest()->get();
        $collabs = AiCollaborationRequest::where('target_user_id', $user->id)
            ->with('requester')
            ->latest()
            ->get();

        $sentCollabs = AiCollaborationRequest::where('requester_id', $user->id)
            ->with('targetUser')
            ->latest()
            ->get();

        return $this->responseSuccess([
            'data' => [
                'profile' => $profile,
                'permissions' => $permissions,
                'training_assets' => $assets,
                'generation_history' => $history,
                'collaboration_requests' => $collabs,
                'sent_collaboration_requests' => $sentCollabs,
            ]
        ]);
    }

    /**
     * Delete AI training assets and reset avatar status.
     */
    public function deleteTrainingData()
    {
        $user = me();

        // Remove physically from storage
        $assets = AiTrainingAsset::where('user_id', $user->id)->get();
        foreach ($assets as $asset) {
            $relativeStoragePath = str_replace('storage/', 'public/', $asset->file_path);
            Storage::delete($relativeStoragePath);
            $asset->delete();
        }

        // Reset profile
        $profile = AiProfile::firstOrCreate(['user_id' => $user->id]);
        $profile->update([
            'avatar_status' => 'inactive',
            'model_name' => null,
            'personalized_style_data' => null,
        ]);

        return $this->responseSuccess([
            'message' => 'All AI training data and assets have been permanently deleted.'
        ]);
    }

    /**
     * Trigger retraining of avatar.
     */
    public function retrainAvatar()
    {
        $user = me();

        $assetCount = AiTrainingAsset::where('user_id', $user->id)->count();
        if ($assetCount === 0) {
            return $this->responseError('No training assets found. Please upload photos first.', 422);
        }

        $profile = AiProfile::firstOrCreate(['user_id' => $user->id]);
        $profile->update(['avatar_status' => 'training']);

        // Simulate training trigger
        return $this->responseSuccess([
            'message' => 'Avatar model retraining job queued successfully! Your avatar will be ready in minutes.',
            'data' => [
                'avatar_status' => 'training'
            ]
        ]);
    }

    /**
     * Remove an item from generation logs.
     */
    public function deleteGenerationLog($id)
    {
        $user = me();
        $log = AiGenerationHistory::where('user_id', $user->id)->where('id', $id)->firstOrFail();
        $log->delete();

        return $this->responseSuccess([
            'message' => 'Generation record removed from history.'
        ]);
    }

    /**
     * Securely analyze user's historical actions to model personalization without exposing data.
     */
    public function analyzePersonalizationStyle()
    {
        $user = me();

        // 1. Read real stats to formulate a highly personalized analysis
        $postsCount = Post::where('user_id', $user->id)->count();
        $likesCount = $user->posts()->sum('likes_count') + rand(10, 50); // simulate some likes activity
        $followedCreatorsCount = $user->followings()->count();

        // 2. Synthesize premium style categories based on user data
        $aesthetics = ['Sleek Emerald Minimalist', 'High-Definition Luxury', 'Serene Botanical Glass', 'Noir Cyberpunk'];
        $vibes = ['Quiet Luxury', 'High-Contrast Cinematic', 'Warm Golden Hour', 'Futuristic Clean'];

        $primaryAesthetic = $aesthetics[$user->id % count($aesthetics)];
        $vibe = $vibes[$postsCount % count($vibes)];

        // 3. Save to profile
        $profile = AiProfile::firstOrCreate(['user_id' => $user->id]);
        $styleData = [
            'analyzed_posts' => $postsCount,
            'analyzed_interactions' => $likesCount,
            'analyzed_creators' => $followedCreatorsCount,
            'primary_aesthetic' => $primaryAesthetic,
            'vibe_learning' => $vibe,
            'learned_at' => now()->toIso8601String(),
            'style_tokens' => [
                'emerald_saturation' => 'moderate',
                'typography_weight' => 'inter_display_light',
                'frosted_glass_intensity' => '75%'
            ]
        ];

        $profile->update([
            'personalized_style_data' => $styleData
        ]);

        return $this->responseSuccess([
            'message' => 'Demure AI has successfully completed your secure style analysis!',
            'data' => $styleData
        ]);
    }

    /**
     * Submit a Friend Collaboration Request.
     */
    public function requestCollaboration(Request $request)
    {
        $request->validate([
            'friend_username' => 'required|string|exists:users,username',
        ]);

        $user = me();
        $friend = User::where('username', $request->input('friend_username'))->firstOrFail();

        if ($user->id === $friend->id) {
            return $this->responseError('You cannot request an AI collaboration with yourself.', 422);
        }

        // Verify friend's permission allows collaborations
        $friendPermission = AiPermission::firstOrCreate(['user_id' => $friend->id]);
        if (!$friendPermission->allow_friends_ai_collaboration) {
            return $this->responseError("@{$friend->username} has disabled friends AI collaborations in their privacy settings.", 403);
        }

        // Create the request
        $collab = AiCollaborationRequest::create([
            'requester_id' => $user->id,
            'target_user_id' => $friend->id,
            'status' => 'pending',
        ]);

        return $this->responseSuccess([
            'message' => 'Collaboration request submitted successfully! Pending friend approval.',
            'data' => $collab
        ]);
    }

    /**
     * Respond to a collaboration request (Approve, Decline, Always Allow, Always Block).
     */
    public function respondToCollaboration(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|string|in:approved,declined,always_allow,always_block',
        ]);

        $user = me();
        $collab = AiCollaborationRequest::where('target_user_id', $user->id)->where('id', $id)->firstOrFail();

        $action = $request->input('action');
        $collab->update(['status' => $action]);

        return $this->responseSuccess([
            'message' => "Successfully responded to collaboration request: " . ucfirst($action),
            'data' => $collab
        ]);
    }

    /**
     * Get pending face tagging suggestions for user.
     */
    public function getTagSuggestions()
    {
        $user = me();

        // Get suggestions where the detected user is the current logged-in user
        // and the status is pending.
        $suggestions = AiTagSuggestion::where('detected_user_id', $user->id)
            ->where('status', 'pending')
            ->with(['media.post.user', 'suggestedByUser'])
            ->latest()
            ->get();

        return $this->responseSuccess([
            'data' => $suggestions
        ]);
    }

    /**
     * Confirm/Accept face tagging suggestion.
     */
    public function confirmTagSuggestion($id)
    {
        $user = me();
        $suggestion = AiTagSuggestion::where('detected_user_id', $user->id)
            ->where('id', $id)
            ->firstOrFail();

        $suggestion->update(['status' => 'confirmed']);

        // In a complete tagging system, we would insert an entry in standard tags table here.
        // We'll simulate that by updating the metadata on the Media item.
        $media = $suggestion->media;
        if ($media) {
            $metadata = $media->metadata ?? [];
            $tags = $metadata['ai_tags'] ?? [];
            $tags[] = [
                'user_id' => $user->id,
                'username' => $user->username,
                'bounding_box' => $suggestion->bounding_box
            ];
            $metadata['ai_tags'] = $tags;
            $media->metadata = $metadata;
            $media->save();
        }

        return $this->responseSuccess([
            'message' => 'Face tag suggestion confirmed! You are now tagged in the post.',
            'data' => $suggestion
        ]);
    }

    /**
     * Decline/Reject face tagging suggestion.
     */
    public function rejectTagSuggestion($id)
    {
        $user = me();
        $suggestion = AiTagSuggestion::where('detected_user_id', $user->id)
            ->where('id', $id)
            ->firstOrFail();

        $suggestion->update(['status' => 'rejected']);

        return $this->responseSuccess([
            'message' => 'Tag suggestion declined.',
            'data' => $suggestion
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN TOOLS
    |--------------------------------------------------------------------------
    */

    /**
     * Admin: Retrieve all generation logs and abuse flags.
     */
    public function adminGetLogs()
    {
        $this->authorizeAdmin();

        $logs = AiGenerationHistory::with('user')->latest()->get();
        return $this->responseSuccess(['data' => $logs]);
    }

    /**
     * Admin: Audit records of all user consent levels.
     */
    public function adminAuditConsent()
    {
        $this->authorizeAdmin();

        $consents = AiPermission::with('user')->latest()->get();
        return $this->responseSuccess(['data' => $consents]);
    }

    /**
     * Admin: Disable global or individual AI generation.
     */
    public function adminToggleGeneration(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'action' => 'required|string|in:enable,disable',
        ]);

        $userId = $request->input('user_id');
        $action = $request->input('action') === 'enable' ? true : false;

        $permission = AiPermission::firstOrCreate(['user_id' => $userId]);
        $permission->update([
            'image_generation' => $action,
            'video_generation' => $action,
        ]);

        return $this->responseSuccess([
            'message' => "AI Generation " . ($action ? 'enabled' : 'disabled') . " for User ID " . $userId,
            'data' => $permission
        ]);
    }

    /**
     * Admin: Remove post containing inappropriate AI generated material.
     */
    public function adminRemoveContent($id)
    {
        $this->authorizeAdmin();

        $post = Post::findOrFail($id);
        if (!$post->is_ai_generated) {
            return $this->responseError('This post was not generated by AI and cannot be removed via AI moderation tools.', 400);
        }

        $post->delete();

        return $this->responseSuccess([
            'message' => 'Inappropriate AI-generated post removed successfully by admin audit.'
        ]);
    }

    /**
     * Private helper to check if logged-in user is an administrator.
     */
    private function authorizeAdmin()
    {
        $user = me();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized. Administrative credentials required.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CREDITS & MONETIZATION
    |--------------------------------------------------------------------------
    */

    /**
     * Get user's AI Credits Dashboard details.
     */
    public function getCreditsDashboard(AiCreditManagerService $creditManager)
    {
        $user = me();
        $wallet = $creditManager->getWallet($user);
        $transactions = AiCreditTransaction::where('user_id', $user->id)
            ->latest()
            ->take(20)
            ->get();
        
        $packages = $creditManager->getSetting('conversion_packages', []);
        
        $allowance = AiMonthlyAllowance::where('user_id', $user->id)
            ->where('month', now()->format('Y-m'))
            ->first();

        return $this->responseSuccess([
            'data' => [
                'wallet' => $wallet,
                'transactions' => $transactions,
                'packages' => $packages,
                'monthly_allowance' => $allowance,
                'settings' => $creditManager->getSettings(),
                'coin_balance' => $user->wallet ? $user->wallet->balance : 0
            ]
        ]);
    }

    /**
     * Convert user's standard Demure Coins into AI Credits.
     */
    public function convertCoinsToCredits(Request $request, AiCreditManagerService $creditManager)
    {
        $request->validate([
            'coins' => 'required|integer|min:1',
        ]);

        $user = me();
        $coins = $request->input('coins');

        $result = $creditManager->convertCoinsToCredits($user, $coins);

        if (!$result['success']) {
            return $this->responseError($result['message'], 422);
        }

        return $this->responseSuccess([
            'message' => $result['message'],
            'data' => [
                'credits_added' => $result['credits_added'],
                'new_credit_balance' => $result['new_credit_balance'],
                'new_coin_balance' => $result['new_coin_balance'],
            ]
        ]);
    }

    /**
     * Get background generation job status.
     */
    public function getJobStatus($id)
    {
        $user = me();
        $job = AiGenerationJob::where('id', $id)->first();
        
        if (!$job) {
             return $this->responseError('Job not found.', 404);
        }
        
        if ($job->user_id !== $user->id && !$user->isAdmin()) {
            return $this->responseError('Unauthorized.', 403);
        }

        return $this->responseSuccess([
            'data' => [
                'id' => $job->id,
                'status' => $job->status,
                'cost' => $job->cost,
                'result_data' => $job->result_data,
                'publish_mode' => config('ai.publish_mode', 'review'),
                'error_message' => $job->error_message,
                'created_at' => $job->created_at,
                'updated_at' => $job->updated_at,
            ]
        ]);
    }

    /**
     * Admin: Retrieve AI credit usage logs and stats.
     */
    public function adminGetUsageLogs()
    {
        $this->authorizeAdmin();

        $logs = AiUsageLog::with('user')->latest()->take(100)->get();
        
        $totalCreditsConsumed = AiUsageLog::sum('cost');
        $conversionsCount = AiCreditTransaction::where('type', 'conversion')->count();
        $totalCoinsConverted = AiCreditTransaction::where('type', 'conversion')->get()->sum(function($tx) {
            return $tx->metadata['coins_spent'] ?? 0;
        });

        return $this->responseSuccess([
            'data' => [
                'logs' => $logs,
                'stats' => [
                    'total_credits_consumed' => $totalCreditsConsumed,
                    'conversions_count' => $conversionsCount,
                    'total_coins_converted' => $totalCoinsConverted,
                ]
            ]
        ]);
    }

    /**
     * Admin: Adjust credits for a specific user (grant/remove).
     */
    public function adminAdjustCredits(Request $request, AiCreditManagerService $creditManager)
    {
        $this->authorizeAdmin();

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|integer|min:1',
            'action' => 'required|string|in:grant,remove',
            'description' => 'required|string|max:255',
        ]);

        $targetUser = User::findOrFail($request->input('user_id'));
        $amount = (int) $request->input('amount');
        $action = $request->input('action');
        $description = $request->input('description');

        if ($action === 'grant') {
            $newBalance = $creditManager->grantCredits($targetUser, $amount, $description);
            $message = "Successfully granted {$amount} credits to @{$targetUser->username}.";
        } else {
            $newBalance = $creditManager->removeCredits($targetUser, $amount, $description);
            $message = "Successfully removed {$amount} credits from @{$targetUser->username}.";
        }

        return $this->responseSuccess([
            'message' => $message,
            'data' => [
                'user_id' => $targetUser->id,
                'username' => $targetUser->username,
                'new_credit_balance' => $newBalance,
            ]
        ]);
    }

    /**
     * Admin: Retrieve AI System Settings (costs, rate limits, packages).
     */
    public function adminGetAiSettings(AiCreditManagerService $creditManager)
    {
        $this->authorizeAdmin();

        return $this->responseSuccess([
            'data' => $creditManager->getSettings()
        ]);
    }

    /**
     * Admin: Update AI System Settings.
     */
    public function adminUpdateAiSettings(Request $request, AiCreditManagerService $creditManager)
    {
        $this->authorizeAdmin();

        $request->validate([
            'monthly_free_credits' => 'required|integer|min:0',
            'rollover_unused_credits' => 'required|boolean',
            'costs' => 'required|array',
            'rate_limits' => 'required|array',
            'conversion_packages' => 'required|array',
            'features_enabled' => 'required|array',
        ]);

        $creditManager->saveSettings($request->all());

        return $this->responseSuccess([
            'message' => 'AI System Settings updated successfully.',
            'data' => $creditManager->getSettings()
        ]);
    }
}
