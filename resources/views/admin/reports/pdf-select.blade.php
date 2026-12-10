<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#A35139]">Laporan Resmi</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Ekspor Laporan PDF Akreditasi</h1>
            <p class="mt-1 text-sm text-slate-600">Unduh laporan ringkasan &amp; status validasi Dokumen LED (PPEPP) serta Tabel Kinerja LKPS.</p>
        </div>
    </x-slot>

    <div class="ui-card max-w-xl mx-auto overflow-hidden">
        <div class="ui-section-header">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pilih Cakupan Laporan</h2>
                <p class="text-xs text-slate-500">Laporan mencakup rekapitulasi angka LED, LKPS, progres per kriteria, dan catatan validasi.</p>
            </div>
        </div>

        <form method="get" action="{{ route('admin.reports.pdf') }}" class="p-6 sm:p-8 space-y-5">
            <div>
                <label for="pertiSelect" class="block text-sm font-semibold text-slate-700">Perguruan Tinggi</label>
                <select name="perti_id" id="pertiSelect" class="ui-input mt-2" required>
                    <option value="" disabled selected>-- Pilih Perguruan Tinggi --</option>
                    @foreach ($pertis as $p)
                        @php
                            $prodiTotal = $p->pertiProfile?->prodis?->count() ?? 0;
                        @endphp
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $prodiTotal }} Program Studi)</option>
                    @endforeach
                </select>
                @error('perti_id')
                    <p class="mt-1.5 text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-xl bg-[#FAF7F2] border border-[#C9C1B1]/60 p-4 text-xs text-slate-600 space-y-1">
                <p class="font-bold text-[#1B2632]">Isi Laporan PDF:</p>
                <p>&bull; Ringkasan capaian Dokumen LED (PPEPP) dan Tabel Kinerja LKPS setiap Program Studi.</p>
                <p>&bull; Rincian status validasi Perti (Sesuai, Menunggu Validasi, Perlu Revisi, Belum Diisi) beserta catatan revisi.</p>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="ui-btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75v-2.25M7.5 10.5L12 15m0 0l4.5-4.5M12 15V3"/></svg>
                    Unduh Laporan PDF
                </button>
                <a href="{{ route('dashboard') }}" class="ui-btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</x-app-layout>
