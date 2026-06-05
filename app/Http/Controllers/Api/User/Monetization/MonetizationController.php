<?php

namespace App\Http\Controllers\Api\User\Monetization;

use App\Models\Post;
use App\Models\User;
use App\Models\PostUnlock;
use App\Models\CreatorSubscription;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletService;
use App\Enums\Wallet\TransactionType;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionDirection;
use App\Traits\Http\Api\SupportsApiResponses;

class MonetizationController extends Controller
{
    use SupportsApiResponses;

    /**
     * Retrieve the current user's monetization tier status.
     */
    public function getTierStatus(Request $request)
    {
        $user = me();
        if (!$user) {
            return $this->responseError('Unauthorized.', 401);
        }

        return $this->responseSuccess([
            'status' => $user->getMonetizationTiersStatus()
        ]);
    }

    /**
     * Simulate verification and metrics to unlock higher monetization levels.
     */
    public function simulateTiers(Request $request)
    {
        $user = me();
        if (!$user) {
            return $this->responseError('Unauthorized.', 401);
        }

        $action = $request->input('action'); // 'verify_id', 'verify_payout', 'simulate_metrics', 'reset'

        if ($action === 'verify_id') {
            $user->update([
                'id_verified' => true,
                'verified' => true,
                'verified_at' => now(),
                'age' => 26,
                'birth_year' => 2000,
                'birth_month' => '01',
                'birth_day' => '01',
                'tax_submitted' => true,
            ]);
            $message = 'Identity & 18+ Age verification simulated successfully!';
        } elseif ($action === 'verify_payout') {
            $user->update([
                'phone_verified' => true,
                'payout_verified' => true,
                'fraud_passed' => true,
            ]);
            $message = 'Payout account connected & verified successfully!';
        } elseif ($action === 'simulate_metrics') {
            // Increase post count and followers to unlock top-tier programmatic ads & premium badges
            $user->update([
                'followers_count' => 12500,
            ]);
            
            // Add 10 mock posts if they have fewer than 10
            $currentPosts = $user->posts()->count();
            if ($currentPosts < 10) {
                for ($i = $currentPosts; $i < 10; $i++) {
                    $user->posts()->create([
                        'title' => 'Mock publication #' . ($i + 1),
                        'content' => 'This is a premium mock publication for testing creator programs.',
                        'status' => \App\Enums\Post\PostStatus::ACTIVE,
                        'type' => \App\Enums\Post\PostType::TEXT,
                        'is_locked' => false,
                        'views_count' => mt_rand(1200, 2500),
                    ]);
                }
            } else {
                // Ensure they have plenty of views
                $user->posts()->update(['views_count' => 1500]);
            }

            $message = 'Followers, public posts, and video views simulated successfully!';
        } elseif ($action === 'simulate_violation') {
            $reason = $request->input('reason', 'Commit fraud');
            try {
                $user->update([
                    'is_disqualified' => true,
                    'disqualification_reason' => $reason
                ]);
            } catch (\Exception $e) {
                // Fallback
            }
            $message = 'Simulated platform compliance violation: ' . $reason;
        } elseif ($action === 'reset') {
            $user->update([
                'phone_verified' => false,
                'id_verified' => false,
                'payout_verified' => false,
                'tax_submitted' => false,
                'fraud_passed' => false,
                'verified' => false,
                'verified_at' => null,
                'followers_count' => 0,
                'age' => null,
                'birth_year' => null,
                'monetization_level' => 1,
            ]);
            try {
                $user->update([
                    'is_disqualified' => false,
                    'disqualification_reason' => null
                ]);
            } catch (\Exception $e) {
                // Fallback
            }
            $message = 'Monetization metrics and verification reset to basic account state.';
        } else {
            return $this->responseError('Invalid simulation action.', 400);
        }

        return $this->responseSuccess([
            'message' => $message,
            'status' => $user->fresh()->getMonetizationTiersStatus()
        ]);
    }

