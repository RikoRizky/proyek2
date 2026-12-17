<?php

namespace App\Jobs;

use App\Mail\BroadcastMail;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

class SendBroadcastEmail
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $recipientEmail,
        public string $subjectText,
        public string $messageContent
    ) {}

    /**
     * Kirim email pengumuman secara langsung melalui proses Web PHP (identik dengan
     * pengiriman email Upload Dokumen & Revisi) dilengkapi auto-retry jika terkena
     * batas rate-limit Resend (2 request/detik).
     */
    public function handle(): bool
    {
        $maxAttempts = 2;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                Mail::to($this->recipientEmail)->send(
                    new BroadcastMail($this->subjectText, $this->messageContent)
                );

                return true;
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                $isRateLimited = stripos($msg, 'too many') !== false
                    || stripos($msg, 'rate') !== false
                    || stripos($msg, '429') !== false
                    || stripos($msg, '450') !== false
                    || stripos($msg, 'throttl') !== false;

                if ($attempt < $maxAttempts && $isRateLimited) {
                    Sleep::for(1_200)->milliseconds();

                    continue;
                }

                Log::error("Gagal mengirim email pengumuman ke {$this->recipientEmail}: {$msg}");

                return false;
            }
        }
    }
}
