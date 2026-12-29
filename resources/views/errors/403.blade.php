<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak (403) - {{ config('app.name', 'SILADATA') }}</title>
    @include('partials.favicons')
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(180deg, #FBF9F4 0%, #EEE9DF 100%);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #141E28;
            box-sizing: border-box;
        }
        .card {
            width: 100%;
            max-width: 500px;
            background: #FFFFFF;
            border: 1px solid rgba(184, 174, 156, 0.55);
            border-radius: 24px;
            padding: 36px 32px;
            box-shadow: 0 20px 45px rgba(20, 30, 40, 0.10);
            text-align: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 9999px;
            background: rgba(179, 71, 40, 0.10);
            color: #B34728;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        h1 {
            margin: 16px 0 8px;
            font-size: 24px;
            font-weight: 900;
            color: #141E28;
        }
        p {
            margin: 0;
            font-size: 14.5px;
            line-height: 1.65;
            color: #223142;
        }
        .account-box {
            margin: 20px 0 24px;
            padding: 12px 16px;
            border-radius: 14px;
            background: #FBF9F4;
            border: 1px solid rgba(184, 174, 156, 0.45);
            font-size: 13px;
            color: #223142;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 24px;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: #141E28;
            color: #FFFFFF;
            padding: 11px 24px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: #FFFFFF;
            color: #B34728;
            border: 2px solid #B34728;
            padding: 9px 22px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">403 • Akses Ditolak</span>
        <h1>Halaman Khusus Peran Lain</h1>
        <p>
            {{ $exception?->getMessage() ?: 'Tautan yang Anda buka hanya dapat diakses oleh akun dengan peran yang sesuai (misalnya Perguruan Tinggi / Program Studi).' }}
        </p>

        @auth
            <div class="account-box">
                Saat ini Anda masuk sebagai <strong>{{ auth()->user()->name }}</strong>
                ({{ auth()->user()->role?->label() ?? auth()->user()->role?->value ?? 'Pengguna' }}).
                Jika Anda membuka tautan dari email notifikasi akun lain, silakan keluar terlebih dahulu lalu masuk menggunakan akun tujuan tersebut.
            </div>
        @endauth

        <div class="actions">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary">Kembali ke Dashboard Saya</a>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-outline">Keluar &amp; Ganti Akun</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-primary">Masuk ke SILADATA</a>
                <a href="{{ route('home') }}" class="btn-outline">Halaman Utama</a>
            @endauth
        </div>
    </div>
</body>
</html>
