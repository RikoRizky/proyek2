@extends('emails.layouts.siladata', [
    'pageTitle' => ($subjectText ?? 'Pengumuman Penting') . ' - SILADATA',
    'kickerText' => 'PENGUMUMAN · SILADATA',
    'headingText' => $subjectText ?? 'Pengumuman Penting',
])

@section('content')
    <div style="background-color: #FAF7F2; border: 1px solid #E5DFD3; border-left: 4px solid #B34728; border-radius: 12px; padding: 20px 22px; margin-bottom: 26px;">
        <div style="font-size: 15px; line-height: 1.7; color: #141E28; margin: 0;">{!! nl2br(e($messageContent)) !!}</div>
    </div>

    <div style="text-align: left; margin: 8px 0 4px 0;">
        <a href="{{ config('app.url', 'https://siladata.my.id') }}" style="display: inline-block; background-color: #B34728; background-image: linear-gradient(135deg, #B34728 0%, #96371B 100%); color: #FFFFFF; padding: 12px 24px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; text-align: center; box-shadow: 0 6px 16px -4px rgba(179, 71, 40, 0.35);">
            Buka Portal SILADATA &rarr;
        </a>
    </div>
@endsection
