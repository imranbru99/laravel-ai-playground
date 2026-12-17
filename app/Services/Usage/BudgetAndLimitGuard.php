<?php

namespace App\Services\Usage;

use App\Enums\KeySource;
use App\Enums\UserRole;
use App\Exceptions\BudgetExceededException;
use App\Exceptions\RateLimitExceededException;
use App\Models\BudgetBucket;
use App\Models\Run;
use App\Models\User;
use App\Notifications\BudgetCapReachedNotification;
use App\Services\Settings\SettingsStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

class BudgetAndLimitGuard
{
    public function __construct(
        private readonly SettingsStore $settings,
    ) {}

    public function hashIp(?string $ipAddress): ?string
    {
        if ($ipAddress === null || trim($ipAddress) === '') {
            return null;
        }

        return hash_hmac('sha256', trim($ipAddress), (string) config('app.key'));
    }

    /**
     * Check per-user and per-IP rate limits plus daily run limits.
     */
    public function checkRateAndDailyLimits(?User $user, ?string $ipAddress, bool $isGuestDemo = false): void
    {
        $perMinute = max(1, $this->settings->getInt('rate_limit_per_minute', 20));

        if ($user instanceof User) {
            $userRateKey = "runs:rate:user:{$user->id}";

            if (RateLimiter::tooManyAttempts($userRateKey, $perMinute)) {
                $seconds = RateLimiter::availableIn($userRateKey);
                throw new RateLimitExceededException("Rate limit exceeded. Try again in {$seconds} seconds.");
            }

            RateLimiter::hit($userRateKey, 60);

            $dailyLimit = $user->daily_run_limit ?? $this->settings->getInt('default_daily_run_limit', 100);

            if ($dailyLimit > 0) {
                $runsToday = Run::query()
                    ->where('user_id', $user->id)
                    ->where('created_at', '>=', now()->startOfDay())
                    ->count();

                if ($runsToday >= $dailyLimit) {
                    throw new RateLimitExceededException("You have reached your daily limit of {$dailyLimit} runs.");
                }
            }
        }

        $ipHash = $this->hashIp($ipAddress);

        if ($ipHash !== null) {
            $ipRateKey = "runs:rate:ip:{$ipHash}";
            $ipPerMinute = $isGuestDemo ? min(6, $perMinute) : ($perMinute * 2);

            if (RateLimiter::tooManyAttempts($ipRateKey, $ipPerMinute)) {
                $seconds = RateLimiter::availableIn($ipRateKey);
                throw new RateLimitExceededException("Too many requests from this IP. Try again in {$seconds} seconds.");
            }

            RateLimiter::hit($ipRateKey, 60);

            if ($isGuestDemo) {
                $demoDailyLimit = max(1, $this->settings->getInt('demo_runs_per_ip_per_day', 5));
                $demoRunsToday = Run::query()
                    ->whereNull('user_id')
                    ->where('ip_hash', $ipHash)
                    ->where('created_at', '>=', now()->startOfDay())
                    ->count();

                if ($demoRunsToday >= $demoDailyLimit) {
                    throw new RateLimitExceededException("You have reached the guest demo limit ({$demoDailyLimit} runs/day). Create a free account to continue with your own API key.");
                }
            }
        }
    }

    /**
     * Acquire a concurrent stream slot for a user (prevents exhausting PHP-FPM workers).
     */
    public function acquireStreamSlot(?User $user): ?string
    {
        if (! $user instanceof User) {
            return null;
        }

        $maxConcurrent = max(1, $this->settings->getInt('max_concurrent_streams_per_user', 3));
        $key = "runs:concurrent:user:{$user->id}";

        $lock = Cache::lock("lock:{$key}", 5);

        if (! $lock->get()) {
            throw new RateLimitExceededException('Too many concurrent streams. Please wait for an active stream to finish.');
        }

        try {
            $active = (int) Cache::get($key, 0);

            if ($active >= $maxConcurrent) {
                throw new RateLimitExceededException("Maximum of {$maxConcurrent} concurrent streams reached. Stop or wait for an active stream to finish.");
            }

            Cache::put($key, $active + 1, 300);

            return $key;
        } finally {
            $lock->release();
        }
    }

    public function releaseStreamSlot(?string $slotKey): void
    {
        if ($slotKey === null) {
            return;
        }

        $lock = Cache::lock("lock:{$slotKey}", 5);

        if ($lock->get()) {
            try {
                $active = (int) Cache::get($slotKey, 0);
                Cache::put($slotKey, max(0, $active - 1), 300);
            } finally {
                $lock->release();
            }
        }
    }

