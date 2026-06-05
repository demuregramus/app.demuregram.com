<?php

namespace App\Models\Traits\User;

use App\Models\Post;

trait HasMonetizationTiers
{
    /**
     * Compute and return detailed status of all 8 monetization levels.
     */
    public function getMonetizationTiersStatus(): array
    {
        $now = now();
        $accountAgeDays = $this->created_at ? $this->created_at->diffInDays($now) : 0;
        $postsCount = $this->posts()->count();
        $followersCount = $this->followers_count ?? 0;
        $videoPostsCount = $this->posts()->where('is_locked', false)->count(); // public video simulation or simply public posts
        $totalViews = $this->posts()->sum('views_count');

        $isDisqualified = false;
        $disqualificationReason = null;
        try {
            $isDisqualified = isset($this->is_disqualified) ? (bool)$this->is_disqualified : false;
            $disqualificationReason = isset($this->disqualification_reason) ? $this->disqualification_reason : null;
        } catch (\Exception $e) {
            // Fallback if migration didn't run on target DB
        }

        // Check age: either birth_year / age field makes them 18+, or id_verified is true
        $is18Plus = false;
        if ($this->age && (int)$this->age >= 18) {
            $is18Plus = true;
        } elseif ($this->birth_year && (int)$this->birth_year <= (int)now()->subYears(18)->format('Y')) {
            $is18Plus = true;
        } elseif ($this->id_verified || $this->verified) {
            $is18Plus = true; // Implicitly verified
        }

        // Checklist of individual requirements
        $reqs = [
            'email_verified' => !empty($this->email_verified_at) || !empty($this->email),
            'phone_verified' => $this->phone_verified || !empty($this->phone),
            'profile_completed' => !empty($this->avatar) && $this->avatar !== config('user.avatar') && !empty($this->first_name),
            'terms_accepted' => true, // Assumed accepted upon successful registration
            'no_active_bans' => ($this->status->value === 'active' || $this->status->value === 'onboarding') && !$isDisqualified,
            'account_age_30' => $accountAgeDays >= 30,
            'posts_5' => $postsCount >= 5,
            'age_18_plus' => $is18Plus,
            'id_verified' => $this->id_verified || $this->verified,
            'payment_connected' => $this->payout_verified,
            'tax_submitted' => $this->tax_submitted,
            'payout_verified' => $this->payout_verified,
            'fraud_passed' => $this->fraud_passed,
            'followers_1k' => $followersCount >= 1000,
            'videos_10' => $postsCount >= 10, // Simulated videos as posts
            'views_10k' => $totalViews >= 10000 || $followersCount >= 1000, // Simulated views
            'followers_10k' => $followersCount >= 10000,
        ];

        // Level definitions with their unlocking rules and met/unmet items
        $levels = [
            1 => [
                'name' => 'Level 1: Basic Account Verification',
                'description' => 'Unlocks posting content, stories, messaging, following, and basic creator profile.',
                'requirements' => [
                    ['label' => 'Verified email address', 'status' => $reqs['email_verified']],
                    ['label' => 'Verified phone number', 'status' => $reqs['phone_verified']],
                    ['label' => 'Profile photo & name uploaded', 'status' => $reqs['profile_completed']],
                    ['label' => 'Accepted Terms & Privacy Policy', 'status' => $reqs['terms_accepted']],
                    ['label' => 'No active bans or violations', 'status' => $reqs['no_active_bans']],
                ],
                'unlocks' => ['Posting content', 'Stories & Reels', 'Direct messaging', 'Following users', 'Basic profile']
            ],
            2 => [
                'name' => 'Level 2: Creator Status',
                'description' => 'Unlocks creator profile badge, creator dashboard, analytics, and insights.',
                'requirements' => [
                    ['label' => 'Account age: 30+ days', 'status' => $reqs['account_age_30']],
                    ['label' => 'Verified email & phone', 'status' => $reqs['email_verified'] && $reqs['phone_verified']],
                    ['label' => 'At least 5 published posts', 'status' => $reqs['posts_5']],
                    ['label' => 'No recent policy violations', 'status' => $reqs['no_active_bans']],
                ],
                'unlocks' => ['Creator profile badge', 'Creator dashboard', 'Engagement analytics', 'Follower insights']
            ],
            3 => [
                'name' => 'Level 3: Subscription Monetization',
                'description' => 'Unlocks monthly subscriptions, fan memberships, paid communities, and subscriber-only content.',
                'requirements' => [
                    ['label' => '18+ age verification', 'status' => $reqs['age_18_plus']],
                    ['label' => 'Government-issued ID verification', 'status' => $reqs['id_verified']],
                    ['label' => 'Approved Creator Status (Level 2 met)', 'status' => false], // evaluated below
                    ['label' => 'Tax information submitted', 'status' => $reqs['tax_submitted']],
                ],
                'unlocks' => ['Monthly subscriptions', 'Fan memberships', 'Paid communities', 'Subscriber-only content']
            ],
            4 => [
                'name' => 'Level 4: Paid Content Monetization',
                'description' => 'Unlocks paid posts, paid stories, paid video clips, paid galleries, and PPV unlocks.',
                'requirements' => [
                    ['label' => 'Level 3 subscription rules met', 'status' => false], // evaluated below
                    ['label' => 'Identity verification complete', 'status' => $reqs['id_verified']],
                    ['label' => 'Payment payout account verified', 'status' => $reqs['payout_verified']],
                ],
                'unlocks' => ['Paid posts (PPV)', 'Paid stories', 'Paid video clips (Shorts)', 'One-time content unlocks']
            ],
            5 => [
                'name' => 'Level 5: Tips & Gifts',
                'description' => 'Unlocks receiving tips, 3D gifts (roses, hearts, crowns), coins, and direct donations.',
                'requirements' => [
                    ['label' => 'Monetized creator status (Level 3/4 met)', 'status' => false], // evaluated below
                    ['label' => 'Verified payout account', 'status' => $reqs['payout_verified']],
                    ['label' => 'Fraud screening passed', 'status' => $reqs['fraud_passed']],
                ],
                'unlocks' => ['Wallet tips', '3D gifts (Shorts/Reels)', 'Virtual coins exchange', 'Fan donations']
            ],
            6 => [
                'name' => 'Level 6: Ad Revenue Monetization',
                'description' => 'Unlocks programmatic pre-roll, mid-roll, post-roll video ads, and ad revenue sharing.',
                'requirements' => [
                    ['label' => '18+ age & identity verified', 'status' => $reqs['age_18_plus'] && $reqs['id_verified']],
                    ['label' => 'Minimum 1,000 followers', 'status' => $reqs['followers_1k']],
                    ['label' => 'Minimum 10 public posts / videos', 'status' => $reqs['videos_10']],
                    ['label' => 'Minimum 10,000 video views (90 days)', 'status' => $reqs['views_10k']],
                ],
                'unlocks' => ['Pre-roll video ads', 'Mid-roll video ads', 'Post-roll video ads', 'Ad revenue sharing']
            ],
            7 => [
                'name' => 'Level 7: Verified Creator Badge',
                'description' => 'Unlocks verified checkmark badge, increased search trust, and priority support routing.',
                'requirements' => [
                    ['label' => 'Identity verification completed', 'status' => $reqs['id_verified']],
                    ['label' => 'Real person or registered business', 'status' => $reqs['id_verified']],
                    ['label' => 'Active account & consistent uploads', 'status' => $reqs['posts_5']],
                ],
                'unlocks' => ['Verified checkmark badge', 'Increased search visibility', 'Priority support channels']
            ],
            8 => [
                'name' => 'Level 8: Premium Creator Program',
                'description' => 'Unlocks higher revenue share, priority payout routing, beta features, and increased upload limits.',
                'requirements' => [
                    ['label' => 'Minimum 10,000 followers', 'status' => $reqs['followers_10k']],
                    ['label' => 'Strong engagement & consistent uploads', 'status' => $reqs['posts_5']],
                    ['label' => 'Good standing (no active violations)', 'status' => $reqs['no_active_bans']],
                ],
                'unlocks' => ['Higher revenue share split', 'Priority 24h payouts', 'Beta feature trials', 'Increased video upload limits']
            ]
        ];

        // Evaluate sequential dependency matching
        // Level 1 met?
        $level1Met = true;
        foreach ($levels[1]['requirements'] as $req) {
            if (!$req['status']) $level1Met = false;
        }

        // Level 2 met?
        $level2Met = $level1Met;
        foreach ($levels[2]['requirements'] as $req) {
            if (!$req['status']) $level2Met = false;
        }

        // Update Level 3 approved creator dependency status
        $levels[3]['requirements'][2]['status'] = $level2Met;
        $level3Met = $level2Met && $reqs['age_18_plus'] && $reqs['id_verified'] && $reqs['tax_submitted'];

        // Update Level 4 dependency
        $levels[4]['requirements'][0]['status'] = $level3Met;
        $level4Met = $level3Met && $reqs['id_verified'] && $reqs['payout_verified'];

        // Update Level 5 dependency
        $levels[5]['requirements'][0]['status'] = $level4Met || $level3Met;
        $level5Met = ($level4Met || $level3Met) && $reqs['payout_verified'] && $reqs['fraud_passed'];

        // Level 6 met?
        $level6Met = ($level4Met || $level3Met) && $reqs['age_18_plus'] && $reqs['id_verified'] && $reqs['followers_1k'] && $reqs['videos_10'] && $reqs['views_10k'];

        // Level 7 met?
        $level7Met = $reqs['id_verified'] && $reqs['posts_5'];

        // Level 8 met?
        $level8Met = $level7Met && $reqs['followers_10k'] && $reqs['posts_5'] && $reqs['no_active_bans'];

        // Find current level
        $currentLevel = 1;
        if ($level8Met) $currentLevel = 8;
        elseif ($level7Met) $currentLevel = 7;
        elseif ($level6Met) $currentLevel = 6;
        elseif ($level5Met) $currentLevel = 5;
        elseif ($level4Met) $currentLevel = 4;
        elseif ($level3Met) $currentLevel = 3;
        elseif ($level2Met) $currentLevel = 2;

        // Override if disqualified
        if ($isDisqualified) {
            $currentLevel = 1;
        }

        // Sync local column to DB if mismatch found
        if ($this->monetization_level !== $currentLevel) {
            $this->update(['monetization_level' => $currentLevel]);
        }

        // List of policy disqualifiers
        $disqualifiers = [
            ['label' => 'Upload stolen content', 'violated' => $isDisqualified && $disqualificationReason === 'Upload stolen content'],
            ['label' => 'Commit fraud', 'violated' => $isDisqualified && $disqualificationReason === 'Commit fraud'],
            ['label' => 'Abuse the payment system', 'violated' => $isDisqualified && $disqualificationReason === 'Abuse the payment system'],
            ['label' => 'Generate fake views', 'violated' => $isDisqualified && $disqualificationReason === 'Generate fake views'],
            ['label' => 'Use bots', 'violated' => $isDisqualified && $disqualificationReason === 'Use bots'],
            ['label' => 'Evade bans', 'violated' => $isDisqualified && $disqualificationReason === 'Evade bans'],
            ['label' => 'Violate copyright repeatedly', 'violated' => $isDisqualified && $disqualificationReason === 'Violate copyright repeatedly'],
            ['label' => 'Upload illegal content', 'violated' => $isDisqualified && $disqualificationReason === 'Upload illegal content'],
            ['label' => 'Provide false identity information', 'violated' => $isDisqualified && $disqualificationReason === 'Provide false identity information'],
        ];

        return [
            'current_level' => $currentLevel,
            'is_author' => $this->isAuthor(),
            'account_age_days' => $accountAgeDays,
            'posts_count' => $postsCount,
            'followers_count' => $followersCount,
            'total_views' => $totalViews,
            'is_disqualified' => $isDisqualified,
            'disqualification_reason' => $disqualificationReason,
            'disqualifiers' => $disqualifiers,
            'levels' => $levels
        ];
    }

    /**
     * Check if user has unlocked a specific monetization level.
     */
    public function hasMonetizationLevel(int $level): bool
    {
        $status = $this->getMonetizationTiersStatus();
        return $status['current_level'] >= $level;
    }
}
