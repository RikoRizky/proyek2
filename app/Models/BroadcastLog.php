<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_id',
        'recipient_type',
        'subject',
        'message',
        'recipient_count',
        'email_queued_count',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipientLabel(): string
    {
        return match ($this->recipient_type) {
            'perti' => 'Perguruan Tinggi (Perti)',
            'prodi' => 'Program Studi (Prodi)',
            default => 'Semua Pengguna (Perti & Prodi)',
        };
    }
}
