<?php

namespace App\Console\Commands;

use App\Mail\BroadcastMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Scenario 6B: Real-world SMTP RTT validation using configured .env credentials (no hardcoded secrets).
 *
 * @codeCoverageIgnore
 */
class RunRealSmtpValidation extends Command
{
    protected $signature = 'siladata:benchmark-real-smtp
        {--to= : Destination test email address}
        {--count=20 : Number of test emails to send (default: 20)}';

    protected $description = 'Send paced test emails via real .env SMTP to measure actual RTT and delivery rate (Scenario 6B).';

    public function handle(): int
    {
        $to = trim((string) $this->option('to'));
        $count = max(1, (int) $this->option('count'));

        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Harap masukkan alamat email tujuan yang valid lewat opsi --to=email@contoh.com');

            return self::FAILURE;
        }

        $outDir = storage_path('benchmarks/v7_raw');
        if (! is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $csvPath = $outDir.'/exp6b_real_smtp.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, ['email_index', 'recipient', 'smtp_host', 'status', 'rtt_ms', 'error_message']);

        $host = (string) config('mail.mailers.smtp.host');
        $this->info("[Exp 6B] Mengirim {$count} email uji ke {$to} via {$host} (pacing 600 ms)...");

        $okCount = 0;
        for ($i = 1; $i <= $count; $i++) {
            $t0 = microtime(true);
            $status = 'ok';
            $err = '';
            try {
                Mail::to($to)->send(new BroadcastMail(
                    "[SILADATA Benchmark 6B #{$i}/{$count}] Validasi SMTP Nyata",
                    "Email uji ke-{$i} dari {$count} untuk validasi latensi RTT SMTP nyata dengan pacing 600 ms."
                ));
                $okCount++;
            } catch (\Throwable $e) {
                $status = 'failed';
                $err = $e->getMessage();
            }
            $rttMs = round((microtime(true) - $t0) * 1000.0, 2);
            fputcsv($fh, [$i, $to, $host, $status, $rttMs, $err]);
            $this->line(sprintf('  [%2d/%2d] %s | RTT=%.2f ms %s', $i, $count, $status, $rttMs, $err ? "({$err})" : ''));

            if ($i < $count) {
                $elapsedUs = (int) round((microtime(true) - $t0) * 1_000_000);
                if ($elapsedUs < 600_000) {
                    usleep(600_000 - $elapsedUs);
                }
            }
        }

        fclose($fh);
        $this->info("Selesai! Sukses: {$okCount}/{$count}. CSV tersimpan di: {$csvPath}");

        return self::SUCCESS;
    }
}
