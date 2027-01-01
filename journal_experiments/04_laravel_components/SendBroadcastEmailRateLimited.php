<?php

namespace App\Jobs;

use App\Mail\BroadcastMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * M5 baseline: Laravel native database-backed queued job using RateLimited middleware.
 */
class SendBroadcastEmailRateLimited implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 10;

    public int $maxExceptions = 3;

    public function __construct(
        public string $recipientEmail,
        public string $subjectText,
        public string $messageContent
    ) {}

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited('broadcast-smtp')];
    }

    public function handle(): void
    {
        try {
            Mail::to($this->recipientEmail)->send(
                new BroadcastMail($this->subjectText, $this->messageContent)
            );
        } catch (\Throwable $e) {
            Log::warning("M5 RateLimited gagal mengirim ke {$this->recipientEmail}: {$e->getMessage()}");
            throw $e;
        }
    }
}
