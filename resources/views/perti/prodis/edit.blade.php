<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#B34728]">Perguruan Tinggi · Manajemen</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#141E28]">Edit Akun Program Studi</h1>
            <p class="mt-1 text-sm text-[#223142]/75">Perbarui informasi akun <span class="font-semibold text-[#141E28]">{{ $prodi->email }}</span></p>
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
                    <h2 class="text-base font-bold text-[#141E28]">Detail Program Studi</h2>
                    <p class="text-xs text-[#223142]/70">Kosongkan kolom kata sandi jika tidak ingin mengubah kata sandi saat ini.</p>
                </div>
            </div>
            <form method="post" action="{{ route('perti.prodis.update', $prodi->id) }}" class="p-6 sm:p-8 space-y-5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-semibold text-[#141E28]">Nama Program Studi <span class="text-[#B34728]">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $prodi->name) }}" required class="ui-input mt-1.5">
                    @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#141E28]">Email Login <span class="text-[#B34728]">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $prodi->email) }}" required class="ui-input mt-1.5">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#141E28]">Kode Prodi <span class="font-normal text-[#223142]/55">(opsional)</span></label>
                    <input type="text" name="kode_prodi" value="{{ old('kode_prodi', $prodi->kode_prodi) }}" class="ui-input mt-1.5" placeholder="Contoh: IF001">
                    @error('kode_prodi')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-semibold text-[#141E28]">Kata Sandi Baru <span class="font-normal text-[#223142]/55">(opsional)</span></label>
                        <input type="password" name="password" class="ui-input mt-1.5" autocomplete="new-password" placeholder="Kosongkan jika tetap">
                        @error('password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#141E28]">Ulangi Kata Sandi</label>
                        <input type="password" name="password_confirmation" class="ui-input mt-1.5" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-[#B8AE9C]/35 pt-5">
                    <a href="{{ route('perti.prodis.index') }}" class="ui-btn-secondary">Batal</a>
                    <button type="submit" class="ui-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
