<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' - SILADATA (Sistem Layanan Dokumen Akreditasi)' : 'SILADATA (Sistem Layanan Dokumen Akreditasi)' }}</title>

        @include('partials.favicons')

        <!-- Meta SEO & Keywords -->
        <meta name="description" content="SILADATA (Sistem Layanan Dokumen Akreditasi) adalah sistem layanan dokumen akreditasi perguruan tinggi untuk Lembaga Akreditasi Mandiri (LAM) yang menilai mutu pendidikan tinggi di Indonesia. Memudahkan pengunggahan data, manajemen, dan monitoring kelengkapan dokumen akreditasi secara terstruktur.">
        <meta name="keywords" content="SILADATA, Sistem Layanan Dokumen Akreditasi, akreditasi perguruan tinggi, upload data akreditasi, LAM, Lembaga Akreditasi Mandiri, mutu pendidikan tinggi Indonesia, akreditasi LAM, dokumen akreditasi prodi, monitoring akreditasi, unggah data, perguruan tinggi">
        <meta name="author" content="SILADATA">

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="SILADATA (Sistem Layanan Dokumen Akreditasi)">
        <meta property="og:description" content="SILADATA membantu perguruan tinggi mengelola dan mempersiapkan dokumen akreditasi sesuai kebutuhan Lembaga Akreditasi Mandiri (LAM).">
        <meta property="og:image" content="{{ asset('images/siladata-logo-official.jpg') }}">
        <meta property="og:image:width" content="1024">
        <meta property="og:image:height" content="1024">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900">
        <div
            x-data="{
                sidebarOpen: false,
                sidebarCollapsed: (() => { try { return localStorage.getItem('siladata_sidebar_collapsed') === '1'; } catch (e) { return false; } })(),
                toggleDesktopSidebar() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    try { localStorage.setItem('siladata_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0'); } catch (e) {}
                }
            }"
            @keydown.window.escape="sidebarOpen = false"
            class="ui-page-shell flex min-h-screen flex-col lg:h-screen lg:flex-row lg:overflow-hidden"
        >
            @include('layouts.sidebar')

            {{-- In-flow gutter: fixed sidebar does not reserve width in flex layout; this matches lg:w-64 / 72px aside --}}
            <div id="siladata-gutter" class="hidden shrink-0 select-none transition-all duration-300 lg:block lg:w-64" :class="sidebarCollapsed ? 'sidebar-gutter-mini' : ''" aria-hidden="true"></div>

            <div class="flex min-h-0 min-w-0 flex-1 flex-col relative">
                @if(auth()->check() && auth()->user()->role !== \App\Enums\UserRole::Admin && auth()->user()->effective_package_valid_until && auth()->user()->effective_package_valid_until < now())
                    <div class="bg-rose-600 px-4 py-2.5 text-white sm:px-6 lg:px-8 text-center flex flex-col sm:flex-row items-center justify-center gap-3 shadow-md z-[100] sticky top-0 relative">
                        <div class="font-bold flex items-center gap-1.5 text-sm">
                            <svg class="w-4 h-4 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            Masa Berlaku Paket Anda Telah Habis!
                        </div>
                        <span class="text-xs sm:text-sm opacity-90 hidden md:inline">Akun ini beralih ke Mode Read-Only (Hanya Baca).</span>
                        <a href="{{ route('upgrade.packages') }}" class="bg-white text-rose-600 px-4 py-1.5 rounded-full text-xs font-black hover:bg-rose-50 transition-colors shadow-sm ml-auto sm:ml-0 mt-2 sm:mt-0 uppercase tracking-wide">Perpanjang Sekarang</a>
                    </div>
                @endif
                @if (auth()->check() && auth()->user()->isDemoAccount())
                    <div class="shrink-0 border-b border-[#F59E0B]/30 bg-[#141E28] px-4 py-2 text-xs text-white sm:px-6 lg:px-8">
                        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-[#F59E0B] px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-[#141E28]">
                                    Mode Demo
                                </span>
                                <span class="text-[#EBE5D8]">
                                    Peran aktif: <strong class="text-white">{{ auth()->user()->isPerti() ? 'Perguruan Tinggi (Validator)' : 'Program Studi (Pengisi Data)' }}</strong>
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('demo.switch') }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="role" value="{{ auth()->user()->isPerti() ? 'prodi' : 'perti' }}">
                                    <button type="submit" class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-white hover:text-[#141E28]">
                                        {{ auth()->user()->isPerti() ? 'Ganti ke Prodi' : 'Ganti ke Perti' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('demo.reset') }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-full border border-[#F59E0B]/45 bg-[#F59E0B]/15 px-3 py-1 text-[11px] font-semibold text-[#F59E0B] transition hover:bg-[#F59E0B] hover:text-[#141E28]">
                                        Reset Data
                                    </button>
                                </form>
                                <a href="{{ route('harga') }}" class="rounded-full bg-[#B34728] px-3 py-1 text-[11px] font-bold text-white transition hover:bg-[#96371B]">
                                    Berlangganan
                                </a>
                                <form method="POST" action="{{ route('demo.exit') }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-full px-2.5 py-1 text-[11px] font-semibold text-[#EBE5D8]/80 transition hover:text-white">
                                        Keluar Demo
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                @isset($header)
                    <header class="relative lg:sticky lg:top-0 z-20 shrink-0 border-b border-[#B8AE9C]/45 bg-white/95 shadow-xs backdrop-blur-md">
                        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                            <div class="min-w-0 flex-1">
                                {{ $header }}
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0">
                                @include('partials.realtime-notifications')
                                <div class="hidden lg:flex shrink-0 items-center rounded-full border border-[#B8AE9C]/55 bg-[#FBF9F4] p-0.5 shadow-xs">
                                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold text-[#141E28] transition-all duration-200 hover:bg-white hover:text-[#B34728]">
                                        <img src="{{ auth()->user()->profile_photo_url }}" alt="Profile" class="h-6 w-6 rounded-full object-cover ring-2 ring-[#B34728]/20">
                                        <span>Profil</span>
                                    </a>
                                    <div class="h-4 w-px bg-[#B8AE9C]/50"></div>
                                    <form method="POST" action="{{ route('logout') }}" class="inline-flex">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold text-[#223142]/80 transition-all duration-200 hover:bg-rose-50 hover:text-rose-600">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                            </svg>
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </header>
                @endisset

                <main class="mx-auto min-h-0 w-full max-w-7xl flex-1 overflow-y-auto px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    @if (session('status') || session('success'))
                        <x-toast-alert type="success" :message="session('status') ?? session('success')" />
                    @endif

                    @if (session('error'))
                        <x-toast-alert type="error" :message="session('error')" />
                    @endif


                    {{ $slot }}
                </main>
        </div>
        <script>
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' || e.keyCode === 27) {
                    document.querySelectorAll('[id^="upload-modal-"]').forEach(modal => {
                        if (!modal.classList.contains('hidden')) {
                            const reqId = modal.id.replace('upload-modal-', '');
                            if (typeof window.closeUploadModal === 'function') {
                                window.closeUploadModal(reqId);
                            } else {
                                modal.classList.add('hidden');
                            }
                        }
                    });

                    if (typeof window.closeViewerRevisionModal === 'function') window.closeViewerRevisionModal();
                    if (typeof window.closeRevisionModal === 'function') window.closeRevisionModal();
                    if (typeof window.closeDetailValidationModal === 'function') window.closeDetailValidationModal();

                    document.querySelectorAll('[id$="Modal"]:not(.hidden)').forEach(modal => {
                        modal.classList.add('hidden');
                    });
                }
            });
        </script>
    </body>
</html>
