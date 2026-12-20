<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#B34728]">Perguruan Tinggi · Manajemen</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#141E28]">Buat Akun Program Studi</h1>
            <p class="mt-1 text-sm text-[#223142]/75">Akun baru otomatis terhubung di bawah perguruan tinggi <strong class="text-[#141E28]">{{ auth()->user()->name }}</strong>.</p>
        </div>
    </x-slot>

    <div class="max-w-xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('perti.prodis.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#223142]/80 hover:text-[#B34728] transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Daftar Program Studi
            </a>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="ui-section-header">
                <div>
                    <h2 class="text-base font-bold text-[#141E28]">Informasi Akun Prodi</h2>
                    <p class="text-xs text-[#223142]/70">Email dan kata sandi ini akan digunakan oleh operator program studi untuk masuk.</p>
                </div>
            </div>
            <form method="post" action="{{ route('perti.prodis.store') }}" class="p-6 sm:p-8 space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-[#141E28]">Nama Program Studi <span class="text-[#B34728]">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="ui-input mt-1.5" placeholder="Contoh: S1 Teknik Informatika">
                    @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#141E28]">Email Login <span class="text-[#B34728]">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="ui-input mt-1.5" placeholder="prodi@kampus.ac.id">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#141E28]">Kode Prodi <span class="font-normal text-[#223142]/55">(opsional)</span></label>
                    <input type="text" name="kode_prodi" value="{{ old('kode_prodi') }}" class="ui-input mt-1.5" placeholder="Contoh: IF001">
                    @error('kode_prodi')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-semibold text-[#141E28]">Kata Sandi Awal <span class="text-[#B34728]">*</span></label>
                        <input type="password" name="password" required class="ui-input mt-1.5" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        @error('password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#141E28]">Ulangi Kata Sandi <span class="text-[#B34728]">*</span></label>
                        <input type="password" name="password_confirmation" required class="ui-input mt-1.5" autocomplete="new-password" placeholder="Ketik ulang kata sandi">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-[#B8AE9C]/35 pt-5">
                    <a href="{{ route('perti.prodis.index') }}" class="ui-btn-secondary">Batal</a>
                    <button type="submit" class="ui-btn-primary">Simpan Akun Prodi</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
