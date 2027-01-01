<?php

/**
 * Real HTTP verification for M4 (BroadcastController::send + Laravel defer()) at N = 50 x 10 runs.
 * Requires local HTTP server running on 127.0.0.1:8099 with MAIL_PORT=2530 pointing to mock_resend_smtp.py.
 */
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$rawDir = storage_path('benchmarks/v7_raw');
if (! is_dir($rawDir)) {
    mkdir($rawDir, 0755, true);
}

$baseUrl = 'http://127.0.0.1:8099';
$cookieFile = sys_get_temp_dir().'/siladata_http_bench_cookies.txt';
@unlink($cookieFile);

// Create 1 temporary admin + 50 temporary prodi recipients
$adminEmail = 'bench-http-admin-'.Str::random(5).'@bench.local';
$adminPass = 'BenchAdmin123!';
$admin = User::create([
    'name' => 'Bench HTTP Admin',
    'email' => $adminEmail,
    'password' => Hash::make($adminPass),
    'role' => UserRole::Admin,
    'email_verified_at' => now(),
]);

$prodiIds = [];
for ($i = 1; $i <= 50; $i++) {
    $u = User::create([
        'name' => "Bench HTTP Prodi {$i}",
        'email' => "bench-http-prodi-{$i}-".Str::random(4).'@bench.local',
        'password' => Hash::make('Secret123!'),
        'role' => UserRole::Prodi,
        'email_verified_at' => now(),
    ]);
    $prodiIds[] = $u->id;
}

try {
    // 1. Fetch login page & CSRF token
    $ch = curl_init("{$baseUrl}/login");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
    ]);
    $loginHtml = curl_exec($ch);
    curl_close($ch);

    if (! preg_match('/name="_token"\s+value="([^"]+)"/', (string) $loginHtml, $m)) {
        throw new \RuntimeException('Failed to extract CSRF token from /login');
    }
    $csrf = $m[1];

    // 2. Authenticate as Admin
    $ch = curl_init("{$baseUrl}/login");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_POSTFIELDS => http_build_query([
            '_token' => $csrf,
            'email' => $adminEmail,
            'password' => $adminPass,
        ]),
    ]);
    curl_exec($ch);
    curl_close($ch);

    $csvPath = $rawDir.'/exp1_http_real_m4.csv';
    $fh = fopen($csvPath, 'w');
    fputcsv($fh, ['run_id', 'http_code', 'ttfb_ms', 'curl_total_ms', 'target_recipients']);

    for ($run = 1; $run <= 10; $run++) {
        // Get fresh CSRF from /admin/broadcast
        $ch = curl_init("{$baseUrl}/admin/broadcast");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile,
        ]);
        $bcHtml = curl_exec($ch);
        curl_close($ch);

        preg_match('/name="_token"\s+value="([^"]+)"/', (string) $bcHtml, $m2);
        $bcCsrf = $m2[1] ?? $csrf;

        $ch = curl_init("{$baseUrl}/admin/broadcast");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile,
            CURLOPT_POSTFIELDS => http_build_query([
                '_token' => $bcCsrf,
                'recipient_type' => 'prodi',
                'subject' => "HTTP Real M4 Run {$run}",
                'message' => 'Verifikasi HTTP nyata BroadcastController::send + defer()',
            ]),
        ]);
        curl_exec($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        $httpCode = (int) ($info['http_code'] ?? 0);
        $ttfbMs = round(((float) ($info['starttransfer_time'] ?? 0)) * 1000.0, 2);
        $totalMs = round(((float) ($info['total_time'] ?? 0)) * 1000.0, 2);

        fputcsv($fh, [$run, $httpCode, $ttfbMs, $totalMs, 50]);
        echo sprintf("  [HTTP M4] run %2d/10 | code=%d | TTFB=%.2f ms | total=%.2f ms\n", $run, $httpCode, $ttfbMs, $totalMs);
        usleep(1_200_000);
    }

    fclose($fh);
    echo "Saved real HTTP M4 CSV: {$csvPath}\n";
} finally {
    DB::table('notifications')->whereIn('notifiable_id', $prodiIds)->delete();
    DB::table('broadcast_logs')->where('sender_id', $admin->id)->delete();
    User::whereIn('id', $prodiIds)->delete();
    $admin->delete();
    @unlink($cookieFile);
}
