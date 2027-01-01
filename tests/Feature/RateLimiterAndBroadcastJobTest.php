<?php

namespace Tests\Feature;

use App\Jobs\SendBroadcastEmailRateLimited;
use App\Mail\BroadcastMail;
use App\Services\GlobalSmtpRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RateLimiterAndBroadcastJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_smtp_rate_limiter_enforces_window_and_resets(): void
    {
        $limiter = new GlobalSmtpRateLimiter(maxRequests: 2, windowSeconds: 0.25, minGapSeconds: 0.01);
        $limiter->reset();

        $w1 = $limiter->acquire();
        $w2 = $limiter->acquire();
        $w3 = $limiter->acquire();

        $this->assertGreaterThanOrEqual(0.0, $w1);
        $this->assertGreaterThanOrEqual(0.0, $w2);
        $this->assertGreaterThan(0.0, $w3);

        // Exercise history cap (>128 slots) cleanly
        Cache::put(GlobalSmtpRateLimiter::STATE_KEY, array_fill(0, 130, microtime(true)), 120);
        $limiterCap = new GlobalSmtpRateLimiter(maxRequests: 200, windowSeconds: 1.0, minGapSeconds: 0.0);
        $limiterCap->acquire();
        $this->assertLessThanOrEqual(128, count(Cache::get(GlobalSmtpRateLimiter::STATE_KEY, [])));

        $limiter->reset();
        $this->assertSame([], Cache::get(GlobalSmtpRateLimiter::STATE_KEY, []));
    }

    public function test_rate_limited_broadcast_job_sends_mail_and_handles_failure(): void
    {
        Mail::fake();

        $job = new SendBroadcastEmailRateLimited('user@example.com', 'Subjek', 'Isi pesan');
        $middleware = $job->middleware();
        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(RateLimited::class, $middleware[0]);

        // Execute through RateLimited middleware so AppServiceProvider's RateLimiter::for('broadcast-smtp') closure runs
        $middleware[0]->handle($job, function ($queuedJob) {
            $queuedJob->handle();
        });
        Mail::assertSent(BroadcastMail::class, 1);

        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP 450'));
        $this->expectException(\RuntimeException::class);
        $job->handle();
    }
}
