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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BroadcastController extends Controller
{
    public function index(Request $request)
    {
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

        $query = User::query()->where('role', '!=', UserRole::Admin);

        if ($request->recipient_type === 'perti') {
            $query->where('role', UserRole::Perti);
        } elseif ($request->recipient_type === 'prodi') {
            $query->where('role', UserRole::Prodi);
        }

        $users = $query->get();
        $actorName = $request->user()?->name ?? 'Administrator';

        $dbCount = 0;
        $emailCount = 0;

        foreach ($users as $user) {
            try {
                $user->notify(new AccreditationActivityNotification(
                    eventType: 'admin_broadcast',
                    title: $request->subject,
                    message: $request->message,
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

            if (! empty($user->email)) {
                SendBroadcastEmail::dispatch($user->email, $request->subject, $request->message);
                $emailCount++;
            }
        }

        if (Schema::hasTable('broadcast_logs')) {
            BroadcastLog::query()->create([
                'sender_id' => $request->user()?->id,
                'recipient_type' => $request->recipient_type,
                'subject' => $request->subject,
                'message' => $request->message,
                'recipient_count' => $dbCount,
                'email_queued_count' => $emailCount,
            ]);
        }

        return redirect()
            ->route('admin.broadcast.index')
            ->with('success', "Notifikasi berhasil dikirim ke {$dbCount} akun di lonceng notifikasi web dan {$emailCount} antrean email.");
    }
}