    /**
     * Atomically reserve estimated max cost before calling a provider with a platform/demo key.
     * Guarantees parallel requests cannot exceed daily or monthly platform budget caps.
     *
     * @return array{daily_key: string, monthly_key: string, reserved_usd: string}|null
     */
    public function reservePlatformBudget(KeySource $keySource, string $estimatedMaxCostUsd): ?array
    {
        if ($keySource === KeySource::User) {
            return null;
        }

        $dailyCap = $this->normalizeDecimal($this->settings->getString('daily_budget_usd', '5.00'));
        $monthlyCap = $this->normalizeDecimal($this->settings->getString('monthly_budget_usd', '50.00'));
        $estimated = $this->normalizeDecimal($estimatedMaxCostUsd);

        $dailyKey = 'daily:'.now()->format('Y-m-d');
        $monthlyKey = 'monthly:'.now()->format('Y-m');

        $alertToSend = null;

        try {
            DB::transaction(function () use ($dailyKey, $monthlyKey, $dailyCap, $monthlyCap, $estimated, &$alertToSend): void {
                $dailyBucket = $this->lockOrCreateBucket($dailyKey);
                $monthlyBucket = $this->lockOrCreateBucket($monthlyKey);

                $dailyProjected = bcadd(bcadd((string) $dailyBucket->spent_usd, (string) $dailyBucket->reserved_usd, 8), $estimated, 8);
                if (bccomp($dailyProjected, $dailyCap, 8) === 1) {
                    if ($dailyBucket->cap_alerted_at === null) {
                        $alertToSend = [
                            'bucket_id' => $dailyBucket->id,
                            'period' => 'daily',
                            'cap' => $dailyCap,
                            'current' => bcadd((string) $dailyBucket->spent_usd, (string) $dailyBucket->reserved_usd, 4),
                        ];
                    }

                    throw new BudgetExceededException('The platform daily AI budget cap has been reached. Please add your own API key to continue.');
                }

                $monthlyProjected = bcadd(bcadd((string) $monthlyBucket->spent_usd, (string) $monthlyBucket->reserved_usd, 8), $estimated, 8);
                if (bccomp($monthlyProjected, $monthlyCap, 8) === 1) {
                    if ($monthlyBucket->cap_alerted_at === null) {
                        $alertToSend = [
                            'bucket_id' => $monthlyBucket->id,
                            'period' => 'monthly',
                            'cap' => $monthlyCap,
                            'current' => bcadd((string) $monthlyBucket->spent_usd, (string) $monthlyBucket->reserved_usd, 4),
                        ];
                    }

                    throw new BudgetExceededException('The platform monthly AI budget cap has been reached. Please add your own API key to continue.');
                }

                $dailyBucket->forceFill([
                    'reserved_usd' => bcadd((string) $dailyBucket->reserved_usd, $estimated, 8),
                ])->save();

                $monthlyBucket->forceFill([
                    'reserved_usd' => bcadd((string) $monthlyBucket->reserved_usd, $estimated, 8),
                ])->save();
            });
        } catch (BudgetExceededException $exception) {
            if ($alertToSend !== null) {
                $marked = BudgetBucket::query()
                    ->whereKey($alertToSend['bucket_id'])
                    ->whereNull('cap_alerted_at')
                    ->update(['cap_alerted_at' => now()]);

                if ($marked > 0) {
                    $this->notifyAdminsOfCap($alertToSend['period'], $alertToSend['cap'], $alertToSend['current']);
                }
            }

            throw $exception;
        }

        return [
            'daily_key' => $dailyKey,
            'monthly_key' => $monthlyKey,
            'reserved_usd' => $estimated,
        ];
    }

    /**
     * Settle a previously reserved platform budget amount after the provider call completes or fails.
     *
     * @param  array{daily_key: string, monthly_key: string, reserved_usd: string}|null  $reservation
     */
    public function settlePlatformBudget(?array $reservation, ?string $actualCostUsd): void
    {
        if ($reservation === null) {
            return;
        }

        $reserved = $this->normalizeDecimal($reservation['reserved_usd']);
        $actual = $this->normalizeDecimal($actualCostUsd ?? '0');

        DB::transaction(function () use ($reservation, $reserved, $actual): void {
            foreach ([$reservation['daily_key'], $reservation['monthly_key']] as $periodKey) {
                $bucket = $this->lockOrCreateBucket($periodKey);

                $newReserved = bcsub((string) $bucket->reserved_usd, $reserved, 8);
                if (bccomp($newReserved, '0', 8) === -1) {
                    $newReserved = '0.00000000';
                }

                $newSpent = bcadd((string) $bucket->spent_usd, $actual, 8);

                $bucket->forceFill([
                    'reserved_usd' => $newReserved,
                    'spent_usd' => $newSpent,
                ])->save();
            }
        });
    }

    private function lockOrCreateBucket(string $periodKey): BudgetBucket
    {
        $bucket = BudgetBucket::query()->where('period_key', $periodKey)->lockForUpdate()->first();

        if ($bucket instanceof BudgetBucket) {
            return $bucket;
        }

        BudgetBucket::query()->insertOrIgnore([
            'period_key' => $periodKey,
            'reserved_usd' => '0.00000000',
            'spent_usd' => '0.00000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return BudgetBucket::query()->where('period_key', $periodKey)->lockForUpdate()->firstOrFail();
    }

    private function notifyAdminsOfCap(string $periodLabel, string $capUsd, string $currentUsd): void
    {
        $admins = User::query()->where('role', UserRole::Admin->value)->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new BudgetCapReachedNotification($periodLabel, $capUsd, $currentUsd));
        }
    }

    private function normalizeDecimal(string $value): string
    {
        $trimmed = trim($value);

        if ($trimmed === '' || ! is_numeric($trimmed)) {
            return '0.00000000';
        }

        return number_format((float) $trimmed, 8, '.', '');
    }
}
