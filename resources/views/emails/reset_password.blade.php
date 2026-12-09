@extends('emails.layouts.siladata', [
    'pageTitle' => 'Atur Ulang Sandi - SILADATA',
    'kickerText' => 'KEAMANAN AKUN · SILADATA',
    'headingText' => 'Atur Ulang Sandi Anda',
])

@section('content')
    <p style="font-size: 15px; margin: 0 0 14px 0; color: #223142;">
        Halo <strong style="color: #141E28;">{{ $notifiable->name }}</strong>,
    </p>

    <p style="font-size: 15px; margin: 0 0 26px 0; color: #223142; line-height: 1.65;">
        Anda menerima email ini karena kami menerima permintaan atur ulang sandi (<em>reset password</em>) untuk akun SILADATA Anda.
    </p>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ $url }}" style="display: inline-block; background-color: #B34728; background-image: linear-gradient(135deg, #B34728 0%, #96371B 100%); color: #FFFFFF; padding: 14px 32px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 15px; text-align: center; box-shadow: 0 6px 16px -4px rgba(179, 71, 40, 0.35);">
            Atur Ulang Sandi
        </a>
    </div>

    <p style="font-size: 14px; margin: 0 0 14px 0; color: #2C3B4D;">
        Tautan atur ulang sandi ini akan kedaluwarsa dalam <strong style="color: #141E28;">{{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} menit</strong>.
    </p>

    <p style="font-size: 14px; margin: 0 0 24px 0; color: #5B6878;">
        Jika Anda tidak melakukan permintaan atur ulang sandi, abaikan email ini dan akun Anda tetap aman.
    </p>

    <div style="margin-top: 22px; padding: 16px 18px; background-color: #FAF7F2; border: 1px solid #E5DFD3; border-radius: 12px;">
        <p style="font-size: 12px; color: #5B6878; word-break: break-all; margin: 0; line-height: 1.6;">
            Jika tombol <strong>"Atur Ulang Sandi"</strong> tidak berfungsi, salin dan tempel tautan berikut ke peramban (browser) Anda:<br>
            <a href="{{ $url }}" style="color: #B34728; text-decoration: underline;">{{ $url }}</a>
        </p>
    </div>
@endsection
