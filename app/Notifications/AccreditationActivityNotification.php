<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccreditationActivityNotification extends Notification
{
    /**
     * @param  array<int, string>  $channels
     * @param  array<string, mixed>  $extraData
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
        public array $channels = ['database'],
        public array $extraData = []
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
            'validation' => '[Perlu Validasi]',
            default => '[Info Akreditasi]',
        };

        return (new MailMessage)
            ->subject("{$prefix} {$this->title} - SILADATA")
            ->view('emails.accreditation_activity', [
                'notifiable' => $notifiable,
                'eventType' => $this->eventType,
                'title' => $this->title,
                'messageText' => $this->message,
                'url' => $this->url,
                'actorName' => $this->actorName,
                'statusBadge' => $this->statusBadge,
                'notes' => $this->notes,
                'moduleName' => $this->moduleName,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return array_merge($this->extraData, [
            'event_type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'actor_name' => $this->actorName,
            'status_badge' => $this->statusBadge,
            'notes' => $this->notes,
            'module_name' => $this->moduleName,
        ]);
    }
}
