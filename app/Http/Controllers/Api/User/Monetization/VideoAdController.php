<?php

namespace App\Http\Controllers\Api\User\Monetization;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletService;
use App\Enums\Wallet\TransactionType;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionDirection;
use App\Traits\Http\Api\SupportsApiResponses;

class VideoAdController extends Controller
{
    use SupportsApiResponses;

    /**
     * Serve a simulated premium video ad (pre, mid, or post-roll).
     */
    public function serveAd(Request $request)
    {
        $adType = $request->query('type', 'pre-roll'); // pre, mid, post
        
        // Curated list of mock video ads
        $adsPool = [
            [
                'id' => 1,
                'advertiser' => 'Apple',
                'title' => 'Vision Pro - Erase the boundaries',
                'video_url' => 'https://assets.mixkit.co/videos/preview/mixkit-futuristic-subway-station-with-neon-lights-43024-large.mp4', // beautiful high quality stock mp4
                'duration' => 15,
                'skip_seconds' => 5,
                'click_url' => 'https://apple.com/vision-pro',
            ],
            [
                'id' => 2,
                'advertiser' => 'Demure Brand',
                'title' => 'Demure - Elegance in every frame',
                'video_url' => 'https://assets.mixkit.co/videos/preview/mixkit-texture-of-gold-glitter-shining-in-the-dark-42289-large.mp4',
                'duration' => 10,
                'skip_seconds' => 0, // unskippable short ad
                'click_url' => 'https://demure.com',
            ],
            [
                'id' => 3,
                'advertiser' => 'Nike',
                'title' => 'Just Do It - Running the Future',
                'video_url' => 'https://assets.mixkit.co/videos/preview/mixkit-athlete-running-on-a-track-40156-large.mp4',
                'duration' => 20,
                'skip_seconds' => 5,
                'click_url' => 'https://nike.com',
            ]
        ];

        // Randomly pick one ad
        $ad = $adsPool[array_rand($adsPool)];
        $ad['ad_type'] = $adType;

        // Dynamic VAST configuration integration
        $vastTagUrl = config('ads.vast_tag_url', '');
        $domainVerification = config('ads.domain_verification_html', '');

        return $this->responseSuccess([
            'ad' => $ad,
            'vast_tag_url' => $vastTagUrl,
            'domain_verification_html' => $domainVerification
        ]);
    }

    /**
     * Record an ad view and credit CPM-based revenue to the creator.
     */
    public function recordView(Request $request)
    {
        $request->validate([
            'post_id' => 'required|exists:posts,id',
            'ad_id' => 'required',
            'watched_seconds' => 'required|integer',
        ]);

        $post = Post::findOrFail($request->input('post_id'));
        $creator = $post->user;

        // Verify if creator can receive ad monetization
        if (!$post->is_video_monetized) {
            return $this->responseSuccess([
                'message' => 'Ad viewed, but post is not set up for video ad monetization.',
                'credited' => false,
                'revenue' => 0
            ]);
        }

        // Platform CPM rate is $15.00 CPM ($0.015 per view)
        $cpmRate = 15.00;
        $earnedRevenue = $cpmRate / 1000.0;

        // Ensure creator has a wallet
        $creatorWallet = $creator->wallet;
        if (!$creatorWallet) {
            $creatorWallet = $creator->wallet()->create([
                'balance' => 0,
                'wallet_number' => 'W-' . mt_rand(100000, 999999),
                'currency' => config('app.default_currency', 'USD'),
            ]);
        }

        // Credit creator wallet using WalletService
        $walletService = new WalletService();
        $walletService->setUserData($creator);
        $walletService->addWalletBalance($earnedRevenue);
        $walletService->addWalletTransaction([
            'amount' => $earnedRevenue,
            'commission' => 0,
            'currency' => $creatorWallet->currency,
            'transaction_type' => TransactionType::ADVERTISING,
            'is_internal' => true,
            'direction' => TransactionDirection::INCOMING,
            'status' => TransactionStatus::COMPLETED,
            'metadata' => [
                'post_id' => $post->id,
                'ad_id' => $request->input('ad_id'),
                'watched_seconds' => $request->input('watched_seconds'),
                'description' => 'Video ad view revenue (CPM) on post #' . $post->id
            ]
        ]);

        return $this->responseSuccess([
            'message' => 'Ad view processed. Creator wallet credited!',
            'credited' => true,
            'revenue_earned' => $earnedRevenue,
            'creator_name' => $creator->username
        ]);
    }
}
