<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Prodi;
use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use App\Support\UploadProgress;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotificationDispatcher
{
    /**
     * Event types yang dikonsolidasikan menjadi 1 notifikasi ringkas per Prodi pada akun Perti.
     *
     * @var list<string>
     */
    public const PERTI_VALIDATION_EVENTS = [
        'prodi_needs_validation',
        'submission_uploaded',
        'lkps_submitted',
    ];

    /**
     * Mengirim notifikasi ke database (real-time di dashboard web) dan email secara aman.
     * Pengiriman email dibungkus try-catch agar kegagalan koneksi SMTP tidak mengganggu alur utama.
     *
     * @param  array<string, mixed>  $extraData
     */
    public function send(
        ?User $recipient,
        string $eventType,
        string $title,
        string $message,
        string $url,
        string $actorName = 'Sistem SILADATA',
        string $statusBadge = 'info',
        ?string $notes = null,
        ?string $moduleName = null,
        array $extraData = []
    ): void {
        if (! $recipient) {
            return;
        }

        // 1. Simpan ke database untuk dashboard web real-time
        try {
            $recipient->notify(new AccreditationActivityNotification(
                eventType: $eventType,
                title: $title,
                message: $message,
                url: $url,
                actorName: $actorName,
                statusBadge: $statusBadge,
                notes: $notes,
                moduleName: $moduleName,
                channels: ['database'],
                extraData: $extraData
            ));
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan notifikasi database.', [
                'recipient_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Kirim ke email jika penerima memiliki alamat email
        if (! empty($recipient->email)) {
            try {
                $recipient->notify(new AccreditationActivityNotification(
                    eventType: $eventType,
                    title: $title,
                    message: $message,
                    url: $url,
                    actorName: $actorName,
                    statusBadge: $statusBadge,
                    notes: $notes,
                    moduleName: $moduleName,
                    channels: ['mail'],
                    extraData: $extraData
                ));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email notifikasi.', [
                    'recipient_id' => $recipient->id,
                    'email' => $recipient->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Mengirim / memperbarui 1 notifikasi validasi ringkas per Prodi untuk akun Perti.
     * Tidak memecah per dokumen A, B, C, D agar daftar notifikasi Perti tetap bersih dan ringkas.
     */
    public function notifyPertiProdiValidation(?User $prodiUser, bool $sendEmail = true): void
    {
        if (! $prodiUser) {
            return;
        }

        $prodi = $prodiUser->prodiProfile?->loadMissing('perti.user');
        $pertiUser = $prodi?->perti?->user;

        if (! $prodi || ! $pertiUser) {
            return;
        }

        $progress = UploadProgress::forUnit($prodiUser);
        $totalPending = (int) ($progress['pending_validation'] ?? 0);
        $ledPending = (int) ($progress['led_pending_validation'] ?? 0);
        $lkpsPending = (int) ($progress['lkps_pending_validation'] ?? 0);

        // Bersihkan notifikasi validasi sebelumnya milik Prodi ini agar selalu tersisa 1 baris per Prodi
        $this->deleteProdiValidationNotifications($pertiUser, (int) $prodi->id, $prodiUser->name);

        if ($totalPending <= 0) {
            $this->clearEmailThrottle($pertiUser->id, $prodi->id);
            return;
        }

        [$title, $message, $url, $extraData] = $this->buildProdiValidationPayload(
            $prodi,
            $prodiUser,
            $totalPending,
            $ledPending,
            $lkpsPending
        );

        try {
            $pertiUser->notify(new AccreditationActivityNotification(
                eventType: 'prodi_needs_validation',
                title: $title,
                message: $message,
                url: $url,
                actorName: $prodiUser->name,
                statusBadge: 'validation',
                notes: null,
                moduleName: 'Perlu Validasi',
                channels: ['database'],
                extraData: $extraData
            ));
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan notifikasi validasi Prodi.', [
                'perti_id' => $pertiUser->id,
                'prodi_id' => $prodi->id,
                'error' => $e->getMessage(),
            ]);
        }

        if ($sendEmail && ! empty($pertiUser->email)) {
            $throttleKey = $this->emailThrottleKey($pertiUser->id, $prodi->id);
            if (Cache::add($throttleKey, true, now()->addMinutes(10))) {
                try {
                    $pertiUser->notify(new AccreditationActivityNotification(
                        eventType: 'prodi_needs_validation',
                        title: $title,
                        message: $message,
                        url: $url,
                        actorName: $prodiUser->name,
                        statusBadge: 'validation',
                        notes: null,
                        moduleName: 'Perlu Validasi',
                        channels: ['mail'],
                        extraData: $extraData
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim email notifikasi validasi Prodi.', [
                        'perti_id' => $pertiUser->id,
                        'email' => $pertiUser->email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * Memperbarui angka sisa antrean validasi Prodi di lonceng Perti setelah Perti memvalidasi item.
     * Jika seluruh pengajuan Prodi sudah selesai divalidasi (0 pending), notifikasi otomatis dihapus/dibersihkan.
     */
    public function refreshPertiProdiValidationState(?Prodi $prodi): void
    {
        if (! $prodi) {
            return;
        }

        $prodi->loadMissing(['user', 'perti.user']);
        $prodiUser = $prodi->user;
        $pertiUser = $prodi->perti?->user;

        if (! $prodiUser || ! $pertiUser || ! Schema::hasTable('notifications')) {
            return;
        }

        $progress = UploadProgress::forUnit($prodiUser);
        $totalPending = (int) ($progress['pending_validation'] ?? 0);
        $ledPending = (int) ($progress['led_pending_validation'] ?? 0);
        $lkpsPending = (int) ($progress['lkps_pending_validation'] ?? 0);

        if ($totalPending <= 0) {
            $this->deleteProdiValidationNotifications($pertiUser, (int) $prodi->id, $prodiUser->name);
            $this->clearEmailThrottle($pertiUser->id, $prodi->id);
            return;
        }

        [$title, $message, $url, $extraData] = $this->buildProdiValidationPayload(
            $prodi,
            $prodiUser,
            $totalPending,
            $ledPending,
            $lkpsPending
        );

        $existing = $this->findProdiValidationNotifications($pertiUser, (int) $prodi->id, $prodiUser->name);

        if ($existing->isEmpty()) {
            $this->notifyPertiProdiValidation($prodiUser, sendEmail: false);
            return;
        }

        // Pertahankan baris terbaru (beserta status read_at-nya agar tidak memunculkan toast ulang ke Perti sendiri)
        $primary = $existing->first();
        if ($existing->count() > 1) {
            $pertiUser->notifications()
                ->whereIn('id', $existing->slice(1)->pluck('id'))
                ->delete();
        }

        $primary->update([
            'data' => array_merge(is_array($primary->data) ? $primary->data : [], $extraData, [
                'event_type' => 'prodi_needs_validation',
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'actor_name' => $prodiUser->name,
                'status_badge' => 'validation',
                'module_name' => 'Perlu Validasi',
            ]),
        ]);
    }

    /**
     * Sinkronisasi otomatis lonceng Perti agar:
     * 1) Notifikasi lama yang terpecah per dokumen A,B,C,D digabung jadi 1 per Prodi.
     * 2) Prodi yang saat ini memiliki pengajuan menunggu validasi pasti muncul di lonceng Perti.
     * 3) Prodi yang sudah 0 pending otomatis bersih dari antrean notifikasi validasi.
     */
    public function syncPertiValidationNotifications(User $pertiUser): void
    {
        if ($pertiUser->role !== UserRole::Perti || ! Schema::hasTable('notifications')) {
            return;
        }

        $pertiProfile = $pertiUser->pertiProfile;
        if (! $pertiProfile) {
            return;
        }

        $prodis = Prodi::query()
            ->where('perti_id', $pertiProfile->id)
            ->with('user')
            ->get();

        foreach ($prodis as $prodi) {
            if (! $prodi->user) {
                continue;
            }

            $prodiUser = $prodi->user;
            $progress = UploadProgress::forUnit($prodiUser);
            $totalPending = (int) ($progress['pending_validation'] ?? 0);
            $ledPending = (int) ($progress['led_pending_validation'] ?? 0);
            $lkpsPending = (int) ($progress['lkps_pending_validation'] ?? 0);

            $existing = $this->findProdiValidationNotifications($pertiUser, (int) $prodi->id, $prodiUser->name);

            if ($totalPending <= 0) {
                if ($existing->isNotEmpty()) {
                    $pertiUser->notifications()->whereIn('id', $existing->pluck('id'))->delete();
                }
                continue;
            }

            [$title, $message, $url, $extraData] = $this->buildProdiValidationPayload(
                $prodi,
                $prodiUser,
                $totalPending,
                $ledPending,
                $lkpsPending
            );

            if ($existing->isEmpty()) {
                // Buat 1 notifikasi ringkas unread untuk Prodi yang sedang menunggu validasi
                $this->notifyPertiProdiValidation($prodiUser, sendEmail: false);
                continue;
            }

            $primary = $existing->first();
            if ($existing->count() > 1) {
                $pertiUser->notifications()
                    ->whereIn('id', $existing->slice(1)->pluck('id'))
                    ->delete();
            }

            $prevData = is_array($primary->data) ? $primary->data : [];
            $prevEvent = $prevData['event_type'] ?? '';
            $prevCount = (int) ($prevData['pending_count'] ?? 0);

            if ($prevEvent !== 'prodi_needs_validation' || $prevCount !== $totalPending) {
                $updates = [
                    'data' => array_merge($prevData, $extraData, [
                        'event_type' => 'prodi_needs_validation',
                        'title' => $title,
                        'message' => $message,
                        'url' => $url,
                        'actor_name' => $prodiUser->name,
                        'status_badge' => 'validation',
                        'module_name' => 'Perlu Validasi',
                    ]),
                ];

                // Jika jumlah item yang perlu divalidasi bertambah, tandai kembali sebagai unread
                if ($totalPending > $prevCount && $prevCount > 0) {
                    $updates['read_at'] = null;
                }

                $primary->update($updates);
            }
        }
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: array<string, mixed>}
     */
    private function buildProdiValidationPayload(
        Prodi $prodi,
        User $prodiUser,
        int $totalPending,
        int $ledPending,
        int $lkpsPending
    ): array {
        $parts = [];
        if ($ledPending > 0) {
            $parts[] = "{$ledPending} Dokumen LED";
        }
        if ($lkpsPending > 0) {
            $parts[] = "{$lkpsPending} Tabel LKPS";
        }
        $breakdown = ! empty($parts) ? implode(' & ', $parts) : "{$totalPending} pengajuan";

        $title = "{$prodiUser->name} Perlu Divalidasi";
        $message = "Terdapat {$totalPending} pengajuan ({$breakdown}) yang menunggu pemeriksaan & validasi Perti.";
        $url = route('perti.prodis.progress', $prodi->id);

        $extraData = [
            'prodi_id' => (int) $prodi->id,
            'pending_count' => $totalPending,
            'led_pending' => $ledPending,
            'lkps_pending' => $lkpsPending,
        ];

        return [$title, $message, $url, $extraData];
    }

    private function findProdiValidationNotifications(User $pertiUser, int $prodiId, string $prodiName)
    {
        if (! Schema::hasTable('notifications')) {
            return collect();
        }

        return $pertiUser->notifications()
            ->latest()
            ->get()
            ->filter(function ($notif) use ($prodiId, $prodiName) {
                $data = is_array($notif->data) ? $notif->data : [];
                $eventType = $data['event_type'] ?? '';
                if (! in_array($eventType, self::PERTI_VALIDATION_EVENTS, true)) {
                    return false;
                }

                if (isset($data['prodi_id'])) {
                    return (int) $data['prodi_id'] === $prodiId;
                }

                return ($data['actor_name'] ?? '') === $prodiName;
            })
            ->values();
    }

    private function deleteProdiValidationNotifications(User $pertiUser, int $prodiId, string $prodiName): void
    {
        $existing = $this->findProdiValidationNotifications($pertiUser, $prodiId, $prodiName);
        if ($existing->isNotEmpty()) {
            $pertiUser->notifications()->whereIn('id', $existing->pluck('id'))->delete();
        }
    }

    private function emailThrottleKey(int $pertiUserId, int $prodiId): string
    {
        return "perti_prodi_val_mail:{$pertiUserId}:{$prodiId}";
    }

    private function clearEmailThrottle(int $pertiUserId, int $prodiId): void
    {
        Cache::forget($this->emailThrottleKey($pertiUserId, $prodiId));
    }
}
