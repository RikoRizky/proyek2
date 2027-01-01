<?php

namespace App\Console\Commands;

use App\Mail\BroadcastMail;
use App\Services\GlobalSmtpRateLimiter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Child worker command for multi-tenant concurrency (Exp 4) and crash simulation (Exp 5B).
 *
 * @codeCoverageIgnore
 */
class BenchTenantWorker extends Command
{
    protected $signature = 'siladata:bench-worker
        {--tenant=1 : Tenant index}
        {--count=30 : Number of emails to send}
        {--strategy=per_process_600ms : per_process_600ms or global_shared_limiter}
        {--smtp-host=127.0.0.1}
        {--smtp-port=2525}
        {--crash-after=0 : Exit abruptly (exit 137) after sending this many emails (0 = disabled)}
        {--queue-name= : If set, pop and delete from MariaDB jobs table for crash recovery test}';

    protected $description = 'Internal worker for SILADATA v7 concurrent & crash-injection benchmarks.';

    public function handle(): int
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => (string) $this->option('smtp-host'),
            'mail.mailers.smtp.port' => (int) $this->option('smtp-port'),
            'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.timeout' => 10,
        ]);

        $tenant = (int) $this->option('tenant');
        $count = (int) $this->option('count');
        $strategy = (string) $this->option('strategy');
        $crashAfter = (int) $this->option('crash-after');
        $queueName = (string) $this->option('queue-name');

        $limiter = $strategy === 'global_shared_limiter' ? new GlobalSmtpRateLimiter() : null;

        $delivered = 0;
        $failed450 = 0;
        $retries = 0;
        $t0 = microtime(true);

        if ($queueName !== '') {
            $jobs = \Illuminate\Support\Facades\DB::table('jobs')
                ->where('queue', $queueName)
                ->orderBy('id')
                ->get();
            $total = $jobs->count();
            foreach ($jobs as $idx => $jobRow) {
                $iterStart = microtime(true);
                $payload = json_decode($jobRow->payload, true);
                [$ok, $isRate, $retried] = $this->sendWithRetry($payload['email']);
                $ok ? $delivered++ : ($isRate ? $failed450++ : null);
                $retries += $retried;

                \Illuminate\Support\Facades\DB::table('jobs')->where('id', $jobRow->id)->delete();

                if ($crashAfter > 0 && ($idx + 1) >= $crashAfter) {
                    echo json_encode([
                        'crashed' => true,
                        'delivered' => $delivered,
                        'failed_450' => $failed450,
                        'retries' => $retries,
                        'wall_s' => round(microtime(true) - $t0, 4),
                    ])."\n";
                    exit(137);
                }

                if ($idx < ($total - 1)) {
                    $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                    if ($elapsedUs < 600_000) {
                        usleep(600_000 - $elapsedUs);
                    }
                }
            }
        } else {
            for ($i = 1; $i <= $count; $i++) {
                $iterStart = microtime(true);
                if ($limiter !== null) {
                    $limiter->acquire();
                }

                $email = "tenant{$tenant}-user{$i}@bench.siladata.local";
                [$ok, $isRate, $retried] = $this->sendWithRetry($email);
                $ok ? $delivered++ : ($isRate ? $failed450++ : null);
                $retries += $retried;

                if ($crashAfter > 0 && $i >= $crashAfter) {
                    echo json_encode([
                        'crashed' => true,
                        'delivered' => $delivered,
                        'failed_450' => $failed450,
                        'retries' => $retries,
                        'wall_s' => round(microtime(true) - $t0, 4),
                    ])."\n";
                    exit(137);
                }

                if ($limiter === null && $i < $count) {
                    $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                    if ($elapsedUs < 600_000) {
                        usleep(600_000 - $elapsedUs);
                    }
                }
            }
        }

        echo json_encode([
            'crashed' => false,
            'delivered' => $delivered,
            'failed_450' => $failed450,
            'retries' => $retries,
            'wall_s' => round(microtime(true) - $t0, 4),
        ])."\n";

        return self::SUCCESS;
    }

    /**
     * @return array{0: bool, 1: bool, 2: int}
     */
    private function sendWithRetry(string $email): array
    {
        $retries = 0;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                Mail::to($email)->send(new BroadcastMail('Benchmark Konkurensi SILADATA', 'Pesan uji konkurensi.'));

                return [true, false, $retries];
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                $isRate = stripos($msg, '450') !== false
                    || stripos($msg, '429') !== false
                    || stripos($msg, 'rate') !== false
                    || stripos($msg, 'too many') !== false;

                if ($isRate && $attempt === 1) {
                    $retries++;
                    usleep(1_200_000);
                    continue;
                }

                return [false, $isRate, $retries];
            }
        }

        return [false, false, $retries];
    }
}
