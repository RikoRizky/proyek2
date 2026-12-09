@extends('emails.layouts.siladata', [
    'pageTitle' => 'Pembayaran Berhasil - SILADATA',
    'kickerText' => 'TRANSAKSI · SILADATA',
    'headingText' => 'Pembayaran Berhasil',
])

@section('content')
    <p style="font-size: 15px; margin: 0 0 14px 0; color: #223142;">
        Halo <strong style="color: #141E28;">{{ $transaction->customer_name }}</strong>,
    </p>

    <p style="font-size: 15px; margin: 0 0 24px 0; color: #223142; line-height: 1.65;">
        Terima kasih, pembayaran Anda untuk <strong style="color: #141E28;">Paket {{ $transaction->package_name }}</strong> telah kami terima dan diverifikasi dengan baik.
    </p>

    @if(!$transaction->user_id && !$transaction->is_registered)
        <div style="background-color: #FAF7F2; border: 1px solid #E5DFD3; border-left: 4px solid #B34728; padding: 22px 24px; margin: 26px 0; border-radius: 12px;">
            <p style="margin: 0 0 6px 0; color: #A35139; font-size: 11px; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase;">
                Langkah Selanjutnya
            </p>
            <h3 style="margin: 0 0 10px 0; color: #141E28; font-size: 17px; font-weight: 800;">
                Aktivasi Akun Perguruan Tinggi
            </h3>
            <p style="font-size: 14px; margin: 0 0 20px 0; color: #2C3B4D; line-height: 1.6;">
                Silakan buat akun administrator Perguruan Tinggi (Perti) Anda untuk mulai mengelola dokumen dan tabel LKPS akreditasi.
            </p>

            <a href="{{ route('register-perti.form', $transaction->registration_token) }}" style="display: inline-block; background-color: #B34728; background-image: linear-gradient(135deg, #B34728 0%, #96371B 100%); color: #FFFFFF; padding: 13px 26px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; text-align: center; box-shadow: 0 6px 16px -4px rgba(179, 71, 40, 0.35);">
                Buat Akun Perguruan Tinggi &rarr;
            </a>
        </div>
    @else
        <div style="background-color: #ECFDF5; border: 1px solid #A7F3D0; border-left: 4px solid #10B981; padding: 20px 22px; margin: 26px 0; border-radius: 12px;">
            <p style="margin: 0; font-size: 15px; color: #065F46; font-weight: 600; line-height: 1.6;">
                Paket langganan Anda telah berhasil diperpanjang/diupgrade. Anda dapat kembali menggunakan seluruh fitur layanan SILADATA.
            </p>
        </div>
    @endif
@endsection
