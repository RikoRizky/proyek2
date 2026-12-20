<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi & LAM Infokom</title>

        @include('partials.favicons')

        <link rel="canonical" href="{{ url()->current() }}">
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

        <!-- Meta SEO & Keywords -->
        <meta name="description" content="SILADATA (Sistem Layanan Dokumen Akreditasi) adalah sistem layanan dokumen akreditasi perguruan tinggi untuk Lembaga Akreditasi Mandiri (LAM Infokom, LAMEMBA, LAM-PTKes, LAMDIK). Memudahkan pengunggahan data, manajemen, dan monitoring kelengkapan dokumen akreditasi secara terstruktur.">
        <meta name="keywords" content="SILADATA, Sistem Layanan Dokumen Akreditasi, Sistem Layanan Dokumen Akreditasi berdasarkan LAM Infokom, LAM Infokom, akreditasi perguruan tinggi, upload data akreditasi, LAM, Lembaga Akreditasi Mandiri, mutu pendidikan tinggi Indonesia, akreditasi LAM, dokumen akreditasi prodi, monitoring akreditasi, unggah data, perguruan tinggi">
        <meta name="author" content="SILADATA">

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="SILADATA">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi & LAM Infokom">
        <meta property="og:description" content="SILADATA membantu perguruan tinggi mengelola dan mempersiapkan dokumen akreditasi sesuai kebutuhan Lembaga Akreditasi Mandiri (LAM Infokom).">
        <meta property="og:image" content="{{ asset('images/siladata-logo-official.jpg') }}">
        <meta property="og:image:secure_url" content="{{ asset('images/siladata-logo-official.jpg') }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1024">
        <meta property="og:image:height" content="1024">
        <meta property="og:image:alt" content="Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi">

        <!-- Twitter Cards -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi & LAM Infokom">
        <meta name="twitter:description" content="SILADATA membantu perguruan tinggi mengelola dan mempersiapkan dokumen akreditasi sesuai kebutuhan Lembaga Akreditasi Mandiri (LAM Infokom).">
        <meta name="twitter:image" content="{{ asset('images/siladata-logo-official.jpg') }}">
        <meta name="twitter:image:alt" content="Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="relative min-h-screen overflow-hidden bg-[#F7F4EC]">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-[#F59E0B]/15 via-transparent to-transparent"></div>
            <div class="pointer-events-none absolute -left-32 top-1/4 h-96 w-96 rounded-full bg-[#B34728]/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-[#223142]/10 blur-3xl"></div>

            <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
                <a href="{{ url('/') }}" class="mb-7 flex flex-col items-center gap-2.5 transition hover:opacity-90">
                    <img
                        class="h-16 w-16 rounded-2xl shadow-lg shadow-[#141E28]/15 ring-4 ring-white object-cover"
                        src="{{ asset('images/siladata-logo-official.jpg') }}"
                        alt="Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi"
                        width="1024"
                        height="1024"
                    />
                    <div class="text-center">
                        <span class="block text-lg font-extrabold tracking-tight text-[#141E28]">SILADATA</span>
                        <span class="block text-[11px] font-semibold uppercase tracking-[0.16em] text-[#B34728]">Sistem Layanan Dokumen Akreditasi</span>
                    </div>
                </a>

                <div class="w-full max-w-md">
                    <div class="rounded-3xl border border-[#B8AE9C]/60 bg-white p-8 shadow-xl shadow-[#141E28]/10 sm:p-10">
                        {{ $slot }}
                    </div>
                    <p class="mt-6 text-center text-xs text-[#223142]/65">© {{ date('Y') }} — SILADATA (Sistem Layanan Dokumen Akreditasi)</p>
                </div>
            </div>
        </div>

        @if (session('error'))
            <x-toast-alert type="error" :message="session('error')" :title="session('error_title', 'Perhatian')" />
        @endif

        @if (session('status'))
            <x-toast-alert type="success" :message="session('status')" />
        @endif

        <script>
            // Safari / Browser BFCache: otomatis reload jika kembali ke halaman lama agar CSRF token selalu segar
            window.addEventListener('pageshow', function(event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        </script>

    </body>
</html>