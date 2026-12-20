<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#B34728]">Perguruan Tinggi · Manajemen</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#141E28] sm:text-3xl">Kelola Program Studi</h1>
                <p class="mt-1 text-sm text-[#223142]/75">Kelola akun dan pantau kesiapan program studi di bawah naungan {{ auth()->user()->name }}.</p>
            </div>
            <a href="{{ route('perti.prodis.create') }}" class="ui-btn-primary shrink-0">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Buat Akun Prodi
            </a>
        </div>
    </x-slot>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#223142]/80 hover:text-[#B34728] transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Ringkasan
        </a>
        <span class="inline-flex items-center gap-2 rounded-full border border-[#B8AE9C]/60 bg-white px-3.5 py-1 text-xs font-semibold text-[#141E28] shadow-xs">
            <span class="h-2 w-2 rounded-full bg-[#B34728]"></span>
            {{ method_exists($prodis, 'total') ? $prodis->total() : $prodis->count() }} Program Studi Terdaftar
        </span>
    </div>

    <div class="ui-table-wrap">
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Program Studi</th>
                        <th>Email Login</th>
                        <th>Kode Prodi</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prodis as $p)
                        @php
                            $initials = collect(preg_split('/\s+/', trim($p->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                ->implode('');
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#141E28] text-xs font-bold text-[#F59E0B] shadow-xs">
                                        {{ $initials ?: 'PS' }}
                                    </span>
                                    <span class="font-semibold text-[#141E28]">{{ $p->name }}</span>
                                </div>
                            </td>
                            <td class="text-[#223142]">{{ $p->email }}</td>
                            <td>
                                @if ($p->kode_prodi)
                                    <span class="inline-flex items-center rounded-lg border border-[#B8AE9C]/60 bg-[#FBF9F4] px-2.5 py-0.5 font-mono text-xs font-semibold text-[#141E28]">
                                        {{ $p->kode_prodi }}
                                    </span>
                                @else
                                    <span class="text-xs text-[#223142]/45">—</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="{{ route('perti.prodis.progress', $p->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-[#B8AE9C]/60 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#141E28] transition hover:border-[#B34728]/50 hover:bg-[#FBF9F4] hover:text-[#B34728]">
                                        Progress
                                    </a>
                                    <a href="{{ route('perti.prodis.edit', $p->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-[#B8AE9C]/60 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#223142] transition hover:border-[#223142] hover:bg-[#F7F4EC]">
                                        Edit
                                    </a>
                                    <form action="{{ route('perti.prodis.destroy', $p->id) }}" method="post" class="inline"
                                        onsubmit="return confirm('Hapus akun program studi ini? Semua dokumen unggahan mereka juga akan terhapus.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50/70 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-14 text-center">
                                <div class="mx-auto max-w-sm space-y-3">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F7F4EC] text-[#B34728]">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-bold text-[#141E28]">Belum ada akun program studi</p>
                                    <p class="text-xs text-[#223142]/70">Tambahkan program studi pertama Anda agar tim prodi dapat mulai mengunggah dokumen LED dan mengisi tabel LKPS.</p>
                                    <div class="pt-1">
                                        <a href="{{ route('perti.prodis.create') }}" class="ui-btn-primary text-xs">+ Buat Akun Prodi Pertama</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($prodis->hasPages())
            <div class="border-t border-[#B8AE9C]/35 bg-[#FBF9F4] px-5 py-3.5">{{ $prodis->links() }}</div>
        @endif
    </div>
</x-app-layout>