    /**
     * Unlock a premium locked post using wallet balance.
     */
    public function unlockPost(Request $request, $postId)
    {
        $user = me();
        if (!$user) {
            return $this->responseError('Unauthorized.', 401);
        }

        $post = Post::findOrFail($postId);

        if ($post->user_id === $user->id) {
            return $this->responseError('You cannot unlock your own post.', 400);
        }

        // Get the creator and verify they meet Level 4 (Paid Content Monetization)
        $creator = $post->user;
        if (!$creator->hasMonetizationLevel(4)) {
            return $this->responseError('This creator is not currently authorized to monetize paid posts (Level 4 requirements not met).', 403);
        }

        // Check if already unlocked
        $alreadyUnlocked = PostUnlock::where('user_id', $user->id)
            ->where('post_id', $post->id)
            ->exists();

        if ($alreadyUnlocked) {
            return $this->responseSuccess([
                'message' => 'Post already unlocked.',
                'unlocked' => true,
            ]);
        }

        $price = (float)$post->price;
        if ($price <= 0) {
            return $this->responseSuccess([
                'message' => 'This post is free.',
                'unlocked' => true,
            ]);
        }

        // Ensure user has a wallet
        $userWallet = $user->wallet;
        if (!$userWallet) {
            $userWallet = $user->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        // Check affordability
        if (!$userWallet->balance->canAfford($price)) {
            return $this->responseError('Insufficient wallet balance. Please top up your wallet.', 400);
        }

        $creatorWallet = $creator->wallet;
        if (!$creatorWallet) {
            $creatorWallet = $creator->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        // Deduct from fan wallet
        $walletService = new WalletService();
        $walletService->setUserData($user);
        $walletService->subtractWalletBalance($price);
        $walletService->addWalletTransaction([
            'amount' => $price,
            'commission' => 0,
            'currency' => $userWallet->currency,
            'transaction_type' => TransactionType::PAYMENT,
            'is_internal' => true,
            'direction' => TransactionDirection::OUTGOING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => ['post_id' => $post->id, 'description' => 'Unlocked premium post #' . $post->id]
        ]);

        // Credit to creator wallet
        $walletServiceCreator = new WalletService();
        $walletServiceCreator->setUserData($creator);
        $walletServiceCreator->addWalletBalance($price);
        $walletServiceCreator->addWalletTransaction([
            'amount' => $price,
            'commission' => 0,
            'currency' => $creatorWallet->currency,
            'transaction_type' => TransactionType::TRANSFER,
            'is_internal' => true,
            'direction' => TransactionDirection::INCOMING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => ['post_id' => $post->id, 'sender_id' => $user->id, 'description' => 'Post unlock revenue from @' . $user->username]
        ]);

        // Create unlock record
        PostUnlock::create([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'amount' => $price
        ]);

        return $this->responseSuccess([
            'message' => 'Post unlocked successfully!',
            'unlocked' => true,
            'new_balance' => (float)$user->fresh()->wallet->balance->getAmount()
        ]);
    }

    /**
     * Subscribe to a creator / Purchase fan membership.
     */
    public function subscribe(Request $request, $creatorId)
    {
        $user = me();
        if (!$user) {
            return $this->responseError('Unauthorized.', 401);
        }

        $creator = User::findOrFail($creatorId);

        if ($creator->id === $user->id) {
            return $this->responseError('You cannot subscribe to yourself.', 400);
        }

        // Verify creator meets Level 3 (Subscription Monetization)
        if (!$creator->hasMonetizationLevel(3)) {
            return $this->responseError('This creator is not currently authorized to receive subscriptions (Level 3 requirements not met).', 403);
        }

        // Custom subscription price (default $9.99 for simulation)
        $price = 9.99;

        // Check if already subscribed
        $existingSub = CreatorSubscription::where('user_id', $user->id)
            ->where('creator_id', $creator->id)
            ->first();

        if ($existingSub && $existingSub->isValid()) {
            return $this->responseSuccess([
                'message' => 'You already have an active subscription to this creator.',
                'subscribed' => true,
                'expires_at' => $existingSub->expires_at ? $existingSub->expires_at->toIso8601String() : null
            ]);
        }

        // Ensure user has a wallet
        $userWallet = $user->wallet;
        if (!$userWallet) {
            $userWallet = $user->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        if (!$userWallet->balance->canAfford($price)) {
            return $this->responseError('Insufficient wallet balance to subscribe. Please top up your wallet.', 400);
        }

        $creatorWallet = $creator->wallet;
        if (!$creatorWallet) {
            $creatorWallet = $creator->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        // Deduct from fan wallet
        $walletService = new WalletService();
        $walletService->setUserData($user);
        $walletService->subtractWalletBalance($price);
        $walletService->addWalletTransaction([
            'amount' => $price,
            'commission' => 0,
            'currency' => $userWallet->currency,
            'transaction_type' => TransactionType::PAYMENT,
            'is_internal' => true,
            'direction' => TransactionDirection::OUTGOING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => ['creator_id' => $creator->id, 'description' => 'Subscribed to @' . $creator->username]
        ]);

        // Credit to creator wallet
        $walletServiceCreator = new WalletService();
        $walletServiceCreator->setUserData($creator);
        $walletServiceCreator->addWalletBalance($price);
        $walletServiceCreator->addWalletTransaction([
            'amount' => $price,
            'commission' => 0,
            'currency' => $creatorWallet->currency,
            'transaction_type' => TransactionType::TRANSFER,
            'is_internal' => true,
            'direction' => TransactionDirection::INCOMING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => ['creator_id' => $creator->id, 'sender_id' => $user->id, 'description' => 'Subscription revenue from @' . $user->username]
        ]);

        // Create/Update subscription record
        $expiresAt = now()->addMonth();
        if ($existingSub) {
            $existingSub->update([
                'amount' => $price,
                'expires_at' => $expiresAt
            ]);
        } else {
            CreatorSubscription::create([
                'user_id' => $user->id,
                'creator_id' => $creator->id,
                'amount' => $price,
                'expires_at' => $expiresAt
            ]);
        }

        return $this->responseSuccess([
            'message' => 'Successfully subscribed to @' . $creator->username . '!',
            'subscribed' => true,
            'expires_at' => $expiresAt->toIso8601String(),
            'new_balance' => (float)$user->fresh()->wallet->balance->getAmount()
        ]);
    }

    /**
     * Send a direct monetary tip to a creator.
     */
    public function tip(Request $request, $creatorId)
    {
        $user = me();
        if (!$user) {
            return $this->responseError('Unauthorized.', 401);
        }

        $creator = User::findOrFail($creatorId);

        if ($creator->id === $user->id) {
            return $this->responseError('You cannot tip yourself.', 400);
        }

        // Verify creator meets Level 5 (Tips & Gifts Monetization)
        if (!$creator->hasMonetizationLevel(5)) {
            return $this->responseError('This creator is not currently authorized to receive tips or gifts (Level 5 requirements not met).', 403);
        }

        $amount = (float)$request->input('amount');
        if ($amount <= 0) {
            return $this->responseError('Tip amount must be positive.', 400);
        }

        // Ensure user has a wallet
        $userWallet = $user->wallet;
        if (!$userWallet) {
            $userWallet = $user->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        if (!$userWallet->balance->canAfford($amount)) {
            return $this->responseError('Insufficient wallet balance to tip. Please top up your wallet.', 400);
        }

        $creatorWallet = $creator->wallet;
        if (!$creatorWallet) {
            $creatorWallet = $creator->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        // Deduct from fan wallet
        $walletService = new WalletService();
        $walletService->setUserData($user);
        $walletService->subtractWalletBalance($amount);
        $walletService->addWalletTransaction([
            'amount' => $amount,
            'commission' => 0,
            'currency' => $userWallet->currency,
            'transaction_type' => TransactionType::PAYMENT,
            'is_internal' => true,
            'direction' => TransactionDirection::OUTGOING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => ['creator_id' => $creator->id, 'description' => 'Tipped @' . $creator->username]
        ]);

        // Credit to creator wallet
        $walletServiceCreator = new WalletService();
        $walletServiceCreator->setUserData($creator);
        $walletServiceCreator->addWalletBalance($amount);
        $walletServiceCreator->addWalletTransaction([
            'amount' => $amount,
            'commission' => 0,
            'currency' => $creatorWallet->currency,
            'transaction_type' => TransactionType::TRANSFER,
            'is_internal' => true,
            'direction' => TransactionDirection::INCOMING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => ['creator_id' => $creator->id, 'sender_id' => $user->id, 'description' => 'Tip received from @' . $user->username]
        ]);

        return $this->responseSuccess([
            'message' => 'Successfully sent a tip of $' . number_format($amount, 2) . ' to @' . $creator->username . '!',
            'tipped' => true,
            'new_balance' => (float)$user->fresh()->wallet->balance->getAmount()
        ]);
    }
}
