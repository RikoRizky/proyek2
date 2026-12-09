<x-public-layout
    title="Registrasi Akun Perguruan Tinggi"
    description="Buat akun admin untuk Perguruan Tinggi Anda."
>
    <div class="siladata-public-page-offset mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-5">

            {{-- ── Kiri: Progress & Info Paket ───────────────────── --}}
            <div class="lg:col-span-2">
                {{-- Progress Steps (Responsif: mendatar di layar kecil, vertikal di desktop) --}}
                <ol class="flex flex-wrap items-center gap-3 lg:flex-col lg:items-start mb-8">
                    @foreach(['Isi Data' => 'done', 'Pembayaran' => 'done', 'Akun Aktif' => 'active'] as $step => $state)
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold
                                {{ $state === 'active' ? 'bg-[#A35139] text-white shadow-md shadow-[#A35139]/30' : 'bg-emerald-500 text-white shadow-sm' }}">
                                @if($state === 'done')
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    3
                                @endif
                            </span>
                            <span class="text-sm font-semibold text-slate-900">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>

                {{-- Kartu Ringkasan Paket Aktif --}}
                <div class="rounded-3xl bg-gradient-to-br from-[#1B2632] via-[#243343] to-[#2C3B4D] p-6 sm:p-8 text-white shadow-xl shadow-[#1B2632]/25">
                    <p class="text-xs font-bold uppercase tracking-widest text-[#FFB162] mb-3">Langkah Terakhir</p>
                    <h2 class="text-2xl sm:text-3xl font-black text-white">Paket {{ $transaction->package_name }}</h2>
                    <p class="mt-1 text-sm text-[#C9C1B1]">Pembayaran terverifikasi · Masa aktif 1 tahun</p>

                    <div class="mt-6 pt-5 border-t border-[#C9C1B1]/30 space-y-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-[#C9C1B1] shrink-0">ID Pesanan</span>
                            <span class="font-mono font-medium text-white text-right break-all">{{ $transaction->order_id }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#C9C1B1] shrink-0">Institusi</span>
                            <span class="font-medium text-white text-right">{{ $transaction->customer_name }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#C9C1B1] shrink-0">Status</span>
                            <span class="font-bold text-[#FFB162] text-right">Siap Aktivasi</span>
                        </div>
                    </div>

                    <div class="mt-6 pt-5 border-t border-[#C9C1B1]/30">
                        <p class="text-xs text-[#C9C1B1] leading-relaxed">
                            Setelah mendaftar, Anda akan langsung masuk ke dashboard <strong class="text-white">Administrator Perguruan Tinggi (Perti)</strong> untuk menambahkan akun Program Studi.
                        </p>
                    </div>
                </div>
            </div>

            {{-- ── Kanan: Form Registrasi Perti ──────────────────── --}}
            <div class="lg:col-span-3">
                <div class="rounded-3xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200/70">
                    <h1 class="text-2xl font-black text-slate-900">Buat Akun Perguruan Tinggi</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Pendaftaran khusus untuk pembeli <strong class="text-slate-800">Paket {{ $transaction->package_name }}</strong>.
                    </p>

                    <div class="mt-6 mb-6">
                        <a href="{{ route('google.login', ['registration_token' => $transaction->registration_token]) }}"
                           class="flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#A35139]/20 transition">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                            </svg>
                            Daftar Cepat dengan Google
                        </a>
                    </div>

                    <div class="relative flex items-center mb-6">
                        <div class="flex-grow border-t border-slate-200"></div>
                        <span class="mx-4 text-xs font-semibold uppercase tracking-wider text-slate-400">Atau Daftar Manual</span>
                        <div class="flex-grow border-t border-slate-200"></div>
                    </div>

                    <form action="{{ route('register-perti.process', $transaction->registration_token) }}" method="POST" class="space-y-5">
                        @csrf

                        <div>
                            <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">
                                Nama Perguruan Tinggi <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $transaction->customer_name) }}"
                                required
                                placeholder="cth. Universitas Logistik & Bisnis Internasional"
                                class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#A35139] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#A35139]/20 transition"
                            >
                            @error('name')
                                <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="kode_pt" class="block text-sm font-semibold text-slate-700 mb-2">
                                    Kode PT <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                                </label>
                                <input
                                    id="kode_pt"
                                    name="kode_pt"
                                    type="text"
                                    value="{{ old('kode_pt') }}"
                                    placeholder="cth. 041104"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#A35139] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#A35139]/20 transition"
                                >
                                @error('kode_pt')
                                    <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">
                                    Email Login <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email', $transaction->customer_email) }}"
                                    required
                                    placeholder="admin@kampus.ac.id"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#A35139] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#A35139]/20 transition"
                                >
                                @error('email')
                                    <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">
                                    Kata Sandi <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    placeholder="Minimal 8 karakter"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#A35139] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#A35139]/20 transition"
                                >
                                @error('password')
                                    <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-2">
                                    Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    required
                                    placeholder="Ulangi kata sandi"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#A35139] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#A35139]/20 transition"
                                >
                            </div>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-[#A35139] to-[#8A412C] hover:from-[#8A412C] hover:to-[#A35139] px-6 py-4 text-sm font-bold text-white shadow-lg shadow-[#A35139]/25 transition-all hover:scale-[1.01] hover:shadow-[#A35139]/35 focus:outline-none focus:ring-4 focus:ring-[#A35139]/20"
                            >
                                Daftar & Aktifkan Akun Sekarang
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-public-layout>
