@php
    $badgeConfig = match ($statusBadge ?? 'info') {
        'revision' => [
            'kicker' => 'PERLU REVISI · SILADATA',
            'label' => 'Perlu Revisi',
            'bg' => '#FEF2F2',
            'border' => '#FECACA',
            'text' => '#B91C1C',
            'accent' => '#DC2626',
        ],
        'approved' => [
            'kicker' => 'VALIDASI DOKUMEN · SILADATA',
            'label' => 'Disetujui',
            'bg' => '#ECFDF5',
            'border' => '#A7F3D0',
            'text' => '#047857',
            'accent' => '#10B981',
        ],
        'validation' => [
            'kicker' => 'PERLU VALIDASI · SILADATA',
            'label' => 'Menunggu Validasi Perti',
            'bg' => '#FFFBEB',
            'border' => '#FDE68A',
            'text' => '#B45309',
            'accent' => '#D97706',
        ],
        default => [
            'kicker' => 'AKTIVITAS AKREDITASI · SILADATA',
            'label' => 'Info Akreditasi',
            'bg' => '#FDF3EE',
            'border' => '#F3D1C4',
            'text' => '#B34728',
            'accent' => '#B34728',
        ],
    };
@endphp

@extends('emails.layouts.siladata', [
    'pageTitle' => ($title ?? 'Notifikasi Akreditasi') . ' - SILADATA',
    'kickerText' => $badgeConfig['kicker'],
    'headingText' => $title ?? 'Notifikasi Akreditasi',
])

@section('content')
    <p style="font-size: 15px; margin: 0 0 16px 0; color: #223142;">
        Halo <strong style="color: #141E28;">{{ $notifiable->name ?? 'Pengguna SILADATA' }}</strong>,
    </p>

    <div style="margin-bottom: 18px;">
        <span style="display: inline-block; background-color: {{ $badgeConfig['bg'] }}; border: 1px solid {{ $badgeConfig['border'] }}; color: {{ $badgeConfig['text'] }}; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 9999px;">
            {{ $badgeConfig['label'] }}
        </span>
        @if(!empty($moduleName))
            <span style="display: inline-block; background-color: #F7F4EC; border: 1px solid #DDD5C7; color: #223142; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 9999px; margin-left: 6px;">
                {{ $moduleName }}
            </span>
        @endif
    </div>

    <div style="background-color: #FAF7F2; border: 1px solid #E5DFD3; border-left: 4px solid {{ $badgeConfig['accent'] }}; border-radius: 12px; padding: 18px 20px; margin-bottom: 20px;">
        <p style="font-size: 15px; line-height: 1.65; color: #141E28; margin: 0;">{!! nl2br(e($messageText ?? '')) !!}</p>
        @if(!empty($actorName))
            <p style="font-size: 12px; color: #5B6878; margin: 10px 0 0 0;">
                Oleh: <strong style="color: #223142;">{{ $actorName }}</strong>
            </p>
        @endif
    </div>

    @if(!empty($notes))
        <div style="background-color: #FFFBEB; border: 1px solid #FDE68A; border-radius: 12px; padding: 16px 18px; margin-bottom: 24px;">
            <p style="font-size: 11px; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: #B45309; margin: 0 0 6px 0;">
                Catatan Validasi / Revisi
            </p>
            <div style="font-size: 14px; line-height: 1.65; color: #78350F; margin: 0;">{!! nl2br(e($notes)) !!}</div>
        </div>
    @endif

    @if(!empty($url))
        <div style="text-align: left; margin: 24px 0 16px 0;">
            <a href="{{ $url }}" style="display: inline-block; background-color: #B34728; background-image: linear-gradient(135deg, #B34728 0%, #96371B 100%); color: #FFFFFF; padding: 13px 26px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; text-align: center; box-shadow: 0 6px 16px -4px rgba(179, 71, 40, 0.35);">
                Buka di SILADATA &rarr;
            </a>
        </div>
    @endif

    <p style="font-size: 13px; color: #6B7280; margin: 16px 0 0 0;">
        Notifikasi ini dikirim secara otomatis oleh Sistem Layanan Dokumen Akreditasi (SILADATA).
    </p>
@endsection
