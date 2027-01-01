<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Jobs\SendBroadcastEmail;
use App\Models\BroadcastLog;
use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BroadcastController extends Controller
{
    public function index(Request $request)
    {
        $this->purgeStuckBroadcastJobs();

        $filter = (string) $request->query('filter', '');

        if (! Schema::hasTable('broadcast_logs')) {
            return view('admin.broadcast.index', [
                'broadcastLogs' => new LengthAwarePaginator([], 0, 10),
                'filter' => $filter,
                'totalBroadcasts' => 0,
                'totalRecipientsNotified' => 0,
            ]);
        }

        $broadcastLogs = BroadcastLog::query()
            ->with('sender:id,name')
            ->when(in_array($filter, ['all', 'perti', 'prodi'], true), fn ($q) => $q->where('recipient_type', $filter))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.broadcast.index', [
            'broadcastLogs' => $broadcastLogs,
            'filter' => $filter,
            'totalBroadcasts' => BroadcastLog::query()->count(),
            'totalRecipientsNotified' => (int) BroadcastLog::query()->sum('recipient_count'),
        ]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'recipient_type' => 'required|in:all,perti,prodi',
        ]);

        // Pastikan pengiriman massal via SMTP tidak terputus di shared hosting (Hostinger)
        @ignore_user_abort(true);
        @set_time_limit(180);

        // Bersihkan antrean SendBroadcastEmail lama yang sempat tersangkut di tabel jobs
        $this->purgeStuckBroadcastJobs();

        $query = User::query()->where('role', '!=', UserRole::Admin);

        if ($request->recipient_type === 'perti') {
            $query->where('role', UserRole::Perti);
        } elseif ($request->recipient_type === 'prodi') {
            $query->where('role', UserRole::Prodi);
        }

        $users = $query->get();
        $actorName = $request->user()?->name ?? 'Administrator';
        $subject = (string) $request->subject;
        $message = (string) $request->message;

        $dbCount = 0;

        // 1. Kirim seluruh notifikasi lonceng web real-time terlebih dahulu (instan < 50ms)
        foreach ($users as $user) {
            try {
                $user->notify(new AccreditationActivityNotification(
                    eventType: 'admin_broadcast',
                    title: $subject,
                    message: $message,
                    url: route('dashboard'),
                    actorName: $actorName,
                    statusBadge: 'info',
                    notes: null,
                    moduleName: 'Pengumuman Admin',
                    channels: ['database']
                ));
                $dbCount++;
            } catch (\Throwable $e) {
                Log::warning('Gagal menyimpan notifikasi broadcast ke database.', [
                    'recipient_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $emailRecipients = $users
            ->pluck('email')
            ->filter(fn ($email) => ! empty($email))
            ->unique()
            ->values();

        $emailTargetCount = $emailRecipients->count();
        $broadcastLogId = null;

        if (Schema::hasTable('broadcast_logs')) {
            $broadcastLog = BroadcastLog::query()->create([
                'sender_id' => $request->user()?->id,
                'recipient_type' => $request->recipient_type,
                'subject' => $subject,
                'message' => $message,
                'recipient_count' => $dbCount,
                'email_queued_count' => $emailTargetCount,
            ]);
            $broadcastLogId = $broadcastLog->id;
        }

        // 2. Jalankan pengiriman email SMTP di latar belakang SETELAH respons HTTP dikirim ke browser
        //    (memanfaatkan litespeed_finish_request() di Hostinger LiteSpeed / fastcgi_finish_request() di PHP-FPM)
        //    sehingga Admin tidak perlu menunggu loading dan bisa langsung berpindah menu dengan bebas,
        //    tanpa bergantung pada Cron CLI / QUEUE_CONNECTION=database.
        if ($emailTargetCount > 0) {
            defer(function () use ($emailRecipients, $subject, $message, $broadcastLogId) {
                @ignore_user_abort(true);
                @set_time_limit(300);

                $minIntervalMicros = 600_000; // 0.6 detik (~1.66 email/detik, aman di bawah limit 2/detik Resend)
                $isUnitTest = app()->runningUnitTests();
                $emailSentCount = 0;

                foreach ($emailRecipients as $idx => $email) {
                    $startedAt = microtime(true);

                    $sent = (new SendBroadcastEmail($email, $subject, $message))->handle();
                    if ($sent) {
                        $emailSentCount++;
                    }

                    if (! $isUnitTest && $idx < ($emailRecipients->count() - 1)) {
                        $elapsedMicros = (int) round((microtime(true) - $startedAt) * 1_000_000);
                        if ($elapsedMicros < $minIntervalMicros) {
                            usleep($minIntervalMicros - $elapsedMicros);
                        }
                    }
                }

                if ($broadcastLogId !== null && Schema::hasTable('broadcast_logs')) {
                    BroadcastLog::query()
                        ->whereKey($broadcastLogId)
                        ->update(['email_queued_count' => $emailSentCount]);
                }
            })->always();
        }

        $statusMessage = "Pengumuman berhasil dikirim ke {$dbCount} lonceng notifikasi web dan {$emailTargetCount} email sedang dikirim otomatis di latar belakang.";

        return redirect()
            ->route('admin.broadcast.index')
            ->with('success', $statusMessage);
    }

    public function destroy(BroadcastLog $broadcastLog)
    {
        $broadcastLog->delete();

        return redirect()
            ->route('admin.broadcast.index')
            ->with('success', 'Riwayat notifikasi berhasil dihapus.');
    }

    public function destroyAll(Request $request)
    {
        $scope = (string) $request->input('scope', 'all');
        $deleted = 0;

        if (Schema::hasTable('broadcast_logs')) {
            if ($scope === 'keep_7_days') {
                $deleted = BroadcastLog::query()
                    ->where('created_at', '<', now()->subDays(7))
                    ->delete();
                $msg = "Berhasil menghapus {$deleted} riwayat yang lebih lama dari 7 hari (menyisakan 1 minggu terakhir).";
            } elseif ($scope === 'keep_30_days') {
                $deleted = BroadcastLog::query()
                    ->where('created_at', '<', now()->subDays(30))
                    ->delete();
                $msg = "Berhasil menghapus {$deleted} riwayat yang lebih lama dari 30 hari (menyisakan 1 bulan terakhir).";
            } else {
                $deleted = BroadcastLog::query()->delete();
                $msg = "Seluruh riwayat notifikasi ({$deleted} catatan) berhasil dibersihkan.";
            }
        } else {
            $msg = 'Riwayat notifikasi berhasil dibersihkan.';
        }

        return redirect()
            ->route('admin.broadcast.index')
            ->with('success', $msg);
    }

    private function purgeStuckBroadcastJobs(): void
    {
        try {
            if (Schema::hasTable('jobs')) {
                DB::table('jobs')
                    ->where('payload', 'like', '%SendBroadcastEmail%')
                    ->delete();
            }
        } catch (\Throwable) {
            // Abaikan jika tabel jobs tidak digunakan
        }
    }
}
