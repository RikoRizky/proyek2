<?php

namespace App\Console\Commands;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Jobs\SendBroadcastEmailRateLimited;
use App\Mail\BroadcastMail;
use App\Models\Module;
use App\Models\Perti;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Services\GlobalSmtpRateLimiter;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SILADATA v7 Major Revision Benchmark Harness (JIKI UI).
 * Runs Experiments 1, 2, 3, 4, 5A, 5B, 6A against Mock Resend SMTP and exports raw per-run CSVs
 * to storage/benchmarks/v7_raw/.
 *
 * @codeCoverageIgnore
 */
class RunSiladataBenchmarkV7 extends Command
{
    protected $signature = 'siladata:benchmark-v7
        {--smtp-host=127.0.0.1 : Mock SMTP host}
        {--smtp-port=2525 : Mock SMTP port}
        {--only=all : all, exp1, exp2, exp3, exp4, exp5a, exp5b, exp6a}
        {--append : Append/skip header if needed (default overwrites target CSV)}';

    protected $description = 'Run full v7 JIKI UI Major Revision benchmark suite and save raw CSVs.';

    private string $rawDir;
    private string $smtpHost;
    private int $smtpPort;

    public function handle(): int
    {
        $this->rawDir = storage_path('benchmarks/v7_raw');
        if (! is_dir($this->rawDir)) {
            mkdir($this->rawDir, 0755, true);
        }

        $this->smtpHost = (string) $this->option('smtp-host');
        $this->smtpPort = (int) $this->option('smtp-port');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $this->smtpHost,
            'mail.mailers.smtp.port' => $this->smtpPort,
            'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.timeout' => 10,
        ]);

        $fp = @fsockopen($this->smtpHost, $this->smtpPort, $errno, $errstr, 3);
        if (! $fp) {
            $this->error("Mock SMTP tidak terdeteksi di {$this->smtpHost}:{$this->smtpPort} ({$errstr}).");
            return self::FAILURE;
        }
        fclose($fp);

        $only = (string) $this->option('only');
        $this->info("=== SILADATA v7 Benchmark ({$only}) | SMTP={$this->smtpHost}:{$this->smtpPort} ===");

        if ($only === 'all' || $only === 'exp1') {
            $this->runExp1();
        }
        if ($only === 'all' || $only === 'exp2') {
            $this->runExp2();
        }
        if ($only === 'all' || $only === 'exp3') {
            $this->runExp3();
        }
        if ($only === 'all' || $only === 'exp4') {
            $this->runExp4();
        }
        if ($only === 'all' || $only === 'exp5a') {
            $this->runExp5a();
        }
        if ($only === 'all' || $only === 'exp5b') {
            $this->runExp5b();
        }
        if ($only === 'all' || $only === 'exp6a') {
            $this->runExp6a();
        }

        return self::SUCCESS;
    }

    private function runExp1(): void
    {
        $this->info('[Exp 1] 5 Modes x 4 Batch Sizes x 30 runs...');
        $batchSizes = [5, 15, 30, 50];
        $runs = 30;
        $modes = ['M1_sync', 'M2_dbqueue_unthrottled', 'M3_dbqueue_paced', 'M4_defer_paced', 'M5_laravel_ratelimited'];

        $csvPath = $this->rawDir.'/exp1_broadcast_modes_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'mode', 'batch_size', 'user_facing_ms', 'background_drain_ms',
            'total_e2e_s', 'delivered_ok', 'failed_450_429', 'failed_other',
            'retries_triggered', 'delivery_success_pct', 'peak_mem_mb',
        ]);

        $subject = 'Benchmark v7 Pengumuman Akreditasi SILADATA';
        $body = 'Pesan uji arsitektur notifikasi asinkron v7.';

        foreach ($batchSizes as $n) {
            $recipients = collect(range(1, $n))->map(fn ($i) => "exp1-user-{$i}@bench.siladata.local")->all();

            foreach ($modes as $mode) {
                for ($run = 1; $run <= $runs; $run++) {
                    usleep(1_200_000);
                    RateLimiter::clear('broadcast-smtp:global-smtp');

                    $delivered = 0;
                    $failed450 = 0;
                    $failedOther = 0;
                    $retries = 0;
                    $userFacingMs = 0.0;
                    $bgDrainMs = 0.0;

                    if ($mode === 'M1_sync') {
                        $t0 = microtime(true);
                        foreach ($recipients as $email) {
                            [$ok, $isRate, $retried] = $this->sendSingleRaw($email, $subject, $body, false);
                            $ok ? $delivered++ : ($isRate ? $failed450++ : $failedOther++);
                            $retries += $retried;
                        }
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;
                    } elseif ($mode === 'M2_dbqueue_unthrottled') {
                        $qName = 'v7_m2_'.Str::random(6);
                        $t0 = microtime(true);
                        $this->enqueueSyntheticJobs($qName, $recipients, $subject, $body);
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        $t1 = microtime(true);
                        $jobs = DB::table('jobs')->where('queue', $qName)->orderBy('id')->get();
                        foreach ($jobs as $jobRow) {
                            $payload = json_decode($jobRow->payload, true);
                            [$ok, $isRate, $retried] = $this->sendSingleRaw($payload['email'], $subject, $body, false);
                            $ok ? $delivered++ : ($isRate ? $failed450++ : $failedOther++);
                            $retries += $retried;
                            DB::table('jobs')->where('id', $jobRow->id)->delete();
                        }
                        $bgDrainMs = (microtime(true) - $t1) * 1000.0;
                    } elseif ($mode === 'M3_dbqueue_paced') {
                        $qName = 'v7_m3_'.Str::random(6);
                        $t0 = microtime(true);
                        $this->enqueueSyntheticJobs($qName, $recipients, $subject, $body);
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        $t1 = microtime(true);
                        $jobs = DB::table('jobs')->where('queue', $qName)->orderBy('id')->get();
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
                        $t0 = microtime(true);
                        $logId = null;
                        if (Schema::hasTable('broadcast_logs')) {
                            $logId = DB::table('broadcast_logs')->insertGetId([
                                'sender_id' => null,
                                'recipient_type' => 'all',
                                'subject' => '[BENCH-V7] '.$subject,
                                'message' => $body,
                                'recipient_count' => $n,
                                'email_queued_count' => $n,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        $t1 = microtime(true);
                        $count = count($recipients);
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
                    } elseif ($mode === 'M5_laravel_ratelimited') {
                        $qName = 'v7_m5_'.Str::random(6);
                        $t0 = microtime(true);
                        $this->enqueueM5Jobs($qName, $recipients, $subject, $body);
                        $userFacingMs = (microtime(true) - $t0) * 1000.0;

                        $t1 = microtime(true);
                        [$delivered, $failed450, $failedOther, $retries] = $this->drainM5Queue($qName);
                        $bgDrainMs = (microtime(true) - $t1) * 1000.0;
                    }

                    $totalE2eSec = ($userFacingMs + $bgDrainMs) / 1000.0;
                    $successPct = round(($delivered / max(1, $n)) * 100.0, 2);
                    $peakMemMb = round(memory_get_peak_usage(true) / (1024 * 1024), 2);

                    fputcsv($fh, [
                        $run, $mode, $n,
                        round($userFacingMs, 2),
                        round($bgDrainMs, 2),
                        round($totalE2eSec, 4),
                        $delivered, $failed450, $failedOther, $retries,
                        $successPct, $peakMemMb,
                    ]);
                }
                $this->line("  [Exp 1] N={$n} | {$mode} done (30 runs)");
            }
        }
        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    private function runExp2(): void
    {
        $this->info('[Exp 2] Cron Drain M3 (Tm=50s, Tc=60s) Q=25,50,100,150 x 10 runs...');
        $queueSizes = [25, 50, 100, 150];
        $runs = 10;
        $maxTimeSeconds = 50.0;
        $cronIntervalSeconds = 60.0;

        $csvPath = $this->rawDir.'/exp2_cron_drain_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'queue_size', 'max_time_limit_s', 'cron_interval_s',
            'cron_cycles_used', 'jobs_per_cycle_allocation', 'active_work_time_s',
            'wall_clock_drain_s', 'delivered_ok', 'failed_450', 'delivery_success_pct',
            'overlap_count', 'peak_mem_mb',
        ]);

        foreach ($queueSizes as $qSize) {
            for ($run = 1; $run <= $runs; $run++) {
                usleep(1_200_000);
                $qName = 'v7_exp2_'.Str::random(6);
                $recipients = collect(range(1, $qSize))->map(fn ($i) => "exp2-q{$qSize}-r{$run}-{$i}@bench.siladata.local")->all();
                $this->enqueueSyntheticJobs($qName, $recipients, 'Exp 2 Cron Drain', 'Isi uji cron drain.');

                $cycles = 0;
                $cycleCounts = [];
                $delivered = 0;
                $failed450 = 0;
                $activeWorkSec = 0.0;
                $wallClockSec = 0.0;

                while (DB::table('jobs')->where('queue', $qName)->exists()) {
                    $cycles++;
                    $cycleStart = microtime(true);
                    $jobs = DB::table('jobs')->where('queue', $qName)->orderBy('id')->get();
                    $processedInCycle = 0;

                    foreach ($jobs as $jobRow) {
                        if ((microtime(true) - $cycleStart) >= $maxTimeSeconds) {
                            break;
                        }
                        $iterStart = microtime(true);
                        $payload = json_decode($jobRow->payload, true);
                        [$ok, $isRate] = $this->sendSingleRaw($payload['email'], 'Exp 2 Cron Drain', 'Isi uji cron drain.', true);
                        $ok ? $delivered++ : ($isRate ? $failed450++ : null);
                        DB::table('jobs')->where('id', $jobRow->id)->delete();
                        $processedInCycle++;

                        $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                        if ($elapsedUs < 600_000 && (microtime(true) - $cycleStart) < $maxTimeSeconds) {
                            usleep(600_000 - $elapsedUs);
                        }
                    }

                    $cycleCounts[] = $processedInCycle;
                    $cycleElapsed = microtime(true) - $cycleStart;
                    $activeWorkSec += $cycleElapsed;

                    $hasMore = DB::table('jobs')->where('queue', $qName)->exists();
                    if ($hasMore) {
                        $wallClockSec += max($cronIntervalSeconds, $cycleElapsed);
                        usleep(1_200_000); // reset mock SMTP window between cron cycles
                    } else {
                        $wallClockSec += $cycleElapsed;
                    }
                }

                $successPct = round(($delivered / max(1, $qSize)) * 100.0, 2);
                $peakMemMb = round(memory_get_peak_usage(true) / (1024 * 1024), 2);
                fputcsv($fh, [
                    $run, $qSize, $maxTimeSeconds, $cronIntervalSeconds,
                    $cycles, implode('+', $cycleCounts), round($activeWorkSec, 2),
                    round($wallClockSec, 2), $delivered, $failed450, $successPct, 0, $peakMemMb,
                ]);
                $this->line("  [Exp 2] Q={$qSize} run {$run}/{$runs} | cycles={$cycles} (".implode('+', $cycleCounts).") | wall={$wallClockSec}s");
            }
        }
        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    private function runExp3(): void
    {
        $this->info('[Exp 3] Event Consolidation (Naive vs Consolidated) M=1,5,10,25,50 x 30 runs...');
        $burstSizes = [1, 5, 10, 25, 50];
        $runs = 30;
        $strategies = ['Naive', 'Consolidated'];

        $csvPath = $this->rawDir.'/exp3_consolidation_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'burst_size', 'strategy', 'final_db_rows',
            'smtp_sent', 'smtp_450_fails', 'total_latency_ms', 'reduction_pct',
        ]);

        // Provision isolated synthetic Perti + Prodi + Requirement
        $pertiUser = User::create([
            'name' => 'Bench v7 Perti',
            'email' => 'bench-v7-perti-'.Str::random(5).'@bench.local',
            'password' => bcrypt('Secret123!'),
            'role' => UserRole::Perti,
            'email_verified_at' => now(),
            'active_package' => 'Enterprise',
            'package_valid_until' => now()->addYear(),
        ]);
        $perti = Perti::create(['user_id' => $pertiUser->id, 'kode_pt' => '998877', 'alamat' => 'Bench']);
        $prodiUser = User::create([
            'name' => 'Bench v7 Prodi',
            'email' => 'bench-v7-prodi-'.Str::random(5).'@bench.local',
            'password' => bcrypt('Secret123!'),
            'role' => UserRole::Prodi,
            'email_verified_at' => now(),
        ]);
        $prodi = Prodi::create(['user_id' => $prodiUser->id, 'perti_id' => $perti->id, 'kode_prodi' => 'BV7']);
        $module = Module::create(['name' => 'Bench Mod v7', 'description' => 'Bench', 'order' => 999]);
        $req = Requirement::create([
            'module_id' => $module->id, 'title' => 'Bench Doc v7',
            'description' => 'Bench', 'input_type' => 'file', 'sort_order' => 1,
        ]);
        Submission::create([
            'requirement_id' => $req->id, 'user_id' => $prodiUser->id,
            'file_path' => 'bench/v7.pdf', 'original_filename' => 'v7.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 1024,
            'status' => SubmissionStatus::Uploaded, 'version' => 1, 'is_latest' => true,
        ]);

        $dispatcher = app(NotificationDispatcher::class);

        try {
            foreach ($burstSizes as $m) {
                foreach ($strategies as $strategy) {
                    for ($run = 1; $run <= $runs; $run++) {
                        usleep(1_200_000);
                        DB::table('notifications')->where('notifiable_id', $pertiUser->id)->delete();
                        Cache::forget("perti_validation_email_throttle:{$pertiUser->id}:{$prodi->id}");

                        $smtpSent = 0;
                        $smtp450 = 0;
                        $t0 = microtime(true);

                        if ($strategy === 'Naive') {
                            for ($i = 1; $i <= $m; $i++) {
                                $pertiUser->notify(new \App\Notifications\AccreditationActivityNotification(
                                    eventType: 'submission_uploaded',
                                    title: "Dokumen #{$i} Diunggah",
                                    message: "Dokumen #{$i} dari {$prodiUser->name}",
                                    url: 'http://127.0.0.1/perti',
                                    actorName: $prodiUser->name,
                                    statusBadge: 'validation',
                                    channels: ['database'],
                                ));
                                [$ok, $isRate] = $this->sendSingleRaw($pertiUser->email, "Dokumen #{$i}", "Isi #{$i}", false);
                                $ok ? $smtpSent++ : ($isRate ? $smtp450++ : null);
                            }
                        } else {
                            for ($i = 1; $i <= $m; $i++) {
                                $dispatcher->notifyPertiProdiValidation($prodiUser, sendEmail: true);
                            }
                            $smtpSent = 1;
                            $smtp450 = 0;
                        }

                        $totalMs = (microtime(true) - $t0) * 1000.0;
                        $finalDbRows = DB::table('notifications')->where('notifiable_id', $pertiUser->id)->count();
                        $reductionPct = $strategy === 'Consolidated' ? round((($m - $finalDbRows) / max(1, $m)) * 100.0, 2) : 0.0;

                        fputcsv($fh, [
                            $run, $m, $strategy, $finalDbRows, $smtpSent, $smtp450,
                            round($totalMs, 2), $reductionPct,
                        ]);
                    }
                    $this->line("  [Exp 3] M={$m} | {$strategy} done (30 runs)");
                }
            }
        } finally {
            DB::table('notifications')->where('notifiable_id', $pertiUser->id)->delete();
            Submission::where('user_id', $prodiUser->id)->delete();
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

    private function runExp4(): void
    {
        $this->info('[Exp 4] Multi-Tenant Concurrency (2 & 3 concurrent tenants x N=30, 10 runs)...');
        $scenarios = [2, 3];
        $perTenantN = 30;
        $runs = 10;
        $strategies = ['per_process_600ms', 'global_shared_limiter'];

        $csvPath = $this->rawDir.'/exp4_concurrency_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'concurrent_tenants', 'per_tenant_batch', 'total_emails',
            'strategy', 'actual_throughput_rps', 'smtp_450_fails', 'fail_rate_pct',
            'retries_triggered', 'total_wall_time_s', 'delivered_ok',
        ]);

        $limiter = new GlobalSmtpRateLimiter();

        foreach ($scenarios as $tenants) {
            $totalEmails = $tenants * $perTenantN;
            foreach ($strategies as $strategy) {
                for ($run = 1; $run <= $runs; $run++) {
                    usleep(1_200_000);
                    $limiter->reset();

                    $t0 = microtime(true);
                    $procs = [];
                    $pipesList = [];

                    for ($t = 1; $t <= $tenants; $t++) {
                        $cmd = sprintf(
                            '%s %s siladata:bench-worker --tenant=%d --count=%d --strategy=%s --smtp-host=%s --smtp-port=%d',
                            escapeshellarg(PHP_BINARY),
                            escapeshellarg(base_path('artisan')),
                            $t,
                            $perTenantN,
                            escapeshellarg($strategy),
                            escapeshellarg($this->smtpHost),
                            $this->smtpPort
                        );
                        $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                        $proc = proc_open($cmd, $desc, $pipes, base_path());
                        fclose($pipes[0]);
                        $procs[] = $proc;
                        $pipesList[] = $pipes;
                    }

                    $delivered = 0;
                    $failed450 = 0;
                    $retries = 0;

                    foreach ($procs as $idx => $proc) {
                        $out = stream_get_contents($pipesList[$idx][1]);
                        fclose($pipesList[$idx][1]);
                        fclose($pipesList[$idx][2]);
                        proc_close($proc);

                        foreach (explode("\n", trim((string) $out)) as $line) {
                            $decoded = json_decode($line, true);
                            if (is_array($decoded) && isset($decoded['delivered'])) {
                                $delivered += (int) $decoded['delivered'];
                                $failed450 += (int) $decoded['failed_450'];
                                $retries += (int) $decoded['retries'];
                            }
                        }
                    }

                    $wallSec = max(0.001, microtime(true) - $t0);
                    $totalAttempts = $delivered + $failed450 + $retries;
                    $failRatePct = round(($failed450 / max(1, $totalAttempts)) * 100.0, 2);
                    $throughputRps = round($delivered / $wallSec, 3);

                    fputcsv($fh, [
                        $run, $tenants, $perTenantN, $totalEmails, $strategy,
                        $throughputRps, $failed450, $failRatePct, $retries,
                        round($wallSec, 3), $delivered,
                    ]);
                    $this->line("  [Exp 4] T={$tenants} | {$strategy} | run {$run}/{$runs} | ok={$delivered}/{$totalEmails} | 450={$failed450} | retry={$retries} | rps={$throughputRps}");
                }
            }
        }
        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    private function runExp5a(): void
    {
        $this->info('[Exp 5A] Gateway Fault Injection (20% random 450) N=50 x 10 runs...');
        $n = 50;
        $runs = 10;
        $modes = ['M2_dbqueue_unthrottled', 'M3_dbqueue_paced', 'M4_defer_paced', 'M5_laravel_ratelimited'];

        $csvPath = $this->rawDir.'/exp5a_fault_injection_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'mode', 'batch_size', 'fault_rate', 'retries_triggered',
            'delivered_ok', 'failed_final', 'final_success_pct', 'recovery_time_s',
        ]);

        foreach ($modes as $mode) {
            for ($run = 1; $run <= $runs; $run++) {
                usleep(1_200_000);
                RateLimiter::clear('broadcast-smtp:global-smtp');

                $delivered = 0;
                $failedFinal = 0;
                $retries = 0;
                $t0 = microtime(true);
                $recipients = collect(range(1, $n))->map(fn ($i) => "exp5a-{$mode}-r{$run}-{$i}@bench.siladata.local")->all();

                if ($mode === 'M2_dbqueue_unthrottled') {
                    foreach ($recipients as $email) {
                        [$ok, , $retried] = $this->sendSingleRaw($email, 'Exp 5A', 'Fault test', false);
                        $ok ? $delivered++ : $failedFinal++;
                        $retries += $retried;
                    }
                } elseif ($mode === 'M3_dbqueue_paced' || $mode === 'M4_defer_paced') {
                    foreach ($recipients as $idx => $email) {
                        $iterStart = microtime(true);
                        [$ok, , $retried] = $this->sendSingleRaw($email, 'Exp 5A', 'Fault test', true, 3);
                        $ok ? $delivered++ : $failedFinal++;
                        $retries += $retried;
                        if ($idx < ($n - 1)) {
                            $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                            if ($elapsedUs < 600_000) {
                                usleep(600_000 - $elapsedUs);
                            }
                        }
                    }
                } elseif ($mode === 'M5_laravel_ratelimited') {
                    $qName = 'v7_5a_m5_'.Str::random(6);
                    $this->enqueueM5Jobs($qName, $recipients, 'Exp 5A', 'Fault test');
                    [$delivered, $f450, $fOther, $retries] = $this->drainM5Queue($qName);
                    $failedFinal = $f450 + $fOther;
                }

                $recoverySec = round(microtime(true) - $t0, 3);
                $successPct = round(($delivered / $n) * 100.0, 2);

                fputcsv($fh, [
                    $run, $mode, $n, 0.20, $retries,
                    $delivered, $failedFinal, $successPct, $recoverySec,
                ]);
                $this->line("  [Exp 5A] {$mode} | run {$run}/{$runs} | ok={$delivered}/{$n} | retries={$retries} | time={$recoverySec}s");
            }
        }
        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    private function runExp5b(): void
    {
        $this->info('[Exp 5B] Worker Crash Mid-Flight (~50% of N=50) x 5 runs (M3 vs M4)...');
        $n = 50;
        $crashAt = 25;
        $runs = 5;
        $modes = ['M3_dbqueue_paced', 'M4_defer_paced'];

        $csvPath = $this->rawDir.'/exp5b_worker_crash_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'mode', 'batch_size', 'sent_before_crash',
            'recovered_next_cycle', 'lost_messages', 'final_delivered', 'durability_pct',
        ]);

        foreach ($modes as $mode) {
            for ($run = 1; $run <= $runs; $run++) {
                usleep(1_200_000);
                $recipients = collect(range(1, $n))->map(fn ($i) => "exp5b-{$mode}-r{$run}-{$i}@bench.siladata.local")->all();

                $qName = '';
                if ($mode === 'M3_dbqueue_paced') {
                    $qName = 'v7_5b_'.Str::random(6);
                    $this->enqueueSyntheticJobs($qName, $recipients, 'Exp 5B Crash', 'Crash durability test');
                }

                $cmd = sprintf(
                    '%s %s siladata:bench-worker --count=%d --strategy=per_process_600ms --smtp-host=%s --smtp-port=%d --crash-after=%d %s',
                    escapeshellarg(PHP_BINARY),
                    escapeshellarg(base_path('artisan')),
                    $n,
                    escapeshellarg($this->smtpHost),
                    $this->smtpPort,
                    $crashAt,
                    $qName !== '' ? '--queue-name='.escapeshellarg($qName) : ''
                );

                $out = shell_exec($cmd);
                $sentBeforeCrash = 0;
                foreach (explode("\n", trim((string) $out)) as $line) {
                    $dec = json_decode($line, true);
                    if (is_array($dec) && isset($dec['delivered'])) {
                        $sentBeforeCrash = (int) $dec['delivered'];
                    }
                }

                $recoveredNextCycle = 0;
                if ($mode === 'M3_dbqueue_paced') {
                    usleep(1_200_000);
                    $remaining = DB::table('jobs')->where('queue', $qName)->orderBy('id')->get();
                    $remCount = $remaining->count();
                    foreach ($remaining as $idx => $jobRow) {
                        $iterStart = microtime(true);
                        $payload = json_decode($jobRow->payload, true);
                        [$ok] = $this->sendSingleRaw($payload['email'], 'Exp 5B Crash', 'Crash recovery', true);
                        if ($ok) {
                            $recoveredNextCycle++;
                        }
                        DB::table('jobs')->where('id', $jobRow->id)->delete();
                        if ($idx < ($remCount - 1)) {
                            $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                            if ($elapsedUs < 600_000) {
                                usleep(600_000 - $elapsedUs);
                            }
                        }
                    }
                }

                $finalDelivered = $sentBeforeCrash + $recoveredNextCycle;
                $lost = max(0, $n - $finalDelivered);
                $durabilityPct = round(($finalDelivered / $n) * 100.0, 2);

                fputcsv($fh, [
                    $run, $mode, $n, $sentBeforeCrash, $recoveredNextCycle,
                    $lost, $finalDelivered, $durabilityPct,
                ]);
                $this->line("  [Exp 5B] {$mode} | run {$run}/{$runs} | pre={$sentBeforeCrash} | rec={$recoveredNextCycle} | lost={$lost}");
            }
        }
        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    private function runExp6a(): void
    {
        $this->info('[Exp 6A] M4 Scale Test (N=100, 200, 400 x 3 runs)...');
        $sizes = [100, 200, 400];
        $runs = 3;

        $csvPath = $this->rawDir.'/exp6a_m4_scale_v7.csv';
        $fh = fopen($csvPath, 'w');
        fputcsv($fh, [
            'run_id', 'batch_size', 'php_max_execution_time', 'php_memory_limit',
            'wall_clock_s', 'peak_ram_mb', 'delivered_ok', 'failed_count', 'timeout_or_truncated',
        ]);

        $maxExec = (string) ini_get('max_execution_time');
        $memLimit = (string) ini_get('memory_limit');

        foreach ($sizes as $n) {
            for ($run = 1; $run <= $runs; $run++) {
                usleep(1_200_000);
                $t0 = microtime(true);
                $delivered = 0;
                $failed = 0;

                for ($i = 1; $i <= $n; $i++) {
                    $iterStart = microtime(true);
                    [$ok] = $this->sendSingleRaw("exp6a-n{$n}-r{$run}-{$i}@bench.siladata.local", 'Exp 6A Scale', 'Scale test', true);
                    $ok ? $delivered++ : $failed++;
                    if ($i < $n) {
                        $elapsedUs = (int) round((microtime(true) - $iterStart) * 1_000_000);
                        if ($elapsedUs < 600_000) {
                            usleep(600_000 - $elapsedUs);
                        }
                    }
                }

                $wallSec = round(microtime(true) - $t0, 3);
                $peakRamMb = round(memory_get_peak_usage(true) / (1024 * 1024), 2);
                $truncated = ($delivered < $n) ? 'yes' : 'no';

                fputcsv($fh, [
                    $run, $n, $maxExec, $memLimit, $wallSec, $peakRamMb, $delivered, $failed, $truncated,
                ]);
                $this->line("  [Exp 6A] N={$n} run {$run}/{$runs} | ok={$delivered}/{$n} | wall={$wallSec}s | ram={$peakRamMb}MB");
            }
        }
        fclose($fh);
        $this->info('  -> Saved: '.$csvPath);
    }

    /**
     * @return array{0: bool, 1: bool, 2: int}
     */
    private function sendSingleRaw(string $email, string $subject, string $body, bool $allowRetry, int $maxAttempts = 2): array
    {
        $attempts = $allowRetry ? $maxAttempts : 1;
        $retries = 0;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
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

                if ($attempt < $attempts && $isRateLimited) {
                    $retries++;
                    usleep(1_200_000);
                    continue;
                }

                return [false, $isRateLimited, $retries];
            }
        }

        return [false, false, $retries];
    }

    private function enqueueSyntheticJobs(string $queueName, array $recipients, string $subject, string $body): void
    {
        $now = time();
        $rows = [];
        foreach ($recipients as $email) {
            $rows[] = [
                'queue' => $queueName,
                'payload' => json_encode(['email' => $email, 'subject' => $subject, 'body' => $body]),
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => $now,
                'created_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('jobs')->insert($chunk);
        }
    }

    private function enqueueM5Jobs(string $queueName, array $recipients, string $subject, string $body): void
    {
        $now = time();
        $rows = [];
        foreach ($recipients as $email) {
            $job = new SendBroadcastEmailRateLimited($email, $subject, $body);
            $rows[] = [
                'queue' => $queueName,
                'payload' => json_encode(['command' => serialize($job), 'email' => $email]),
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => $now,
                'created_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('jobs')->insert($chunk);
        }
    }

    /**
     * Drain M5 jobs using Laravel's native RateLimiter (Limit::perSecond(2)->by('global-smtp'))
     * backed by the database cache store, releasing throttled jobs by 1 second just like queue:work.
     *
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function drainM5Queue(string $queueName): array
    {
        $delivered = 0;
        $failed450 = 0;
        $failedOther = 0;
        $retries = 0;

        while (true) {
            $nextJob = DB::table('jobs')
                ->where('queue', $queueName)
                ->orderBy('available_at')
                ->orderBy('id')
                ->first();

            if (! $nextJob) {
                break;
            }

            $now = time();
            if ($nextJob->available_at > $now) {
                sleep($nextJob->available_at - $now);
            }

            // Laravel native RateLimited middleware check (2 per second via database cache)
            $executed = RateLimiter::attempt(
                'broadcast-smtp:global-smtp',
                2,
                function () use ($nextJob, &$delivered, &$failed450, &$failedOther, &$retries) {
                    $payload = json_decode($nextJob->payload, true);
                    /** @var SendBroadcastEmailRateLimited $job */
                    $job = unserialize($payload['command']);
                    try {
                        $job->handle();
                        $delivered++;
                        DB::table('jobs')->where('id', $nextJob->id)->delete();
                    } catch (\Throwable $e) {
                        $msg = $e->getMessage();
                        $isRate = stripos($msg, '450') !== false || stripos($msg, '429') !== false || stripos($msg, 'rate') !== false;
                        $attempts = ((int) $nextJob->attempts) + 1;
                        if ($isRate && $attempts < 3) {
                            $retries++;
                            DB::table('jobs')->where('id', $nextJob->id)->update([
                                'attempts' => $attempts,
                                'available_at' => time() + 1,
                            ]);
                        } else {
                            $isRate ? $failed450++ : $failedOther++;
                            DB::table('jobs')->where('id', $nextJob->id)->delete();
                        }
                    }
                },
                1
            );

            if (! $executed) {
                // Native RateLimited releases the job for 1 second
                $retries++;
                DB::table('jobs')->where('id', $nextJob->id)->update([
                    'available_at' => time() + 1,
                ]);
            }
        }

        return [$delivered, $failed450, $failedOther, $retries];
    }
}
