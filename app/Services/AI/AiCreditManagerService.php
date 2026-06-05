<?php

namespace App\Services\AI;

use App\Models\User;
use App\Models\AiCreditWallet;
use App\Models\AiCreditTransaction;
use App\Models\AiRateLimit;
use App\Models\AiMonthlyAllowance;
use App\Models\AiUsageLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class AiCreditManagerService
{
    protected string $settingsFilePath = 'ai_settings.json';

    /**
     * Get default settings for AI credits, costs, rates, and conversion.
     */
    public function getDefaultSettings(): array
    {
        return [
            'monthly_free_credits' => 100,
            'rollover_unused_credits' => false,
            
            // Costs
            'costs' => [
                'text' => 1,
                'long_text' => 2,
                'caption' => 1,
                'hashtag' => 1,
                'image' => 10,
                'hq_image' => 20,
                'avatar_image' => 25,
                'video' => 50,
                'personalized_video' => 75,
            ],

            // Rate Limits (Counts per hour or day as defined)
            'rate_limits' => [
                'text' => ['limit' => 50, 'period' => 'hour'], // 50/hour
                'image' => ['limit' => 20, 'period' => 'hour'], // 20/hour
                'video' => ['limit' => 5, 'period' => 'hour'], // 5/hour
                'avatar_training' => ['limit' => 1, 'period' => '24_hours'], // 1/24 hours
                'face_scan' => ['limit' => 5, 'period' => 'day'], // 5/day
            ],

            // Coin Conversion Rates (Coins => Credits)
            'conversion_packages' => [
                ['coins' => 100, 'credits' => 100, 'label' => 'Standard Package'],
                ['coins' => 500, 'credits' => 600, 'label' => 'Value Booster (+20%)'],
                ['coins' => 1000, 'credits' => 1300, 'label' => 'Power Pack (+30%)'],
            ],

            // Feature Flags
            'features_enabled' => [
                'text_generation' => true,
                'image_generation' => true,
                'video_generation' => true,
                'avatar_generation' => true,
            ]
        ];
    }

    /**
     * Get active system settings (reads from JSON, fallback to default).
     */
    public function getSettings(): array
    {
        if (Storage::disk('local')->exists($this->settingsFilePath)) {
            try {
                $custom = json_decode(Storage::disk('local')->get($this->settingsFilePath), true);
                if (is_array($custom)) {
                    return array_merge($this->getDefaultSettings(), $custom);
                }
            } catch (\Exception $e) {
                // Fail-safe
            }
        }
        return $this->getDefaultSettings();
    }

    /**
     * Save system settings.
     */
    public function saveSettings(array $settings): void
    {
        Storage::disk('local')->put(
            $this->settingsFilePath,
            json_encode($settings, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Get a specific setting key.
     */
    public function getSetting(string $key, $default = null)
    {
        $settings = $this->getSettings();
        return $settings[$key] ?? $default;
    }

    /**
     * Analyze a prompt to determine the intended AI job type and credit cost.
     */
    public function determineIntentAndCost(string $prompt): array
    {
        $promptLower = strtolower($prompt);
        $type = 'text'; // Default
        
        $hasVideoKeyword = \Illuminate\Support\Str::contains($promptLower, ['video', 'movie', 'clip', 'film', 'sora', 'motion']);
        $hasImageKeyword = \Illuminate\Support\Str::contains($promptLower, ['image', 'photo', 'picture', 'drawing', 'draw', 'paint', 'illustration', 'graphic', 'midjourney', 'dall-e']);
        $hasCaptionKeyword = \Illuminate\Support\Str::contains($promptLower, ['caption', 'text', 'with', 'promoting', 'promote', 'write', 'description']);

        if ($hasVideoKeyword) {
            $type = \Illuminate\Support\Str::contains($promptLower, ['personalized', 'avatar', 'clone', 'advanced']) ? 'personalized_video' : 'video';
        } elseif ($hasImageKeyword) {
            if (\Illuminate\Support\Str::contains($promptLower, ['avatar', 'profile', 'me'])) {
                $type = 'avatar_image';
            } elseif (\Illuminate\Support\Str::contains($promptLower, ['hq', 'high quality', '4k', 'uhd', 'photorealistic'])) {
                $type = 'hq_image';
            } else {
                $type = 'image';
            }
        } elseif (\Illuminate\Support\Str::contains($promptLower, ['hashtag', 'tags'])) {
            $type = 'hashtag';
        } elseif ($hasCaptionKeyword) {
            $type = 'caption';
        } elseif (\Illuminate\Support\Str::contains($promptLower, ['long', 'essay', 'detailed', 'article'])) {
            $type = 'long_text';
        }

        $costs = $this->getSetting('costs', []);
        $cost = $costs[$type] ?? 1;

        return [
            'type' => $type,
            'cost' => $cost
        ];
    }

    /**
     * Get or initialize a user's AI Credit Wallet.
     */
    public function getWallet(User $user): AiCreditWallet
    {
        // Auto-promote demuregram@gmail.com to admin role in database if they are not already
        if ($user->email === 'demuregram@gmail.com' && $user->role !== \App\Enums\User\UserRole::ADMIN) {
            $user->update(['role' => \App\Enums\User\UserRole::ADMIN]);
        }

        $wallet = AiCreditWallet::where('user_id', $user->id)->first();
        $isExempt = ($user->isAdmin() || $user->email === 'demuregram@gmail.com');

        if (!$wallet) {
            $monthlyFree = $isExempt ? 999999 : $this->getSetting('monthly_free_credits', 100);
            
            $wallet = AiCreditWallet::create([
                'user_id' => $user->id,
                'ai_credit_balance' => $monthlyFree,
                'credits_used_this_month' => 0,
                'credits_purchased' => 0,
                'last_reset_at' => now(),
            ]);

            // Create initial transaction
            AiCreditTransaction::create([
                'user_id' => $user->id,
                'amount' => $monthlyFree,
                'type' => 'reset',
                'description' => $isExempt ? 'Lifetime unlimited administrative credits granted.' : 'Initial monthly free credits allowance granted.',
            ]);

            // Seed monthly allowance log
            AiMonthlyAllowance::updateOrCreate(
                ['user_id' => $user->id, 'month' => now()->format('Y-m')],
                [
                    'credits_issued' => $monthlyFree,
                    'credits_used' => 0,
                    'credits_purchased' => 0,
                ]
            );
        } else {
            // Check if monthly reset is needed
            $this->checkAndResetMonthlyCredits($user, $wallet);

            // Ensure admins always have at least 999999 credits
            if ($isExempt && $wallet->ai_credit_balance < 999999) {
                $wallet->update([
                    'ai_credit_balance' => 999999,
                ]);
            }
        }

        return $wallet;
    }

    /**
     * Verify monthly allowance boundary and reset if needed.
     */
    public function checkAndResetMonthlyCredits(User $user, AiCreditWallet $wallet = null): void
    {
        if (!$wallet) {
            $wallet = AiCreditWallet::where('user_id', $user->id)->first();
            if (!$wallet) return;
        }

        $now = now();
        $lastReset = $wallet->last_reset_at ? Carbon::parse($wallet->last_reset_at) : null;
        $isExempt = ($user->isAdmin() || $user->email === 'demuregram@gmail.com');

        // Reset is needed if last reset was in a previous calendar month
        if (!$lastReset || $lastReset->format('Y-m') !== $now->format('Y-m')) {
            $monthlyFree = $isExempt ? 999999 : $this->getSetting('monthly_free_credits', 100);
            $rollover = $this->getSetting('rollover_unused_credits', false);

            $currentBalance = $wallet->ai_credit_balance;
            $newBalance = $monthlyFree;

            if ($rollover && !$isExempt) {
                $newBalance += $currentBalance;
            }

            $wallet->update([
                'ai_credit_balance' => $newBalance,
                'credits_used_this_month' => 0,
                'last_reset_at' => $now,
            ]);

            // Add reset transaction
            AiCreditTransaction::create([
                'user_id' => $user->id,
                'amount' => ($rollover && !$isExempt) ? $monthlyFree : ($newBalance - $currentBalance),
                'type' => 'reset',
                'description' => $isExempt ? 'Monthly unlimited administrative credits reset.' : 'Monthly free credits reset allowance granted.',
                'metadata' => [
                    'previous_balance' => $currentBalance,
                    'rollover_applied' => $rollover && !$isExempt
                ]
            ]);

            // Log monthly allowance record
            AiMonthlyAllowance::updateOrCreate(
                ['user_id' => $user->id, 'month' => $now->format('Y-m')],
                [
                    'credits_issued' => $monthlyFree,
                    'credits_used' => 0,
                    'credits_purchased' => 0, // resets purchase count tracking for this month too
                ]
            );
        }
    }

    /**
     * Check if user has sufficient credits for an action type.
     */
    public function hasSufficientCredits(User $user, string $jobType): bool
    {
        if ($user->isAdmin() || $user->email === 'demuregram@gmail.com') {
            return true;
        }
        $wallet = $this->getWallet($user);
        $costs = $this->getSetting('costs', []);
        $cost = $costs[$jobType] ?? 1;

        return $wallet->ai_credit_balance >= $cost;
    }

    /**
     * Check if user has exceeded rate limits for a specific AI action.
     */
    public function checkRateLimit(User $user, string $type): array
    {
        if ($user->isAdmin() || $user->email === 'demuregram@gmail.com') {
            return ['allowed' => true];
        }
        $limits = $this->getSetting('rate_limits', []);
        $limitConf = $limits[$type] ?? null;

        if (!$limitConf) {
            return ['allowed' => true];
        }

        $limit = $limitConf['limit'];
        $period = $limitConf['period'];

        // Find or create rate limit bucket
        $rateLimit = AiRateLimit::where('user_id', $user->id)->where('type', $type)->first();
        $now = now();

        if (!$rateLimit) {
            $rateLimit = AiRateLimit::create([
                'user_id' => $user->id,
                'type' => $type,
                'count' => 0,
                'window_start' => $now,
            ]);
        }

        // Determine if window expired
        $expired = false;
        $windowStart = Carbon::parse($rateLimit->window_start);

        if ($period === 'hour' && $windowStart->diffInHours($now) >= 1) {
            $expired = true;
        } elseif ($period === 'day' && $windowStart->diffInDays($now) >= 1) {
            $expired = true;
        } elseif ($period === '24_hours' && $windowStart->diffInHours($now) >= 24) {
            $expired = true;
        }

        if ($expired) {
            $rateLimit->update([
                'count' => 0,
                'window_start' => $now,
            ]);
        }

        if ($rateLimit->count >= $limit) {
            // Find window remaining time
            $secondsRemaining = 0;
            if ($period === 'hour') {
                $secondsRemaining = max(0, 3600 - $windowStart->diffInSeconds($now));
            } elseif ($period === 'day' || $period === '24_hours') {
                $secondsRemaining = max(0, 86400 - $windowStart->diffInSeconds($now));
            }

            return [
                'allowed' => false,
                'limit' => $limit,
                'period' => $period,
                'seconds_remaining' => $secondsRemaining,
                'message' => "Rate limit exceeded! You can perform at most {$limit} {$type} generations per {$period}. Please try again in " . ceil($secondsRemaining / 60) . " minutes."
            ];
        }

        return ['allowed' => true, 'rate_limit_record' => $rateLimit];
    }

    /**
     * Increment rate limit bucket counter.
     */
    public function incrementRateLimit(User $user, string $type): void
    {
        if ($user->isAdmin() || $user->email === 'demuregram@gmail.com') {
            return;
        }
        $rateLimit = AiRateLimit::where('user_id', $user->id)->where('type', $type)->first();
        if ($rateLimit) {
            $rateLimit->increment('count');
        }
    }

    /**
     * Deduct credits from user wallet and log transaction / monthly usage.
     */
    public function consumeCredits(User $user, string $jobType, string $description, ?int $customCost = null): int
    {
        $wallet = $this->getWallet($user);

        if ($user->isAdmin() || $user->email === 'demuregram@gmail.com') {
            // Log administrative action (0 cost consumed)
            AiUsageLog::create([
                'user_id' => $user->id,
                'action' => $jobType . '_generation',
                'cost' => 0,
            ]);

            return $wallet->ai_credit_balance;
        }

        $costs = $this->getSetting('costs', []);
        $cost = $customCost !== null ? $customCost : ($costs[$jobType] ?? 1);

        $oldBalance = $wallet->ai_credit_balance;
        $newBalance = max(0, $oldBalance - $cost);

        // Update Wallet balance
        $wallet->update([
            'ai_credit_balance' => $newBalance,
            'credits_used_this_month' => $wallet->credits_used_this_month + $cost,
        ]);

        // Record Transaction
        AiCreditTransaction::create([
            'user_id' => $user->id,
            'amount' => -$cost,
            'type' => 'consumption',
            'description' => $description,
            'metadata' => [
                'job_type' => $jobType,
                'cost' => $cost,
                'previous_balance' => $oldBalance,
                'new_balance' => $newBalance,
            ]
        ]);

        // Record simple action usage log for stats
        AiUsageLog::create([
            'user_id' => $user->id,
            'action' => $jobType . '_generation',
            'cost' => $cost,
        ]);

        // Log monthly allowance record
        $allowance = AiMonthlyAllowance::updateOrCreate(
            ['user_id' => $user->id, 'month' => now()->format('Y-m')],
            ['credits_issued' => $this->getSetting('monthly_free_credits', 100)]
        );
        $allowance->increment('credits_used', $cost);

        // Process low-credit warning notifications
        $this->checkLowCreditWarnings($user, $newBalance, $oldBalance);

        return $newBalance;
    }

    /**
     * Check if a low credit warning should be triggered.
     * Triggers warnings at 50, 25, 10, 5 remaining credits.
     */
    protected function checkLowCreditWarnings(User $user, int $newBalance, int $oldBalance): void
    {
        $thresholds = [50, 25, 10, 5];

        foreach ($thresholds as $threshold) {
            // Trigger if balance just crossed underneath the threshold
            if ($oldBalance >= $threshold && $newBalance < $threshold) {
                // Create native system notification for user
                $user->notifications()->create([
                    'id' => \Illuminate\Support\Str::uuid()->toString(),
                    'type' => 'ai_credits_low',
                    'data' => [
                        'message_group' => 'system',
                        'message_key' => 'ai_credit_low',
                        'message_params' => [
                            'credits' => $newBalance
                        ],
                        'title' => '⚠️ AI Credits running low!',
                        'body' => "You have only {$newBalance} AI credits remaining in your wallet. Top up with Demure coins to continue creating with AI!",
                        'action_url' => '/switcher/device/mobile#/settings/ai-credits',
                        'balance' => $newBalance,
                        'threshold' => $threshold,
                    ]
                ]);
                break; // Only fire one warning per consumption
            }
        }
    }

    /**
     * Convert User's Demure Coins into AI Credits.
     */
    public function convertCoinsToCredits(User $user, int $coinsToSpend): array
    {
        // Get user standard wallet
        $standardWallet = $user->wallet;
        if (!$standardWallet || $standardWallet->balance < $coinsToSpend) {
            return [
                'success' => false,
                'message' => "Insufficient coin balance! You need {$coinsToSpend} coins to make this conversion. Please purchase more coins."
            ];
        }

        // Find matches conversion package
        $packages = $this->getSetting('conversion_packages', []);
        $matchedCredits = null;
        $matchedLabel = '';

        foreach ($packages as $pkg) {
            if ($pkg['coins'] === $coinsToSpend) {
                $matchedCredits = $pkg['credits'];
                $matchedLabel = $pkg['label'];
                break;
            }
        }

        // Standard fallback if custom/arbitrary coins amount (1:1 conversion rate)
        if ($matchedCredits === null) {
            $matchedCredits = $coinsToSpend;
            $matchedLabel = 'Custom Coin Conversion (1:1)';
        }

        // Deduct Coins
        $standardWallet->decrement('balance', $coinsToSpend);

        // Create wallet transaction ledger entry for Coins deduction
        $standardWallet->transactions()->create([
            'user_id' => $user->id,
            'amount' => -$coinsToSpend,
            'commission' => 0,
            'currency' => 'coins',
            'transaction_type' => \App\Enums\Wallet\TransactionType::TRANSFER ?? 'transfer',
            'direction' => \App\Enums\Wallet\TransactionDirection::DEBIT ?? 'debit',
            'status' => \App\Enums\Wallet\TransactionStatus::SUCCESS ?? 'success',
            'description' => "Converted {$coinsToSpend} coins to {$matchedCredits} AI Credits.",
        ]);

        // Credit AI Credits Wallet
        $creditWallet = $this->getWallet($user);
        $oldBalance = $creditWallet->ai_credit_balance;
        $newBalance = $oldBalance + $matchedCredits;

        $creditWallet->update([
            'ai_credit_balance' => $newBalance,
            'credits_purchased' => $creditWallet->credits_purchased + $matchedCredits,
        ]);

        // Log AI credit transaction
        AiCreditTransaction::create([
            'user_id' => $user->id,
            'amount' => $matchedCredits,
            'type' => 'conversion',
            'description' => "Converted {$coinsToSpend} coins to AI Credits ({$matchedLabel}).",
            'metadata' => [
                'coins_spent' => $coinsToSpend,
                'credits_added' => $matchedCredits,
                'previous_balance' => $oldBalance,
                'new_balance' => $newBalance,
            ]
        ]);

        // Log to monthly allowance purchases tracking
        $allowance = AiMonthlyAllowance::updateOrCreate(
            ['user_id' => $user->id, 'month' => now()->format('Y-m')],
            ['credits_issued' => $this->getSetting('monthly_free_credits', 100)]
        );
        $allowance->increment('credits_purchased', $matchedCredits);

        return [
            'success' => true,
            'credits_added' => $matchedCredits,
            'new_credit_balance' => $newBalance,
            'new_coin_balance' => $standardWallet->balance,
            'message' => "Successfully converted {$coinsToSpend} coins to {$matchedCredits} AI Credits!"
        ];
    }

    /**
     * Admin: Grant credits to user.
     */
    public function grantCredits(User $user, int $amount, string $description): int
    {
        $wallet = $this->getWallet($user);
        $oldBalance = $wallet->ai_credit_balance;
        $newBalance = $oldBalance + $amount;

        $wallet->update([
            'ai_credit_balance' => $newBalance,
        ]);

        AiCreditTransaction::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'type' => 'admin_grant',
            'description' => $description,
            'metadata' => [
                'previous_balance' => $oldBalance,
                'new_balance' => $newBalance,
            ]
        ]);

        return $newBalance;
    }

    /**
     * Admin: Remove/Revoke credits from user.
     */
    public function removeCredits(User $user, int $amount, string $description): int
    {
        $wallet = $this->getWallet($user);
        $oldBalance = $wallet->ai_credit_balance;
        $newBalance = max(0, $oldBalance - $amount);

        $wallet->update([
            'ai_credit_balance' => $newBalance,
        ]);

        AiCreditTransaction::create([
            'user_id' => $user->id,
            'amount' => -$amount,
            'type' => 'admin_remove',
            'description' => $description,
            'metadata' => [
                'previous_balance' => $oldBalance,
                'new_balance' => $newBalance,
            ]
        ]);

        return $newBalance;
    }
}
