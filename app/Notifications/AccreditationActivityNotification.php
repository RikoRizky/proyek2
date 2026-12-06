<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccreditationActivityNotification extends Notification
{
    /**
     * @param  array<int, string>  $channels
     */
    public function __construct(
        public string $eventType,
        public string $title,
        public string $message,
        public string $url,
        public string $actorName = 'Sistem SILADATA',
        public string $statusBadge = 'info',
        public ?string $notes = null,
        public ?string $moduleName = null,
        public array $channels = ['database']
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $prefix = match ($this->statusBadge) {
            'revision' => '[Perlu Revisi]',
            'approved' => '[Disetujui]',
            default => '[Info Akreditasi]',
        };

        $mail = (new MailMessage)
            ->subject("{$prefix} {$this->title} - SILADATA")
            ->greeting("Halo, {$notifiable->name}")
            ->line($this->message);

        if ($this->moduleName) {
            $mail->line("Modul / Kriteria: {$this->moduleName}");
        }

        if ($this->notes) {
            $mail->line('Catatan: '.$this->notes);
        }

        return $mail
            ->action('Buka di SILADATA', $this->url)
            ->line('Notifikasi ini dikirim secara otomatis oleh Sistem Layanan Dokumen Akreditasi (SILADATA).');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'actor_name' => $this->actorName,
            'status_badge' => $this->statusBadge,
            'notes' => $this->notes,
            'module_name' => $this->moduleName,
        ];
    }
}
