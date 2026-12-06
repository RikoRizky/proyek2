<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use Illuminate\Support\Facades\Log;

class NotificationDispatcher
{
    /**
     * Mengirim notifikasi ke database (real-time di dashboard web) dan email secara aman.
     * Pengiriman email dibungkus try-catch agar kegagalan koneksi SMTP tidak mengganggu alur utama.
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
        ?string $moduleName = null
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
                channels: ['database']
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
                    c˜hannels: ['mail']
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
}
