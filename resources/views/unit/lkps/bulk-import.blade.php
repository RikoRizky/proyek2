<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#B34728]">LKPS · Import Otomatis</p>
            <h1 class="mt-0.5 text-xl font-bold tracking-tight text-[#141E28] sm:text-2xl">Import Massal Workbook LKPS (1 File Excel)</h1>
            <p class="mt-0.5 text-xs text-[#223142]/75">Unggah 1 file Excel lengkap LAM INFOKOM, sistem akan mencocokkan nama sheet dan mengisi semua tabel LKPS secara otomatis.</p>
        </div>
    </x-slot>

    @php
        $report = session('bulk_import_report');
    @endphp

    <div class="space-y-6">
        {{-- Upload Card --}}
        <div class="rounded-2xl border border-[#B8AE9C]/45 bg-white p-6 shadow-xs">
            <form action="{{ route('unit.lkps.bulk_import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5"
                  onsubmit="const btn = document.getElementById('bulk-submit-btn'); if (btn) { btn.disabled = true; btn.textContent = 'Sedang memproses semua sheet...'; }">
                @csrf

                <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-8 text-center transition hover:border-emerald-400 hover:bg-emerald-50/20">
                    <svg class="mx-auto h-12 w-12 text-emerald-600 mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                    </svg>
                    <label for="bulk_excel_file" class="cursor-pointer block">
                        <span class="block text-base font-bold text-slate-800">Pilih File Workbook Excel LKPS (.xlsx / .xls)</span>
                        <span class="mt-1 block text-xs text-slate-500">Contoh: <code class="rounded bg-slate-200/70 px-1.5 py-0.5 text-[11px]">LKPS_LAM_INFOKOM_Status_Unggul_S1Tr.xlsx</code></span>
                        <input id="bulk_excel_file" name="excel_file" type="file" accept=".xlsx,.xls" class="sr-only" required
                               onchange="const lbl = document.getElementById('bulk-selected-file'); if (this.files && this.files[0]) { lbl.textContent = '✓ File terpilih: ' + this.files[0].name; lbl.classList.remove('hidden'); }">
                    </label>
                    <p id="bulk-selected-file" class="mt-3 text-xs font-bold text-emerald-700 hidden"></p>
                    @error('excel_file')
                        <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer hover:bg-slate-100/70 transition">
                        <input type="checkbox" name="include_styles" value="1"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-xs text-slate-700 leading-snug">
                            <span class="font-semibold text-slate-800 block">Sertakan warna sel dari file Excel</span>
                            <span class="text-[11px] text-slate-500">Biarkan tidak dicentang agar seluruh tabel tampil bersih dan seragam (tanpa warna kuning template).</span>
                        </span>
                    </label>

                    <button type="submit" id="bulk-submit-btn"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition shrink-0 disabled:opacity-60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                        </svg>
                        <span>Import Semua Sheet yang Cocok</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Import Result Report --}}
        @if ($report)
            <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Hasil Import Massal</h2>
                        <p class="text-xs text-slate-500">
                            <strong class="text-emerald-700">{{ $report['total_tables'] ?? 0 }}</strong> tabel berhasil diimpor
                            (<strong class="text-slate-800">{{ $report['total_rows'] ?? 0 }}</strong> total baris data).
                        </p>
                    </div>
                </div>

                @if (!empty($report['imported']))
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($report['imported'] as $item)
                            <a href="{{ $item['viewer_url'] }}"
                               class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200/80 bg-emerald-50/40 px-3.5 py-2.5 hover:bg-emerald-50 transition group">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $item['table_code'] }}</span>
                                        <span class="text-[11px] font-medium text-slate-500 truncate">Sheet: {{ $item['sheet_name'] }}</span>
                                    </div>
                                    <p class="mt-1 truncate text-xs font-bold text-slate-800 group-hover:text-emerald-800">{{ $item['title'] }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-white px-2 py-1 text-[11px] font-bold text-emerald-700 border border-emerald-200">
                                    {{ $item['row_count'] }} baris →
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if (!empty($report['failed']))
                    <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3.5 space-y-1.5">
                        <p class="text-xs font-bold text-rose-800">Sheet Gagal Diproses ({{ count($report['failed']) }}):</p>
                        @foreach ($report['failed'] as $fail)
                            <p class="text-xs text-rose-700">• <strong>{{ $fail['table_code'] }}</strong> (Sheet: {{ $fail['sheet_name'] }}): {{ $fail['error'] }}</p>
                        @endforeach
                    </div>
                @endif

                @if (!empty($report['unmatched_sheets']))
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                        <p class="text-xs font-semibold text-slate-700">Sheet dilewati (bukan kode tabel LKPS target):</p>
                        <p class="mt-1 text-xs text-slate-500">{{ implode(', ', $report['unmatched_sheets']) }}</p>
                    </div>
                @endif
            </div>
        @endif

        {{-- Daftar Tabel LKPS yang Didukung (Dikelompokkan per Kriteria & Urut) --}}
        <div class="rounded-2xl border border-[#B8AE9C]/45 bg-white p-6 shadow-xs space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Tabel LKPS yang Dicocokkan Otomatis ({{ $requirements->count() }} Tabel)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Dikelompokkan berdasarkan kriteria dan diurutkan sesuai kode tabel LAM INFOKOM.</p>
                </div>
            </div>

            <div class="space-y-6">
                @foreach ($groupedRequirements as $moduleName => $moduleReqs)
                    @php
                        $filledCount = $moduleReqs->filter(function ($r) use ($submissions) {
                            $s = $submissions->get($r->table_code);
                            return $s && count($s->table_rows ?? []) > 0;
                        })->count();
                    @endphp
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-1.5">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#141E28]">
                                {{ \Illuminate\Support\Str::after($moduleName, ': ') ?: $moduleName }}
                            </h3>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">
                                {{ $filledCount }} / {{ $moduleReqs->count() }} terisi
                            </span>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($moduleReqs as $req)
                                @php $sub = $submissions->get($req->table_code); @endphp
                                <a href="{{ route('unit.lkps.viewer', $req->table_code) }}"
                                   class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs hover:border-emerald-300 hover:bg-emerald-50/20 transition">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900">{{ $req->table_code }}</span>
                                        <p class="truncate text-[11px] text-slate-500">{{ $req->title }}</p>
                                    </div>
                                    @if ($sub && count($sub->table_rows ?? []) > 0)
                                        <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                            {{ count($sub->table_rows) }} baris
                                        </span>
                                    @else
                                        <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">
                                            Kosong
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
