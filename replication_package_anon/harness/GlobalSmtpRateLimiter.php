<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;

/**
 * Global cross-process sliding-window rate limiter backed by Laravel atomic cache locks.
 * Ensures multiple concurrent tenant broadcasts share a single global SMTP quota (default: 2 req/1.0s).
 */
class GlobalSmtpRateLimiter
{
    public const LOCK_KEY = 'siladata:global_smtp_limiter:lock';
    public const STATE_KEY = 'siladata:global_smtp_limiter:slots';

    public function __construct(
        private readonly int $maxRequests = 2,
        private readonly float $windowSeconds = 1.05,
        private readonly float $minGapSeconds = 0.05
    ) {}

    /**
     * Reserve the next available global slot and sleep outside the lock if needed.
     *
     * @return float Wait duration in milliseconds spent before sending.
     */
    public function acquire(): float
    {
        $waitSeconds = Cache::lock(self::LOCK_KEY, 10)->block(15, function (): float {
            $now = microtime(true);
            $raw = Cache::get(self::STATE_KEY, []);
            $slots = is_array($raw) ? array_values(array_filter($raw, 'is_numeric')) : [];

            // Keep only slots still relevant to the current or future sliding window
            $cutoff = $now - $this->windowSeconds;
            $slots = array_values(array_filter($slots, fn ($ts) => (float) $ts > $cutoff));

            $scheduledAt = $now;
            if (count($slots) >= $this->maxRequests) {
                $oldestActiveIdx = count($slots) - $this->maxRequests;
                $earliestByWindow = (float) $slots[$oldestActiveIdx] + $this->windowSeconds;
                if ($earliestByWindow > $scheduledAt) {
                    $scheduledAt = $earliestByWindow;
                }
            }

            if (! empty($slots)) {
                $lastSlot = (float) end($slots);
                if (($scheduledAt - $lastSlot) < $this->minGapSeconds) {
                    $scheduledAt = $lastSlot + $this->minGapSeconds;
                }
            }

            $slots[] = $scheduledAt;
            // Cap stored history to avoid unbounded growth during large bursts
            if (count($slots) > 128) {
                $slots = array_slice($slots, -128);
            }

            Cache::put(self::STATE_KEY, $slots, 120);

            return max(0.0, $scheduledAt - $now);
        });

        if ($waitSeconds > 0.0) {
            Sleep::for((int) ceil($waitSeconds * 1_000_000))->microseconds();
        }

        return round($waitSeconds * 1000.0, 2);
    }

    public function reset(): void
    {
        Cache::forget(self::STATE_KEY);
    }
}
