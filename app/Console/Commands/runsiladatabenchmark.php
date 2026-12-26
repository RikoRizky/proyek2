<?php

namespace App\Console\Commands;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Jobs\SendBroadcastEmail;
use App\Mail\BroadcastMail;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SILADATA Infrastructure & Notification Resilience Benchmark Command
 * Target: JIKI UI (Infrastructure Systems and Services)
 *
 * Place this file at: app/Console/Commands/RunSiladataBenchmark.php
 *
 * Run with Mock Resend SMTP active on 127.0.0.1:2525:
 *   php artisan siladata:benchmark --quick      (smoke test, ~2-3 min)
 *   php artisan siladata:benchmark              (full paper dataset, ~10-15 min)
 *
 * @codeCoverageIgnore
 */
class RunSiladataBenchmark extends Command
{
    protected $signature = 'siladata:benchmark
        {--quick : Run reduced batch sizes and fewer repetitions for a fast smoke test}
        {--smtp-host=127.0.0.1 : Mock SMTP host}
        {--smtp-port=2525 : Mock SMTP port}
        {--only=all : Run specific experiment: all, exp1, exp2, exp3}';

    protected $description = 'Run reproducible shared-hosting notification & rate-limit benchmarks for SILADATA and export CSV logs.';

    private string $outputDir;

    public function handle(): int
    {
        $this->outputDir = storage_path('app/benchmarks');
        if (! is_dir($this->outputDir)) {
            mkdir($this->outputDir, 0755, true);
        }

        // Point Laravel SMTP mailer directly to the local Mock Resend SMTP server
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => (string) $this->option('smtp-host'),
            'mail.mailers.smtp.port' => (int) $this->option('smtp-port'),
            'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.timeout' => 10,
        ]);

        // Verify mock SMTP is reachable before starting
        $fp = @fsockopen((string) $this->option('smtp-host'), (int) $this->option('smtp-port'), $errno, $errstr, 3);
        if (! $fp) {
            $this->error("Mock SMTP tidak terdeteksi di {$this->option('smtp-host')}:{$this->option('smtp-port')} ({$errstr}).");
            $this->line('Jalankan dulu di terminal lain: python3 mock_resend_smtp.py');

            return self::FAILURE;
        }
        fclose($fp);

        $quick = (bool) $this->option('quick');
        $only = (string) $this->option('only');

        $this->info('=== SILADATA JIKI UI Benchmark Suite ===');
        $this->line('PHP: '.PHP_VERSION.' | Laravel: '.app()->version().' | DB: '.DB::connection()->getDriverName());
        $this->line('Output folder: '.$this->outputDir);

        if ($only === 'all' || $only === 'exp1') {
            $this->runExperiment1BroadcastModes($quick);
        }

        if ($only === 'all' || $only === 'exp2') {
            $this->runExperiment2CronDrain($quick);
        }

        if ($only === 'all' || $only === 'exp3') {
            $this->runExperiment3ConsolidationAndThrottle($quick);
        }

        $this->info('Semua benchmark selesai! File CSV tersimpan di: '.$this->outputDir);

        return self::SUCCESS;
    }

    /**
     * Experiment 1: Compare 4 Broadcast Dispatch Architectures
     * - M1_sync: Blocking synchronous SMTP dispatch inside HTTP request (no pacing)
     * - M2_dbqueue_unthrottled: Database queue + cron worker (--max-time=50) without pacing
     * - M3_dbqueue_paced: Database queue + cron worker (--max-time=50) with 600ms pacing + 1200ms retry
     * - M4_defer_paced: SILADATA production pattern (in-app DB first + post-response defer() + 600ms pacing + 1200ms retry)
     */
    private function runExperiment1BroadcastModes(bool $quick): void
    {
        $this->newLine();
        $this->info('[Exp 1] Membandingkan 4 Arsitektur Broadcast (M1 Sync vs M2 Unthrottled Queue vs M3 Paced Queue vs M4 Defer Paced)...');

        $batchSizes = $quick ? [5, 15] : [5, 15, 30, 50];
        $runs = $quick ? 2 : 5;
        $modes = ['M1_sync', 'M2_dbqueue_unthrottled', 'M3_dbqueue_paced', 'M4_defer_paced'];

        $csvPath = $this->outputDir.'/exp1_broadcast_modes.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id',
            'mode',
            'batch_size',
            'user_facing_ms',
            'background_drain_ms',
            'total_e2e_ms',
            'delivered_ok',
            'failed_450_429',
            'failed_other',
            'retries_triggered',
            'delivery_success_pct',
            'peak_mem_mb',
        ]);

        $subject = 'Benchmark Pengumuman Akreditasi SILADATA';
        $body = 'Pesan pengujian infrastruktur notifikasi asinkron pada shared hosting.';

        foreach ($batchSizes as $n) {
            $recipients = collect(range(1, $n))->map(fn ($i) => "bench-user-{$i}@bench.siladata.local");

            foreach ($modes as $mode) {
                for ($run = 1; $run <= $runs; $run++) {
                    // Cool down 1.2s between runs so sliding-window rate limiter resets cleanly
                    usleep(1_200_000);

                    $delivered = 0;
                    $failed450 = 0;
                    $failedOther = 0;
                    $retries = 0;
                    $userFacingMs = 0.0;
                    $bgDrainMs = 0.0;

                    if ($mode === 'M1_sync') {
                        // Blocking: HTTP request waits until all N emails finish sending
                        $t0 = microtime(true);
                        foreach ($recipients as $email) {
                            [$ok, $isRate, $retried] = $this->sendSingleRaw($email, $subject, $body, false);
                            $ok ? $delivered++ : ($isRate ? $failed450++ : $failedOther++);
                            $retries += $retried;
                        }
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;
                        $bgDrainMs = 0.0;
                    } elseif ($mode === 'M2_dbqueue_unthrottled') {
                        // User-facing: enqueue N jobs into MariaDB `jobs` table
                        $queueName = 'bench_m2_'.Str::random(6);
                        $t0 = microtime(true);
                        $this->enqueueSyntheticJobs($queueName, $recipients->all(), $subject, $body);
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        // Background: simulate cron worker popping jobs without pacing
                        $t1 = microtime(true);
                        $jobs = DB::table('jobs')->where('queue', $queueName)->orderBy('id')->get();
                        foreach ($jobs as $jobRow) {
                            $payload = json_decode($jobRow->payload, true);
                            [$ok, $isRate, $retried] = $this->sendSingleRaw($payload['email'], $subject, $body, false);
                            $ok ? $delivered++ : ($isRate ? $failed450++ : $failedOther++);
                            $retries += $retried;
                            DB::table('jobs')->where('id', $jobRow->id)->delete();
                        }
                        $bgDrainMs = (microtime(true) - $t1) * 1000.0;
                    } elseif ($mode === 'M3_dbqueue_paced') {
                        // User-facing: enqueue N jobs into MariaDB `jobs` table
                        $queueName = 'bench_m3_'.Str::random(6);
                        $t0 = microtime(true);
                        $this->enqueueSyntheticJobs($queueName, $recipients->all(), $subject, $body);
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        // Background: cron worker with 600ms adaptive pacing + 1200ms retry
                        $t1 = microtime(true);
                        $jobs = DB::table('jobs')->where('queue', $queueName)->orderBy('id')->get();
                        $count = $jobs->count();
                        foreach ($jobs as $idx => $jobRow) {
                            $iterStart = microtime(true);
                            $payload = json_decode($jobRow->payload, true);
                            [$ok, $isRate, $retried] = $this->sendSingleRaw($payload['email'], $subject, $body, true);
                            $ok ? $delivered++ : ($isRate ? $failed450++ : $failedOther++);
                            $retries += $retried;
                            DB::table('jobs')->where('id', $jobRow->id)->delete();

                            if ($idx < ($count - 1)) {
                                $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                                if ($elapsedUs < 600_000) {
                                    usleep(600_000 - $elapsedUs);
                                }
                            }
                        }
                        $bgDrainMs = (microtime(true) - $t1) * 1000.0;
                    } elseif ($mode === 'M4_defer_paced') {
                        // User-facing: fast DB log write only (mirrors BroadcastController before defer()->always())
                        $t0 = microtime(true);
                        $logId = null;
                        if (Schema::hasTable('broadcast_logs')) {
                            $logId = DB::table('broadcast_logs')->insertGetId([
                                'sender_id' => null,
                                'recipient_type' => 'all',
                                'subject' => '[BENCH] '.$subject,
                                'message' => $body,
                                'recipient_count' => $n,
                                'email_queued_count' => $n,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        // Post-response defer() loop (exact BroadcastController + SendBroadcastEmail logic)
                        $t1 = microtime(true);
                        $count = $recipients->count();
                        foreach ($recipients as $idx => $email) {
                            $iterStart = microtime(true);
                            [$ok, $isRate, $retried] = $this->sendSingleRaw($email, $subject, $body, true);
                            $ok ? $delivered++ : ($isRate ? $failed450++ : $failedOther++);
                            $retries += $retried;

                            if ($idx < ($count - 1)) {
                                $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                                if ($elapsedUs < 600_000) {
                                    usleep(600_000 - $elapsedUs);
                                }
                            }
                        }
                        if ($logId !== null) {
                            DB::table('broadcast_logs')->where('id', $logId)->delete();
                        }
                        $bgDrainMs = (microtime(true) - $t1) * 1000.0;
                    }

                    $totalE2eMs = $userFacingMs + $bgDrainMs;
                    $successPct = round(($delivered / max(1, $n)) * 100.0, 2);
                    $peakMemMb = round(memory_get_peak_usage(true) / (1024 * 1024), 2);

                    fputcsv($fh, [
                        $run,
                        $mode,
                        $n,
                        round($userFacingMs, 2),
                        round($bgDrainMs, 2),
                        round($totalE2eMs, 2),
                        $delivered,
                        $failed450,
                        $failedOther,
                        $retries,
                        $successPct,
                        $peakMemMb,
                    ]);

                    $this->line(sprintf(
                        '  N=%-2d | %-22s | run %d/%d | HTTP=%.1fms | Drain=%.1fms | OK=%d/%d (450=%d, retry=%d)',
                        $n,
                        $mode,
                        $run,
                        $runs,
                        $userFacingMs,
                        $bgDrainMs,
                        $delivered,
                        $n,
                        $failed450,
                        $retries
                    ));
                }
            }
        }

        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    /**
     * Experiment 2: Bounded Cron Worker (--max-time=50) Cycle & Drain Capacity Analysis
     * Simulates Hostinger's 1-minute cron boundary (* * * * * with --max-time=50)
     * across queue sizes Q = 25, 50, 100, 150.
     */
    private function runExperiment2CronDrain(bool $quick): void
    {
        $this->newLine();
        $this->info('[Exp 2] Mengukur Kapasitas Siklus Cron Worker Terbatas (--max-time=50s)...');

        $queueSizes = $quick ? [20, 40] : [25, 50, 100, 150];
        $maxTimeSeconds = $quick ? 10.0 : 50.0; // Use 10s window in --quick, real 50s Hostinger window in full mode
        $cronIntervalSeconds = $quick ? 12.0 : 60.0;

        $csvPath = $this->outputDir.'/exp2_cron_drain.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'queue_size',
            'max_time_limit_s',
            'cron_interval_s',
            'cron_cycles_used',
            'avg_jobs_per_cycle',
            'active_work_time_s',
            'wall_clock_drain_s',
            'delivered_ok',
            'failed_450',
            'overlap_detected',
            'peak_mem_mb',
        ]);

        $subject = 'Benchmark Cron Worker SILADATA';
        $body = 'Simulasi drain antrean berbasis cron terbatas pada shared hosting.';

        foreach ($queueSizes as $qSize) {
            usleep(1_200_000);
            $queueName = 'bench_cron_'.Str::random(6);
            $recipients = collect(range(1, $qSize))->map(fn ($i) => "cron-{$i}@bench.siladata.local")->all();
            $this->enqueueSyntheticJobs($queueName, $recipients, $subject, $body);

            $cycles = 0;
            $delivered = 0;
            $failed450 = 0;
            $activeWorkSec = 0.0;
            $overlapDetected = 0;

            while (DB::table('jobs')->where('queue', $queueName)->exists()) {
                $cycles++;
                $cycleStart = microtime(true);
                $jobsInCycle = 0;

                while (true) {
                    $elapsedCycle = microtime(true) - $cycleStart;
                    if ($elapsedCycle >= $maxTimeSeconds) {
                        break; // Mirrors Laravel's --max-time=50 graceful stop
                    }

                    $jobRow = DB::table('jobs')->where('queue', $queueName)->orderBy('id')->first();
                    if (! $jobRow) {
                        break; // Mirrors --stop-when-empty
                    }

                    $iterStart = microtime(true);
                    $payload = json_decode($jobRow->payload, true);
                    [$ok, $isRate] = $this->sendSingleRaw($payload['email'], $subject, $body, true);
                    $ok ? $delivered++ : ($isRate ? $failed450++ : null);
                    DB::table('jobs')->where('id', $jobRow->id)->delete();
                    $jobsInCycle++;

                    $iterUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                    if ($iterUs < 600_000) {
                        usleep(600_000 - $iterUs);
                    }
                }

                $cycleDuration = microtime(true) - $cycleStart;
                $activeWorkSec += $cycleDuration;
                if ($cycleDuration >= $cronIntervalSeconds) {
                    $overlapDetected = 1;
                }
            }

            // Wall-clock drain time under real 1-minute cron schedule: (cycles - 1) * interval + last_cycle_time
            $lastCycleDuration = $cycles > 0 ? ($activeWorkSec - (($cycles - 1) * $maxTimeSeconds)) : 0.0;
            $wallClockDrainSec = (($cycles - 1) * $cronIntervalSeconds) + max(0.0, $lastCycleDuration);
            $avgJobsPerCycle = round($qSize / max(1, $cycles), 2);
            $peakMemMb = round(memory_get_peak_usage(true) / (1024 * 1024), 2);

            fputcsv($fh, [
                $qSize,
                $maxTimeSeconds,
                $cronIntervalSeconds,
                $cycles,
                $avgJobsPerCycle,
                round($activeWorkSec, 2),
                round($wallClockDrainSec, 2),
                $delivered,
                $failed450,
                $overlapDetected,
                $peakMemMb,
            ]);

            $this->line(sprintf(
                '  Q=%-3d | cycles=%d | jobs/cycle=%.1f | active=%.1fs | wall=%.1fs | OK=%d/%d | overlap=%d',
                $qSize,
                $cycles,
                $avgJobsPerCycle,
                $activeWorkSec,
                $wallClockDrainSec,
                $delivered,
                $qSize,
                $overlapDetected
            ));
        }

        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    /**
     * Experiment 3: Event Consolidation & 10-Minute Email Throttling (NotificationDispatcher)
     * Compares Naive Per-Upload Notification vs SILADATA Consolidated + Throttled Dispatch
     * across burst document uploads M = 1, 5, 10, 25, 50.
     */
    private function runExperiment3ConsolidationAndThrottle(bool $quick): void
    {
        $this->newLine();
        $this->info('[Exp 3] Mengukur Efisiensi Konsolidasi Notifikasi & 10-Min Email Throttling (NotificationDispatcher)...');

        $burstSizes = $quick ? [1, 5, 15] : [1, 5, 10, 25, 50];
        $runs = $quick ? 2 : 5;

        $csvPath = $this->outputDir.'/exp3_consolidation_throttle.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id',
            'upload_burst_m',
            'strategy',
            'db_notif_rows_final',
            'smtp_emails_sent',
            'smtp_failed_450',
            'total_exec_ms',
            'row_reduction_pct',
            'email_reduction_pct',
        ]);

        // Clean up any leftover dummy benchmark users from an interrupted run
        User::query()->where('email', 'like', '%@bench.siladata.local')->delete();

        // Create isolated benchmark Perti, Prodi, Module, and Requirement via User::factory()
        // so Perti & Prodi profile rows are auto-provisioned identically to RealtimeNotificationTest
        $tag = Str::lower(Str::random(6));
        $pertiUser = User::factory()->create([
            'name' => "Bench Perti {$tag}",
            'email' => "perti-{$tag}@bench.siladata.local",
            'role' => UserRole::Perti,
        ]);
        $perti = $pertiUser->pertiProfile()->firstOrFail();

        $prodiUser = User::factory()->create([
            'name' => "Bench Prodi {$tag}",
            'email' => "prodi-{$tag}@bench.siladata.local",
            'role' => UserRole::Prodi,
        ]);
        $prodi = $prodiUser->prodiProfile()->firstOrFail();
        $prodi->update(['perti_id' => $perti->id]);

        $module = Module::query()->create(['name' => "Bench Module {$tag}", 'sort_order' => 999]);
        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => "Bench Req {$tag}",
            'input_type' => 'document',
            'sort_order' => 1,
        ]);

        // Create 1 pending submission so UploadProgress::forUnit returns > 0 pending
        $submission = Submission::query()->create([
            'requirement_id' => $req->id,
            'user_id' => $prodiUser->id,
            'file_path' => 'accreditation/bench.pdf',
            'original_filename' => 'bench.pdf',
            'status' => SubmissionStatus::Uploaded,
            'version' => 1,
            'is_latest' => true,
        ]);

        $dispatcher = new NotificationDispatcher;

        try {
            foreach ($burstSizes as $m) {
                for ($run = 1; $run <= $runs; $run++) {
                    // --- Strategy 1: Naive (1 DB row + 1 email per upload event) ---
                    usleep(1_200_000);
                    $pertiUser->notifications()->delete();
                    $naiveEmails = 0;
                    $naive450 = 0;

                    $t0 = microtime(true);
                    for ($i = 1; $i <= $m; $i++) {
                        $pertiUser->notify(new AccreditationActivityNotification(
                            eventType: 'submission_uploaded',
                            title: "Dokumen {$i} Diunggah",
                            message: "Prodi mengunggah dokumen ke-{$i}.",
                            url: '/dashboard',
                            actorName: $prodiUser->name,
                            statusBadge: 'validation',
                            moduleName: 'Perlu Validasi',
                            channels: ['database']
                        ));
                        [$ok, $isRate] = $this->sendSingleRaw($pertiUser->email, "Dokumen {$i}", 'Upload baru.', false);
                        $ok ? $naiveEmails++ : ($isRate ? $naive450++ : null);
                    }
                    $naiveMs = (microtime(true) - $t0) * 1000.0;
                    $naiveRows = $pertiUser->notifications()->count();

                    fputcsv($fh, [
                        $run,
                        $m,
                        'naive_per_upload',
                        $naiveRows,
                        $naiveEmails,
                        $naive450,
                        round($naiveMs, 2),
                        0.0,
                        0.0,
                    ]);

                    // --- Strategy 2: SILADATA Consolidated + 10-Min Cache Throttle ---
                    usleep(1_200_000);
                    $pertiUser->notifications()->delete();
                    Cache::forget("perti_prodi_val_mail:{$pertiUser->id}:{$prodi->id}");
                    $siladataEmails = 0;
                    $siladata450 = 0;

                    $t1 = microtime(true);
                    for ($i = 1; $i <= $m; $i++) {
                        // Measure actual NotificationDispatcher DB consolidation
                        $dispatcher->notifyPertiProdiValidation($prodiUser, sendEmail: false);

                        // Mirror exact Cache::add 10-min email throttle in NotificationDispatcher
                        $throttleKey = "perti_prodi_val_mail:{$pertiUser->id}:{$prodi->id}";
                        if (Cache::add($throttleKey, true, now()->addMinutes(10))) {
                            [$ok, $isRate] = $this->sendSingleRaw($pertiUser->email, 'Prodi Perlu Divalidasi', 'Ringkasan validasi.', true);
                            $ok ? $siladataEmails++ : ($isRate ? $siladata450++ : null);
                        }
                    }
                    $siladataMs = (microtime(true) - $t1) * 1000.0;
                    $siladataRows = $pertiUser->notifications()->count();

                    $rowReduction = round((($m - $siladataRows) / max(1, $m)) * 100.0, 2);
                    $emailReduction = round((($m - $siladataEmails) / max(1, $m)) * 100.0, 2);

                    fputcsv($fh, [
                        $run,
                        $m,
                        'siladata_consolidated_throttled',
                        $siladataRows,
                        $siladataEmails,
                        $siladata450,
                        round($siladataMs, 2),
                        $rowReduction,
                        $emailReduction,
                    ]);

                    $this->line(sprintf(
                        '  M=%-2d | run %d/%d | Naive: rows=%d, email=%d (450=%d), %.1fms | SILADATA: rows=%d, email=%d, %.1fms (hemat %.1f%%)',
                        $m,
                        $run,
                        $runs,
                        $naiveRows,
                        $naiveEmails,
                        $naive450,
                        $naiveMs,
                        $siladataRows,
                        $siladataEmails,
                        $siladataMs,
                        $emailReduction
                    ));
                }
            }
        } finally {
            // Always clean up temporary benchmark records so production/local DB remains untouched
            $pertiUser->notifications()->delete();
            Cache::forget("perti_prodi_val_mail:{$pertiUser->id}:{$prodi->id}");
            $submission->delete();
            $req->delete();
            $module->delete();
            $prodi->delete();
            $perti->delete();
            $prodiUser->delete();
            $pertiUser->delete();
        }

        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    /**
     * Sends a single BroadcastMail through Laravel Mail (pointed at Mock Resend SMTP).
     * Returns [bool $succeeded, bool $isRateLimited, int $retriesTriggered].
     */
    private function sendSingleRaw(string $email, string $subject, string $body, bool $enableRetry): array
    {
        $maxAttempts = $enableRetry ? 2 : 1;
        $retries = 0;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                Mail::to($email)->send(new BroadcastMail($subject, $body));

                return [true, false, $retries];
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                $isRateLimited = stripos($msg, 'too many') !== false
                    || stripos($msg, 'rate') !== false
                    || stripos($msg, '429') !== false
                    || stripos($msg, '450') !== false
                    || stripos($msg, 'throttl') !== false;

                if ($attempt < $maxAttempts && $isRateLimited) {
                    $retries++;
                    usleep(1_200_000); // Exact 1,200ms backoff from SendBroadcastEmail.php

                    continue;
                }

                return [false, $isRateLimited, $retries];
            }
        }

        return [false, false, $retries];
    }

    private function enqueueSyntheticJobs(string $queueName, array $emails, string $subject, string $body): void
    {
        $now = time();
        $rows = [];
        foreach ($emails as $email) {
            $rows[] = [
                'queue' => $queueName,
                'payload' => json_encode([
                    'displayName' => SendBroadcastEmail::class,
                    'email' => $email,
                    'subject' => $subject,
                    'body' => $body,
                ]),
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => $now,
                'created_at' => $now,
            ];
        }
        DB::table('jobs')->insert($rows);
    }
}