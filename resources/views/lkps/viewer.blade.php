<x-viewer-layout>
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-emerald-800">
                    Tabel LKPS
                </span>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-violet-600">
                    {{ $routePrefix === 'unit' ? 'Pratinjau & Editor Data Tabel' : 'Pratinjau Data Lengkap' }}
                </span>
            </div>
            @php
                $rawTitle = $requirement?->title ?? $submission?->table_name ?? ('Tabel ' . $tableCode);
                $displayTitle = str_contains($rawTitle, $tableCode) ? $rawTitle : ('Tabel ' . $tableCode . ': ' . $rawTitle);
            @endphp
            <h1 class="mt-0.5 truncate text-base font-bold text-slate-900 sm:text-lg">
                {{ $displayTitle }}
            </h1>
            <p class="mt-0.5 truncate text-xs text-slate-500">
                {{ $prodi?->name ?? 'Program Studi' }} · {{ $requirement?->module?->name ?? 'Instrumen LAM INFOKOM' }}
            </p>
        </div>
    </x-slot>

    @php
        $schema = \App\Services\LkpsExcelService::getTableSchema($tableCode);
        $summary = $submission?->summary_data ?? [];
        $headerStructure = $summary['header_structure'] ?? ($schema['header_rows'] ?? null);
        $hasMultiHeader = !empty($headerStructure) && is_array($headerStructure) && count($headerStructure) >= 2;
        $note = $summary['note'] ?? ($schema['note'] ?? null);
        $hasTotal = $summary['has_total'] ?? ($schema['has_total'] ?? false);
        $hasAverage = $summary['has_average'] ?? ($schema['has_average'] ?? false);
        $hasPercentage = $summary['has_percentage'] ?? ($schema['has_percentage'] ?? (($tableCode === '2.C' || $tableCode === '2.D') && $hasTotal));
        $calcRows = isset($summary['calc_rows']) && is_array($summary['calc_rows']) ? array_map('intval', $summary['calc_rows']) : [];
        $pctBaseRow = isset($summary['pct_base_row']) && $summary['pct_base_row'] !== '' ? (int) $summary['pct_base_row'] : ($schema['pct_base_row'] ?? ($tableCode === '2.C' ? 0 : null));
        $totalLabelCol = $summary['total_label_col'] ?? ($schema['total_label_col'] ?? 1);
        $totalLabelText = $summary['total_label'] ?? ($schema['total_label'] ?? 'Jumlah');
        $averageLabelText = $summary['average_label'] ?? 'Rata-rata';
        $percentageLabelText = $summary['percentage_label'] ?? 'Persentase';
        $sumCols = $summary['sum_cols'] ?? ($schema['sum_cols'] ?? []);

        $rows = $submission?->table_rows ?? [];
        $hasDynamicHeaders = is_array($submission?->dynamic_headers) && count($submission->dynamic_headers) > 0;
        $headers = $hasDynamicHeaders
            ? array_values(array_map(fn ($h) => $h === null ? '' : (string) $h, $submission->dynamic_headers))
            : [];
        if (!$hasDynamicHeaders) {
            if (!empty($schema['leaf_headers'])) {
                $headers = $schema['leaf_headers'];
            } elseif (!empty($rows)) {
                $first = $rows[0];
                if (isset($first['cells']) && is_array($first['cells'])) {
                    $headers = array_map(fn($i) => 'Kolom ' . ($i + 1), array_keys($first['cells']));
                } else {
                    $headers = array_keys($first);
                }
            }
        }
        if (empty($rows) && !empty($schema['default_rows'])) {
            $rows = $schema['default_rows'];
        }

        if ($hasMultiHeader) {
            foreach ($headerStructure as $tierIdx => $tierCols) {
                if (!is_array($tierCols)) {
                    continue;
                }
                foreach ($tierCols as $colKey => $colDef) {
                    if (is_array($colDef)) {
                        $headerStructure[$tierIdx][$colKey]['label'] = (string) ($colDef['label'] ?? '');
                    }
                }
            }
        }

        // Pastikan struktur header mencakup semua kolom dinamis jika sebelumnya sudah ditambah kolom
        if ($hasMultiHeader && !empty($headers)) {
            $coveredCols = 0;
            foreach ($headerStructure[0] as $hCol) {
                $coveredCols += ($hCol['colspan'] ?? 1);
            }
            if (count($headers) > $coveredCols) {
                for ($c = $coveredCols; $c < count($headers); $c++) {
                    $headerStructure[0][] = [
                        'label' => array_key_exists($c, $headers) ? (string) $headers[$c] : ('Kolom ' . ($c + 1)),
                        'rowspan' => 2,
                        'colIdx' => $c,
                        'width' => '170px',
                    ];
                }
            }
        }

        $rowCount = count($rows);
        $rowsJson = json_encode($rows);
        $headersJson = json_encode($headers);
        $rowMerges = $summary['row_merges'] ?? ($submission ? [] : ($schema['default_row_merges'] ?? []));
        $summaryWithStructure = array_merge($summary, [
            'header_structure' => $headerStructure,
            'row_merges' => $rowMerges,
            'has_total' => $hasTotal,
            'has_average' => $hasAverage,
            'has_percentage' => $hasPercentage,
            'calc_rows' => $calcRows,
            'pct_base_row' => $pctBaseRow,
            'total_label_col' => $totalLabelCol,
            'total_label' => $totalLabelText,
            'average_label' => $averageLabelText,
            'percentage_label' => $percentageLabelText,
            'sum_cols' => $sumCols,
            'note' => $note,
        ]);
        $summaryJson = json_encode($summaryWithStructure);
        $isApproved = $submission?->status === 'approved';
        $isRevision = $submission?->status === 'revision';
        $isSubmitted = in_array($submission?->status, ['submitted', 'uploaded']);
        $initialMode = request('mode', ($submission && count($submission->table_rows ?? []) > 0 ? 'preview' : 'edit'));
    @endphp

    {{-- Success Toast Notification --}}
    @if (session('status'))
        <div class="border-b border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-900 flex items-center gap-2 shadow-xs">
            <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Catatan Revisi Banner (Jika ada) --}}
    @if ($submission && $submission->validation_notes)
        <div class="shrink-0 border-b {{ $isRevision ? 'border-rose-200 bg-rose-50/90 text-rose-900' : 'border-slate-200 bg-slate-50 text-slate-800' }} px-4 py-3 sm:px-6">
            <div class="flex items-start gap-2.5">
                <svg class="h-4 w-4 shrink-0 {{ $isRevision ? 'text-rose-600' : 'text-slate-500' }} mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/>
                </svg>
                <div class="min-w-0 flex-1 text-xs">
                    <span class="font-bold">Catatan Review Perti:</span>
                    <span class="ml-1">{{ $submission->validation_notes }}</span>
                    @if ($submission->validated_at)
                        <span class="text-slate-400 ml-1">({{ $submission->validated_at->diffForHumans() }})</span>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Import Modal & Component Definition Include (Loaded First) --}}
    @include('unit.submissions._lkps-modals')

    {{-- Main Container with Alpine View Mode Controller --}}
    <div x-data="{ viewMode: '{{ $initialMode }}', searchQuery: '', pendingDraft: null }"
         @lkps-draft-available.window="pendingDraft = $event.detail"
         @lkps-draft-resolved.window="pendingDraft = null"
         class="flex-1 min-h-0 min-w-0 flex flex-col w-full max-w-full overflow-hidden">

        {{-- Banner Pemulihan Draft Lokal (Muncul jika ada pekerjaan belum tersimpan dari sesi sebelumnya) --}}
        @if ($routePrefix === 'unit')
            <div x-show="pendingDraft !== null" x-cloak
                 style="background-color: #fef3c7; border-bottom: 2px solid #f59e0b; color: #78350f;"
                 class="shrink-0 px-4 sm:px-6 py-3 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <span style="background-color: #fde68a; color: #92400e; border: 1px solid #f59e0b;"
                              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p style="color: #451a03;" class="text-xs sm:text-sm font-bold">
                                Pekerjaan yang belum sempat disimpan ditemukan! Ingin melanjutkan?
                            </p>
                            <p style="color: #78350f;" class="mt-0.5 text-[11px] sm:text-xs">
                                Terakhir diubah <span class="font-bold" x-text="pendingDraft ? (pendingDraft.savedDateLabel + ' pukul ' + pendingDraft.savedTimeLabel) : ''"></span>
                                · <span class="font-semibold" x-text="pendingDraft ? (pendingDraft.rowCount + ' baris, ' + pendingDraft.colCount + ' kolom') : ''"></span>
                                (tersimpan otomatis di browser ini).
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <button type="button"
                                @click="window.dispatchEvent(new CustomEvent('lkps-discard-draft'))"
                                style="background-color: #ffffff; color: #78350f; border: 1.5px solid #d97706;"
                                class="rounded-xl px-3.5 py-1.5 text-xs font-bold hover:opacity-90 transition cursor-pointer">
                            Abaikan &amp; Pakai Data Server
                        </button>
                        <button type="button"
                                @click="viewMode = 'edit'; window.dispatchEvent(new CustomEvent('lkps-restore-draft'))"
                                style="background-color: #059669; color: #ffffff; border: 1.5px solid #047857;"
                                class="inline-flex items-center gap-1.5 rounded-xl px-4 py-1.5 text-xs font-bold shadow-sm hover:opacity-95 transition cursor-pointer">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Lanjutkan Pekerjaan</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ──────────────────────────────────────────────────────────── --}}
        {{-- TOP ACTION BAR & MODE TOGGLE                                 --}}
        {{-- ──────────────────────────────────────────────────────────── --}}
        <div class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 sm:px-6 py-2.5 select-none shadow-xs">
            <div class="flex items-center gap-3">
                <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-violet-600 hover:text-violet-500 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    Kembali
                </a>
                <span class="text-slate-300">|</span>
                @if ($submission && $rowCount > 0)
                    <span class="ui-badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                        {{ $rowCount }} baris data
                    </span>
                    @if (!empty($summary['version']))
                        <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-xs font-bold text-indigo-700" title="Versi tersimpan di server (bertambah setiap klik Simpan Data)">
                            v{{ (int) $summary['version'] }}
                        </span>
                    @endif
                    @if (isset($summary['total_sks']))
                        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                            Total SKS: {{ $summary['total_sks'] }}
                        </span>
                    @endif
                @else
                    <span class="ui-badge bg-slate-100 text-slate-500 ring-slate-500/15">Draft Baru</span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @php
                    $relatedTableArchives = $relatedArchives ?? [];
                @endphp
                @if (!empty($relatedTableArchives))
                    <button type="button"
                        onclick='openRelatedArchivesModal(@json("Tabel " . $tableCode . ": " . ($requirement?->title ?? "")), @json($relatedTableArchives))'
                        class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 shadow-xs hover:bg-amber-100 hover:border-amber-400 transition"
                        title="Lihat arsip dan berkas pendukung yang dikaitkan ke tabel ini">
                        <svg class="h-3.5 w-3.5 text-amber-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                        </svg>
                        <span>Arsip Terkait ({{ count($relatedTableArchives) }})</span>
                    </button>
                @endif

                {{-- Mode Switcher for Prodi (Unit Role) --}}
                @if ($routePrefix === 'unit')
                    <div class="inline-flex rounded-xl bg-slate-100 p-0.5 text-xs font-bold text-slate-600">
                        <button type="button" @click="viewMode = 'preview'"
                            :class="viewMode === 'preview' ? 'bg-white text-violet-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <span>Pratinjau</span>
                        </button>
                        <button type="button" @click="viewMode = 'edit'"
                            :class="viewMode === 'edit' ? 'bg-white text-violet-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>
                            <span>Mode Edit</span>
                        </button>
                    </div>

                    <button type="button" onclick="openLkpsImportModal('{{ $tableCode }}', '{{ addslashes($requirement?->title ?? ('Tabel ' . $tableCode)) }}')"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-3 py-1.5 text-xs font-bold text-emerald-700 shadow-xs hover:bg-emerald-50 transition">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                        </svg>
                        <span>Import Excel</span>
                    </button>
                @endif

                {{-- Unduh Excel --}}
                @if ($rowCount > 0 || $submission)
                    <a href="{{ $routePrefix === 'unit' ? route('unit.lkps.export', $tableCode) : route('perti.prodis.lkps.export', [$prodi->id, $tableCode]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                        <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Unduh Excel</span>
                    </a>
                @endif

                {{-- Aksi Validasi Perti --}}
                @if ($routePrefix === 'perti' && $submission)
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="openLkpsViewerValidateModal('{{ $submission->status === 'approved' ? 'approved' : 'revision' }}')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-violet-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-violet-700 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>Validasi Tabel</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- ──────────────────────────────────────────────────────────── --}}
        {{-- SECTION 1: MODE PRATINJAU (Clean View & Quick Search)        --}}
        {{-- ──────────────────────────────────────────────────────────── --}}
        <div x-show="viewMode === 'preview'" class="flex-1 flex flex-col min-h-0 overflow-hidden">
            @if ($rowCount === 0)
                <div class="flex-1 flex items-center justify-center p-8 bg-slate-50">
                    <div class="text-center max-w-md">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-violet-100 text-violet-600 mb-4 shadow-sm">
                            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z"/></svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Tabel {{ $tableCode }} Belum Berisi Data</h3>
                        <p class="mt-1 text-xs text-slate-500">Mulai isi data tabel langsung di web atau import sekali klik dari berkas Excel LAM INFOKOM.</p>
                        @if ($routePrefix === 'unit')
                            <div class="mt-5 flex items-center justify-center gap-2">
                                <button type="button" @click="viewMode = 'edit'" class="inline-flex items-center gap-1.5 rounded-xl bg-violet-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-violet-700 transition">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>
                                    <span>Buka Mode Edit Web</span>
                                </button>
                                <button type="button" onclick="openLkpsImportModal('{{ $tableCode }}', '{{ addslashes($requirement?->title ?? ('Tabel ' . $tableCode)) }}')"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-4 py-2 text-xs font-bold text-emerald-700 shadow-xs hover:bg-emerald-50 transition">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                                    <span>Import File Excel</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                {{-- Quick Filter Toolbar --}}
                <div class="shrink-0 bg-white border-b border-slate-200 px-4 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow-xs">
                    <div class="relative w-72 max-w-full">
                        <input type="text" x-model="searchQuery" placeholder="Cari dalam tabel..."
                            class="w-full rounded-xl border-slate-200 bg-slate-50 pl-8 pr-3 py-1.5 text-xs text-slate-800 focus:bg-white focus:border-violet-500 focus:ring-1 focus:ring-violet-500 shadow-2xs">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        <span>Menampilkan <strong>{{ $rowCount }}</strong> baris</span>
                        <span>·</span>
                        <span><strong>{{ count($headers) }}</strong> kolom</span>
                        @if ($routePrefix === 'unit')
                            <button type="button" @click="viewMode = 'edit'" class="inline-flex items-center gap-1 rounded-lg bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-700 hover:bg-violet-100 transition">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>
                                <span>Edit Data Tabel</span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Table Canvas --}}
                <div class="flex-1 overflow-auto bg-white p-4 sm:p-6">
                    <div class="rounded-xl border border-slate-200 overflow-x-auto shadow-xs">
                        <table class="w-full text-left text-xs divide-y divide-slate-200" style="min-width: max-content;">

                            @if ($hasMultiHeader)
                                {{-- 1. MULTI-LEVEL MERGED HEADERS (Rowspan & Colspan) --}}
                                @php $hasNoInMultiHeader = in_array(strtolower($headers[0] ?? ''), ['no', 'no.']); @endphp
                                <thead class="text-slate-800 font-bold sticky top-0 z-10 shadow-xs">
                                    @if ($tableCode === '3.A.2' || $tableCode === '4.A.2')
                                        <tr class="divide-x divide-slate-300 bg-slate-100">
                                            <th class="py-2 px-3 text-center border-b border-r border-slate-300 font-bold bg-slate-200/90 text-slate-900">Roadmap</th>
                                            <th colspan="{{ max(1, count($headers) - 1) }}" class="py-2 px-3 text-left border-b border-slate-300 font-normal bg-white text-slate-700">
                                                @if (!empty($summary['roadmap_link']))
                                                    <span class="font-medium text-slate-900">{{ $summary['roadmap_link'] }}</span>
                                                @else
                                                    <span class="italic text-slate-400">{{ $tableCode === '3.A.2' ? 'Tuliskan link ke dokumen roadmap penelitian' : 'Link dokumen roadmap Pengabdian kepada Masyarakat' }}</span>
                                                @endif
                                            </th>
                                        </tr>
                                    @endif
                                    @foreach ($headerStructure as $hRowIdx => $hRow)
                                        <tr class="divide-x divide-slate-300">
                                            @if ($loop->first && !$hasNoInMultiHeader)
                                                <th rowspan="{{ count($headerStructure) }}"
                                                    class="py-2.5 px-3.5 w-12 text-center bg-slate-200/90 text-slate-700 border-b-2 border-r border-slate-300 font-bold align-middle">
                                                    No
                                                </th>
                                            @endif
                                            @foreach ($hRow as $hCol)
                                                @php
                                                    $isColGroup = ($hCol['colspan'] ?? 1) > 1;
                                                    $tierBg = $hRowIdx === 0
                                                        ? ($isColGroup ? 'bg-slate-200/90 text-slate-900' : 'bg-slate-100 text-slate-800')
                                                        : ($hRowIdx === 1 && $isColGroup ? 'bg-indigo-50 text-indigo-950' : 'bg-slate-50 text-slate-800');
                                                    $hColIdx = $hCol['colIdx'] ?? $loop->index;
                                                    $hCustom = $summary['header_styles']["{$hRowIdx}_{$hColIdx}"] ?? null;
                                                    $hInline = ($hCustom && !empty($hCustom['bg'])) ? ('background-color: ' . $hCustom['bg'] . ';' . (!empty($hCustom['color']) ? ' color: ' . $hCustom['color'] . ';' : '')) : '';
                                                @endphp
                                                <th rowspan="{{ $hCol['rowspan'] ?? 1 }}"
                                                    colspan="{{ $hCol['colspan'] ?? 1 }}"
                                                    style="{{ isset($hCol['width']) ? 'min-width: ' . $hCol['width'] . ';' : 'min-width: 100px;' }} {{ $hInline }}"
                                                    class="py-2 px-3 text-center border-b border-r border-slate-300 font-bold whitespace-normal leading-snug align-middle {{ !empty($hCol['is_dtpr_input']) ? 'bg-white text-slate-900' : $tierBg }}">
                                                    @if (!empty($hCol['is_dtpr_input']))
                                                        {{ $summary['dtpr_counts'][$hCol['dtpr_idx'] ?? 0] ?? '-' }}
                                                    @else
                                                        {{ $hCol['label'] }}
                                                    @endif
                                                </th>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </thead>
                            @elseif ($tableCode === '2.B.1')
                                {{-- 2. TABEL 2.B.1 MATRIKS KHUSUS --}}
                                <thead class="bg-slate-50 text-slate-700 font-bold sticky top-0 z-10 border-b border-slate-200 shadow-xs">
                                    <tr>
                                        <th class="py-3 px-3.5 w-12 text-center bg-slate-100/90 text-slate-500">No</th>
                                        <th class="py-3 px-4 min-w-[240px]">Mata Kuliah</th>
                                        <th class="py-3 px-3 w-20 text-center">SKS</th>
                                        <th class="py-3 px-3 w-24 text-center">Semester</th>
                                        @foreach ($headers as $pl)
                                            <th class="py-3 px-3 text-center min-w-[90px] bg-violet-50/60 border-l border-violet-100 text-violet-900">{{ $pl }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                            @elseif ($tableCode === '2.B.2')
                                {{-- 3. TABEL 2.B.2 MATRIKS KHUSUS --}}
                                <thead class="bg-slate-50 text-slate-700 font-bold sticky top-0 z-10 border-b border-slate-200 shadow-xs">
                                    <tr>
                                        <th class="py-3 px-3.5 w-12 text-center bg-slate-100/90 text-slate-500">No</th>
                                        <th class="py-3 px-4 min-w-[280px]">Capaian Pembelajaran Lulusan (CPL)</th>
                                        @foreach ($headers as $pl)
                                            <th class="py-3 px-3 text-center min-w-[90px] bg-violet-50/60 border-l border-violet-100 text-violet-900">{{ $pl }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                            @elseif ($tableCode === '6')
                                {{-- 3B. TABEL 6: KESESUAIAN VISI, MISI (3 Kolom x 4 Baris sesuai template resmi) --}}
                                <thead class="bg-slate-200/90 text-slate-900 font-bold border-b border-slate-300">
                                    <tr class="divide-x divide-slate-300">
                                        <th class="py-2.5 px-4 text-center w-1/3">Visi PT</th>
                                        <th class="py-2.5 px-4 text-center w-1/3">Visi UPPS</th>
                                        <th class="py-2.5 px-4 text-center w-1/3">Visi Keilmuan PS</th>
                                    </tr>
                                </thead>
                            @else
                                {{-- 4. TABEL STANDAR / 1 TIER --}}
                                <thead class="bg-slate-100 text-slate-800 font-bold sticky top-0 z-10 border-b-2 border-slate-300 shadow-xs">
                                    <tr>
                                        @if (!in_array(strtolower($headers[0] ?? ''), ['no', 'no.']))
                                            <th class="py-2 px-3 w-12 text-center bg-slate-200/90 text-slate-600 border-b-2 border-r border-slate-300">No</th>
                                        @endif
                                        @foreach ($headers as $cIdx => $h)
                                            @php
                                                $hCustom = $summary['header_styles']["0_{$cIdx}"] ?? null;
                                                $hInline = ($hCustom && !empty($hCustom['bg'])) ? ('background-color: ' . $hCustom['bg'] . ';' . (!empty($hCustom['color']) ? ' color: ' . $hCustom['color'] . ';' : '')) : '';
                                            @endphp
                                            <th style="{{ $hInline }}"
                                                class="py-2 px-2.5 text-center font-bold text-slate-800 border-b-2 border-r border-slate-300 last:border-r-0 min-w-[140px]">{{ $h }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                            @endif

                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($rows as $idx => $r)
                                    @if ($tableCode === '2.D' && $pctBaseRow === $idx)
                                        @continue
                                    @endif
                                    <tr class="hover:bg-violet-50/30 transition"
                                        x-show="searchQuery === '' || JSON.stringify({{ json_encode($r) }}).toLowerCase().includes(searchQuery.toLowerCase())">

                                        @if ($tableCode === '2.B.1')
                                            <td class="py-2.5 px-3.5 text-center font-bold text-slate-400 bg-slate-50/40">{{ $idx + 1 }}</td>
                                            <td class="py-2.5 px-4 font-semibold text-slate-900">{{ $r['mata_kuliah'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-center font-medium">{{ $r['sks'] ?? '-' }}</td>
                                            <td class="py-2.5 px-3 text-center text-slate-600">Semester {{ $r['semester'] ?? '-' }}</td>
                                            @foreach ($headers as $pl)
                                                @php $checked = isset($r['profil_lulusan'][$pl]) && ($r['profil_lulusan'][$pl] == 1 || $r['profil_lulusan'][$pl] === true); @endphp
                                                <td class="py-2.5 px-3 text-center border-l border-violet-100 bg-violet-50/10">
                                                    @if ($checked)
                                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">✓</span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        @elseif ($tableCode === '2.B.2')
                                            <td class="py-2.5 px-3.5 text-center font-bold text-slate-400 bg-slate-50/40">{{ $idx + 1 }}</td>
                                            <td class="py-2.5 px-4 font-semibold text-slate-900">{{ $r['cpl'] ?? '-' }}</td>
                                            @foreach ($headers as $pl)
                                                @php $checked = isset($r['profil_lulusan'][$pl]) && ($r['profil_lulusan'][$pl] == 1 || $r['profil_lulusan'][$pl] === true); @endphp
                                                <td class="py-2.5 px-3 text-center border-l border-violet-100 bg-violet-50/10">
                                                    @if ($checked)
                                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">✓</span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        @elseif ($tableCode === '6')
                                            @php
                                                $vCells = $r['cells'] ?? (is_array($r) ? array_values($r) : []);
                                            @endphp
                                            <td colspan="3" class="p-0 border-0">
                                                <table class="w-full text-left text-xs divide-y divide-slate-200">
                                                    <tbody>
                                                        <tr class="divide-x divide-slate-200 bg-white">
                                                            <td class="py-3 px-4 w-1/3 align-top text-slate-800 whitespace-pre-line">{{ ($vCells[0] ?? '') !== '' ? $vCells[0] : '-' }}</td>
                                                            <td class="py-3 px-4 w-1/3 align-top text-slate-800 whitespace-pre-line">{{ ($vCells[1] ?? '') !== '' ? $vCells[1] : '-' }}</td>
                                                            <td class="py-3 px-4 w-1/3 align-top text-slate-800 whitespace-pre-line">{{ ($vCells[2] ?? '') !== '' ? $vCells[2] : '-' }}</td>
                                                        </tr>
                                                        <tr class="divide-x divide-slate-300 bg-slate-200/90 font-bold text-slate-900">
                                                            <td class="py-2.5 px-4 text-center w-1/3">Misi PT</td>
                                                            <td class="py-2.5 px-4 text-center w-1/3">Misi UPPS</td>
                                                            <td class="py-2.5 px-4 text-center w-1/3">&nbsp;</td>
                                                        </tr>
                                                        <tr class="divide-x divide-slate-200 bg-white">
                                                            <td class="py-3 px-4 w-1/3 align-top text-slate-800 whitespace-pre-line">{{ ($vCells[3] ?? '') !== '' ? $vCells[3] : '-' }}</td>
                                                            <td class="py-3 px-4 w-1/3 align-top text-slate-800 whitespace-pre-line">{{ ($vCells[4] ?? '') !== '' ? $vCells[4] : '-' }}</td>
                                                            <td class="py-3 px-4 w-1/3 align-top text-slate-800 whitespace-pre-line">{{ ($vCells[5] ?? '') !== '' ? $vCells[5] : ' ' }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        @else
                                            {{-- Rows dengan sel atau array biasa --}}
                                            @php
                                                $cells = $r['cells'] ?? (is_array($r) ? array_values($r) : []);
                                                $isTotalRow = !empty($r['is_total']) || (isset($cells[1]) && strtolower(trim($cells[1])) === 'total');
                                                $hasNoInHeaders = in_array(strtolower($headers[0] ?? ''), ['no', 'no.']);
                                            @endphp

                                            @if (!$hasNoInHeaders)
                                                <td class="py-2.5 px-3.5 text-center font-bold text-slate-400 bg-slate-50/40">{{ $idx + 1 }}</td>
                                            @endif

                                            @foreach ($headers as $cIdx => $h)
                                                @php
                                                    $activeRowMerge = null;
                                                    $isRowHidden = false;
                                                    if (!empty($rowMerges) && is_array($rowMerges)) {
                                                        foreach ($rowMerges as $rm) {
                                                            $startC = (int) ($rm['colIdx'] ?? 0);
                                                            $endC = isset($rm['endCol']) ? (int) $rm['endCol'] : $startC;
                                                            $startR = (int) ($rm['startRow'] ?? 0);
                                                            $endR = (int) ($rm['endRow'] ?? 0);
                                                            if ($idx >= $startR && $idx <= $endR && $cIdx >= $startC && $cIdx <= $endC) {
                                                                if ($idx === $startR && $cIdx === $startC) {
                                                                    $activeRowMerge = $rm;
                                                                } else {
                                                                    $isRowHidden = true;
                                                                }
                                                                break;
                                                            }
                                                        }
                                                    }
                                                @endphp

                                                @if (!$isRowHidden)
                                                    @php
                                                        $pCustom = $summary['cell_styles']["{$idx}_{$cIdx}"] ?? null;
                                                        $pInline = '';
                                                        if ($pCustom) {
                                                            if (!empty($pCustom['bg'])) $pInline .= 'background-color: ' . $pCustom['bg'] . '; ';
                                                            if (!empty($pCustom['color'])) $pInline .= 'color: ' . $pCustom['color'] . '; ';
                                                            if (!empty($pCustom['bold'])) $pInline .= 'font-weight: 700; ';
                                                        }
                                                        $displayCell = $activeRowMerge['value'] ?? ($cells[$cIdx] ?? ($r[$h] ?? '-'));
                                                        if (is_array($displayCell)) {
                                                            $displayCell = implode(', ', array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $displayCell), fn ($v) => $v !== ''));
                                                            if ($displayCell === '') $displayCell = '-';
                                                        }
                                                    @endphp
                                                    <td @if($activeRowMerge) rowspan="{{ $activeRowMerge['rowspan'] ?? 1 }}" colspan="{{ $activeRowMerge['colspan'] ?? 1 }}" @endif
                                                        style="{{ $pInline }}"
                                                        class="py-2 px-2.5 border-b border-r border-slate-200 {{ $isTotalRow ? 'font-bold bg-slate-100/70 text-slate-900' : 'text-slate-800' }} {{ $cIdx === 0 && $hasNoInHeaders ? 'text-center font-bold text-slate-500 bg-slate-50/40' : '' }} {{ $activeRowMerge ? 'bg-indigo-50/30 align-middle font-medium' : '' }} {{ ($activeRowMerge['colspan'] ?? 1) > 1 ? 'text-center font-semibold' : '' }}">
                                                        {{ $displayCell }}
                                                    </td>
                                                @endif
                                            @endforeach
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>

                            {{-- Footer Table (Total, Rata-rata & Persentase) --}}
                            @if ($hasTotal || $hasAverage || $hasPercentage)
                                @php
                                    $previewCalcIndices = !empty($calcRows)
                                        ? array_values(array_filter($calcRows, fn ($i) => isset($rows[$i])))
                                        : array_values(array_filter(array_keys($rows), function ($i) use ($tableCode, $rows) {
                                            if ($tableCode === '2.C' && $i === 0) return false;
                                            if ($tableCode === '2.D' && strtolower(trim((string) ($rows[$i]['cells'][0] ?? ''))) === 'jumlah lulusan') return false;
                                            return true;
                                        }));
                                    $previewHasNo = in_array(strtolower($headers[0] ?? ''), ['no', 'no.']);
                                    $parsePreviewCalcVal = static function ($raw): ?float {
                                        $s = trim((string) ($raw ?? ''));
                                        if ($s === '' || $s === '-' || $s === '…' || $s === '...') {
                                            return null;
                                        }
                                        $lower = mb_strtolower($s);
                                        if (in_array($lower, ['√', '✓', '✔', '☑', 'v', 'x', 'ya', 'yes', 'ada', 'true'], true)) {
                                            return 1.0;
                                        }
                                        return is_numeric($s) ? (float) $s : null;
                                    };
                                    $distinctHibahCount = 0;
                                    $nonEmptyJudulCount = 0;
                                    $distinctMitraCount = 0;
                                    if ($tableCode === '3.A.2' || $tableCode === '4.A.2') {
                                        $hibahSet = [];
                                        foreach ($rows as $rItem) {
                                            if (!is_array($rItem) || !empty($rItem['is_total'])) continue;
                                            $rCells = $rItem['cells'] ?? array_values($rItem);
                                            $vHibah = trim((string) ($rCells[4] ?? ''));
                                            if ($vHibah !== '' && $vHibah !== '-' && $vHibah !== '…' && $vHibah !== '...') {
                                                $hibahSet[mb_strtolower($vHibah)] = true;
                                            }
                                            $vJudul = trim((string) ($rCells[2] ?? ''));
                                            if ($vJudul !== '' && $vJudul !== '-' && $vJudul !== '…' && $vJudul !== '...') {
                                                $nonEmptyJudulCount++;
                                            }
                                        }
                                        $distinctHibahCount = count($hibahSet);
                                    }
                                    if ($tableCode === '3.C.1' || $tableCode === '4.C.1') {
                                        $mitraSet = [];
                                        foreach ($rows as $rItem) {
                                            if (!is_array($rItem) || !empty($rItem['is_total'])) continue;
                                            $rCells = $rItem['cells'] ?? array_values($rItem);
                                            $vMitra = trim((string) ($rCells[2] ?? ''));
                                            if ($vMitra !== '' && $vMitra !== '-' && $vMitra !== '…' && $vMitra !== '...') {
                                                $mitraSet[mb_strtolower($vMitra)] = true;
                                            }
                                        }
                                        $distinctMitraCount = count($mitraSet);
                                    }
                                    if ($tableCode === '4.C.2') {
                                        foreach ($rows as $rItem) {
                                            if (!is_array($rItem) || !empty($rItem['is_total'])) continue;
                                            $rCells = $rItem['cells'] ?? array_values($rItem);
                                            $vJudul = trim((string) ($rCells[2] ?? ''));
                                            if ($vJudul !== '' && $vJudul !== '-' && $vJudul !== '…' && $vJudul !== '...') {
                                                $nonEmptyJudulCount++;
                                            }
                                        }
                                    }
                                @endphp
                                <tfoot class="border-t-2 border-slate-300 bg-slate-100 font-semibold text-slate-700">
                                    @if ($tableCode === '4.C.2' && $hasTotal)
                                        <tr class="bg-slate-50 border-b border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200">#</td>
                                            @endif
                                            <td colspan="2" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200">Jumlah Judul PkM</td>
                                            <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200">{{ $nonEmptyJudulCount }}</td>
                                            <td colspan="{{ max(1, count($headers) - 3) }}" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                        </tr>
                                    @endif
                                    @if ($hasTotal)
                                        <tr>
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200">∑</td>
                                            @endif
                                            @foreach ($headers as $cIdx => $h)
                                                <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                                    @if ($cIdx === $totalLabelCol)
                                                        <span class="font-black text-slate-900 text-xs">{{ $totalLabelText }}</span>
                                                    @elseif (in_array($cIdx, $sumCols))
                                                        @php
                                                            $colSum = 0;
                                                            foreach ($previewCalcIndices as $rIdx) {
                                                                $item = $rows[$rIdx];
                                                                $parsedVal = $parsePreviewCalcVal($item['cells'][$cIdx] ?? ($item[$h] ?? null));
                                                                if ($parsedVal !== null) {
                                                                    $colSum += $parsedVal;
                                                                }
                                                            }
                                                        @endphp
                                                        <span class="font-bold text-emerald-800 text-xs font-mono">{{ $colSum }}</span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                    @if ($tableCode === '2.D' && $pctBaseRow !== null && isset($rows[$pctBaseRow]))
                                        @php $gradRow = $rows[$pctBaseRow]; @endphp
                                        <tr class="bg-slate-50 border-t border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200">#</td>
                                            @endif
                                            @foreach ($headers as $cIdx => $h)
                                                <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                                    @if ($cIdx === $totalLabelCol)
                                                        <span class="font-black text-slate-900 text-xs">{{ $gradRow['cells'][0] ?? 'Jumlah Lulusan' }}</span>
                                                    @elseif (in_array($cIdx, $sumCols))
                                                        <span class="font-bold text-slate-800 text-xs font-mono">{{ $gradRow['cells'][$cIdx] ?? ($gradRow[$h] ?? '-') }}</span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                    @if (($tableCode === '3.A.2' || $tableCode === '4.A.2') && $hasTotal)
                                        <tr class="bg-slate-50 border-t border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200">#</td>
                                            @endif
                                            <td colspan="2" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200">{{ $tableCode === '3.A.2' ? 'Jumlah Penelitian' : 'Jumlah PkM' }}</td>
                                            <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200">{{ $nonEmptyJudulCount }}</td>
                                            <td colspan="{{ max(1, count($headers) - 3) }}" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                        </tr>
                                        <tr class="bg-slate-50 border-t border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200">#</td>
                                            @endif
                                            <td colspan="4" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200">{{ $tableCode === '4.A.2' ? 'Jumlah Jenis Hibah PkM' : 'Jumlah Jenis Hibah' }}</td>
                                            <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200">{{ $distinctHibahCount }}</td>
                                            <td colspan="{{ max(1, count($headers) - 5) }}" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                        </tr>
                                    @endif
                                    @if (($tableCode === '3.C.1' || $tableCode === '4.C.1') && $hasTotal)
                                        <tr class="bg-slate-50 border-t border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200">#</td>
                                            @endif
                                            <td colspan="2" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200">Jumlah Mitra Kerjasama</td>
                                            <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200">{{ $distinctMitraCount }}</td>
                                            <td colspan="{{ max(1, count($headers) - 3) }}" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                        </tr>
                                    @endif
                                    @if ($hasPercentage)
                                        <tr class="bg-sky-50/80 border-t border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-sky-700 border-r border-slate-300 bg-sky-100">%</td>
                                            @endif
                                            @php
                                                $previewGrandSum = 0;
                                                foreach ($sumCols as $sCol) {
                                                    foreach ($previewCalcIndices as $rIdx) {
                                                        $item = $rows[$rIdx];
                                                        $parsedVal = $parsePreviewCalcVal($item['cells'][$sCol] ?? ($item[$headers[$sCol] ?? ''] ?? null));
                                                        if ($parsedVal !== null) {
                                                            $previewGrandSum += $parsedVal;
                                                        }
                                                    }
                                                }
                                            @endphp
                                            @foreach ($headers as $cIdx => $h)
                                                <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                                    @if ($cIdx === $totalLabelCol)
                                                        <span class="font-black text-slate-900 text-xs">{{ $percentageLabelText }}</span>
                                                    @elseif (in_array($cIdx, $sumCols))
                                                        @php
                                                            $colSum = 0;
                                                            foreach ($previewCalcIndices as $rIdx) {
                                                                $item = $rows[$rIdx];
                                                                $parsedVal = $parsePreviewCalcVal($item['cells'][$cIdx] ?? ($item[$h] ?? null));
                                                                if ($parsedVal !== null) {
                                                                    $colSum += $parsedVal;
                                                                }
                                                            }
                                                            if ($pctBaseRow !== null && isset($rows[$pctBaseRow])) {
                                                                $baseVal = (float)($rows[$pctBaseRow]['cells'][$cIdx] ?? ($rows[$pctBaseRow][$h] ?? 0));
                                                                $pct = $baseVal > 0 ? number_format(($colSum / $baseVal) * 100, 1) . '%' : '0.0%';
                                                            } else {
                                                                $pct = $previewGrandSum > 0 ? number_format(($colSum / $previewGrandSum) * 100, 1) . '%' : '0.0%';
                                                            }
                                                        @endphp
                                                        <span class="font-bold text-sky-800 text-xs font-mono">{{ $pct }}</span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                    @if ($hasAverage)
                                        <tr class="bg-amber-50/80 border-t border-slate-200">
                                            @if (!$previewHasNo)
                                                <td class="py-2 px-3 text-center font-mono font-bold text-amber-700 border-r border-slate-300 bg-amber-100">x̄</td>
                                            @endif
                                            @foreach ($headers as $cIdx => $h)
                                                <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                                    @if ($cIdx === $totalLabelCol)
                                                        <span class="font-black text-slate-900 text-xs">{{ $averageLabelText }}</span>
                                                    @elseif (in_array($cIdx, $sumCols))
                                                        @php
                                                            $colSum = 0;
                                                            $colCount = 0;
                                                            foreach ($previewCalcIndices as $rIdx) {
                                                                $item = $rows[$rIdx];
                                                                $parsedVal = $parsePreviewCalcVal($item['cells'][$cIdx] ?? ($item[$h] ?? null));
                                                                if ($parsedVal !== null) {
                                                                    $colSum += $parsedVal;
                                                                    $colCount++;
                                                                }
                                                            }
                                                            $colAvg = $colCount > 0 ? round($colSum / $colCount, 2) : 0;
                                                        @endphp
                                                        <span class="font-bold text-amber-800 text-xs font-mono">{{ $colAvg }}</span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif
                                </tfoot>
                            @endif
                        </table>
                    </div>

                    {{-- Note Box (Keterangan) --}}
                    @if ($note)
                        <div class="mt-4 rounded-xl border border-amber-200/80 bg-amber-50/60 p-3.5 text-xs text-amber-900 flex items-start gap-2 shadow-2xs">
                            <span class="font-bold shrink-0 text-amber-800">Keterangan :</span>
                            <span class="italic text-amber-900">{{ $note }}</span>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- ──────────────────────────────────────────────────────────── --}}
        {{-- SECTION 2: MODE EDIT (Halaman Penuh, Horizontal Scrollable)  --}}
        {{-- ──────────────────────────────────────────────────────────── --}}
        @if ($routePrefix === 'unit')
            <div x-show="viewMode === 'edit'" class="flex-1 min-h-0 min-w-0 flex flex-col w-full max-w-full overflow-hidden"
                 x-data="lkpsTableEditor('{{ $tableCode }}', {{ $headersJson }}, {{ $rowsJson }}, {{ $summaryJson }}, {{ (int) auth()->id() }})"
                 @keydown.window="if (viewMode === 'edit' && ($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 's') { $event.preventDefault(); saveTableData(); }">

                {{-- Ribbon Header & Status Sinkronisasi (Bisa di-Minimize / Expand) --}}
                <div x-data="{
                        toolbarMinimized: (() => { try { return localStorage.getItem('siladata_lkps_toolbar_minimized') === '1'; } catch (e) { return false; } })(),
                        toggleToolbar() {
                            this.toolbarMinimized = !this.toolbarMinimized;
                            try { localStorage.setItem('siladata_lkps_toolbar_minimized', this.toolbarMinimized ? '1' : '0'); } catch (e) {}
                        }
                     }"
                     class="shrink-0 bg-white border-b border-slate-200 px-4 sm:px-6 pt-2 pb-2 space-y-2 shadow-2xs select-none">
                    {{-- Baris 1: Identitas Editor, Dimensi Grid, Status Draft & Tombol Minimize --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 font-bold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                <svg class="h-3.5 w-3.5 text-emerald-600" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                                <span>Editor Excel</span>
                            </span>
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-bold text-slate-700"><span x-text="rows.length"></span> baris × <span x-text="headers.length"></span> kolom</span>
                            <span x-show="headerStructure" class="rounded-lg bg-violet-100 px-2.5 py-1 font-bold text-violet-800">Kolom Gabungan Aktif</span>
                            <span x-show="rowMerges && rowMerges.length > 0" class="rounded-lg bg-indigo-100 px-2.5 py-1 font-bold text-indigo-800">
                                <span x-text="rowMerges.length"></span> Baris Digabung
                            </span>

                            {{-- Indikator Status Auto-Save / Perubahan Belum Tersimpan --}}
                            <template x-if="hasUnsavedChanges">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1 text-[11px] font-bold text-amber-800"
                                      title="Perubahan Anda disimpan otomatis sebagai draft di browser agar bisa dilanjutkan kapan saja, namun belum dikirim ke server.">
                                    <span class="h-2 w-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span>Draft Lokal Tersimpan <span x-show="lastAutoSavedLabel" x-text="'(' + lastAutoSavedLabel + ')'"></span> · Belum Disimpan ke Server</span>
                                </span>
                            </template>
                            <template x-if="!hasUnsavedChanges">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-500">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    <span>Semua perubahan tersimpan</span>
                                </span>
                            </template>
                        </div>

                        <div class="flex items-center gap-2">
                            <span x-show="saveStatusMessage" x-text="saveStatusMessage" class="text-xs font-bold text-emerald-700 hidden sm:inline"></span>
                            <button type="button" @click="toggleToolbar()"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition"
                                :title="toolbarMinimized ? 'Tampilkan semua tombol alat editor' : 'Sembunyikan tombol alat agar area tabel lebih luas'">
                                <span x-text="toolbarMinimized ? 'Buka Toolbar' : 'Minimize Toolbar'">Minimize Toolbar</span>
                                <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="toolbarMinimized ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Baris 2: Excel Action Ribbon (Terkelompok Rapi, bisa di-minimize) --}}
                    <div x-show="!toolbarMinimized" x-cloak class="flex flex-wrap items-center gap-1.5 pt-1.5 border-t border-slate-100">
                        {{-- Grup Undo / Redo --}}
                        <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50/70 p-0.5">
                            <button type="button" @click="undo()" :disabled="undoStack.length === 0 && JSON.stringify(buildStateSnapshot()) === lastHistorySnap"
                                class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-white hover:shadow-2xs transition disabled:opacity-35 disabled:pointer-events-none"
                                title="Undo (Ctrl+Z)">
                                <span>↶</span>
                                <span class="hidden lg:inline">Undo</span>
                            </button>
                            <button type="button" @click="redo()" :disabled="redoStack.length === 0"
                                class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-white hover:shadow-2xs transition disabled:opacity-35 disabled:pointer-events-none"
                                title="Redo (Ctrl+Y)">
                                <span>↷</span>
                                <span class="hidden lg:inline">Redo</span>
                            </button>
                        </div>

                        <span class="h-5 w-px bg-slate-200 mx-0.5"></span>

                        {{-- Grup Clipboard (Tempel & Salin) --}}
                        <div class="inline-flex items-center gap-1">
                            <button type="button" @click="openPasteModal()"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-100 transition"
                                title="Tempel data yang disalin dari Microsoft Excel atau Google Sheets">
                                <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                                </svg>
                                <span>Tempel dari Excel</span>
                            </button>
                            <button type="button" @click="copySelection(!isMultiCellSelected())"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                                :title="isMultiCellSelected() ? 'Salin sel yang sedang diblok (Ctrl+C)' : 'Salin seluruh isi tabel ke clipboard (format Excel)'">
                                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                                </svg>
                                <span x-text="isMultiCellSelected() ? 'Salin Sel' : 'Salin Tabel'"></span>
                            </button>
                        </div>

                        <span class="h-5 w-px bg-slate-200 mx-0.5"></span>

                        {{-- Grup Baris & Kolom --}}
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5">
                            <button type="button" @click="pushHistoryNow(); tableCode === '2.B.1' ? addRow2B1() : (tableCode === '2.B.2' ? addRow2B2() : addRow())"
                                class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-bold text-violet-700 hover:bg-violet-50 transition" title="Tambah 1 baris kosong">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                <span>+1 Baris</span>
                            </button>
                            <span class="text-slate-200 my-auto">|</span>
                            <button type="button" @click="pushHistoryNow(); addRowsBatch(5)" class="rounded-md px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 transition" title="Tambah 5 baris">+5</button>
                            <span class="text-slate-200 my-auto">|</span>
                            <button type="button" @click="pushHistoryNow(); addRowsBatch(10)" class="rounded-md px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 transition" title="Tambah 10 baris">+10</button>
                        </div>

                        <button type="button" @click="pushHistoryNow(); addColumn()" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition" title="Tambah kolom baru ke tabel">
                            <span class="font-bold text-emerald-600 leading-none text-sm">+</span>
                            <span>Kolom</span>
                        </button>

                        <span class="h-5 w-px bg-slate-200 mx-0.5"></span>

                        {{-- Grup Tandai & Gabung Kolom / Sel --}}
                        <button type="button" @click="colSelectStickyMode = !colSelectStickyMode"
                            :style="colSelectStickyMode ? 'background-color: #2563eb; color: #ffffff; border-color: #1d4ed8;' : ''"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-blue-50 transition"
                            title="Aktifkan untuk langsung mengklik beberapa judul kolom lalu menggabungkannya">
                            <span>☑</span>
                            <span x-text="colSelectStickyMode ? 'Mode Tandai Kolom: Aktif' : 'Tandai Judul Kolom'"></span>
                        </button>

                        <button type="button" @click="openMergeModal(selectedHeaderCols.length >= 2 ? 'columns' : 'rows')" class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50/90 px-2.5 py-1 text-xs font-bold text-indigo-700 hover:bg-indigo-100 transition" title="Gabungkan kolom header (Colspan) atau baris vertikal (Rowspan)">
                            <span>Gabung Sel / Kolom</span>
                        </button>

                        <button type="button" @click="openMergeModal('active')" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition" title="Lihat daftar gabungan kolom & baris, atau pisahkan kembali">
                            <span>↺ Kelola Gabungan</span>
                        </button>

                        <button type="button" @click="pushHistoryNow(); toggleTotalRow()"
                            :class="hasTotal ? 'bg-violet-100 text-violet-800 border-violet-300 font-bold' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 font-semibold'"
                            class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs transition"
                            title="Aktifkan atau matikan baris Jumlah / Penjumlahan di bawah tabel">
                            <span class="font-bold leading-none" :class="hasTotal ? 'text-violet-700' : 'text-slate-400'">∑</span>
                            <span x-text="hasTotal ? 'Jumlah: Aktif' : '+ Baris Jumlah'">+ Baris Jumlah</span>
                        </button>

                        <button type="button" @click="pushHistoryNow(); toggleAverageRow()"
                            :class="hasAverage ? 'bg-amber-100 text-amber-800 border-amber-300 font-bold' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 font-semibold'"
                            class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs transition"
                            title="Aktifkan atau matikan baris Rata-rata di bawah tabel">
                            <span class="font-bold leading-none" :class="hasAverage ? 'text-amber-700' : 'text-slate-400'">x̄</span>
                            <span x-text="hasAverage ? 'Rata-rata: Aktif' : '+ Baris Rata-rata'">+ Baris Rata-rata</span>
                        </button>

                        <button type="button" @click="pushHistoryNow(); togglePercentageRow()"
                            :class="hasPercentage ? 'bg-sky-100 text-sky-800 border-sky-300 font-bold' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 font-semibold'"
                            class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs transition"
                            title="Aktifkan atau matikan baris Persentase di bawah tabel">
                            <span class="font-bold leading-none" :class="hasPercentage ? 'text-sky-700' : 'text-slate-400'">%</span>
                            <span x-text="hasPercentage ? 'Persentase: Aktif' : '+ Baris Persentase'">+ Baris Persentase</span>
                        </button>

                        <button type="button" @click="showSummaryConfigModal = true"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                            title="Atur otomatis atau kustom kolom & baris mana yang dihitung Total, Rata-rata, dan Persentase">
                            <span>⚙</span>
                            <span>Atur Hitung</span>
                        </button>

                        <button type="button" @click="pushHistoryNow(); resetToDefaultColumns()" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition" title="Pulihkan nama kolom ke format template resmi LAM INFOKOM">
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                            <span>Format Standar</span>
                        </button>

                        <button type="button" @click="pushHistoryNow(); removeEmptyRows()" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition" title="Hapus baris yang seluruhnya kosong">
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                            <span>Bersihkan Kosong</span>
                        </button>

                        <button x-show="!hasTotal && rows.some(r => r.is_total || (r.cells && r.cells.some(c => String(c).trim().toLowerCase() === 'total')))"
                            type="button" @click="pushHistoryNow(); removeTotalRows()"
                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                            title="Hapus baris yang berisi tulisan Total dari tabel ini">
                            <span>🗑️ Hapus Baris Total</span>
                        </button>
                    </div>
                </div>

                {{-- Contextual Action Bar (Hanya muncul saat ada sel/kolom yang dipilih atau gabungan aktif) --}}
                <div x-cloak x-show="selectedHeaderCols.length > 0 || canMergeSelectedCells() || selectionHasMerge()"
                     style="background-color: #eff6ff; border-bottom: 1.5px solid #93c5fd; color: #1e3a8a; height: 36px; min-height: 36px;"
                     class="shrink-0 px-4 sm:px-6 flex items-center justify-between gap-2 text-xs select-none overflow-x-auto whitespace-nowrap transition-colors">
                    <div class="flex items-center gap-2 min-w-0">
                        <template x-if="selectedHeaderCols.length > 0 && headerSubSelectOnly">
                            <div class="flex items-center gap-2 min-w-0">
                                <span style="background-color: #2563eb; color: #ffffff;" class="inline-flex h-5 items-center rounded-md px-2 text-[10px] font-bold shrink-0">
                                    <span x-text="selectedHeaderCols.length === 1 ? 'Sub-Kolom Ditandai' : (selectedHeaderCols.length + ' Sub-Kolom Ditandai')"></span>
                                </span>
                                <span class="truncate font-semibold" x-text="selectedHeaderCols.length === 1 ? ('Sub-kolom: ' + (headers[selectedHeaderCols[0]] || 'Kosong')) : 'Sub-kolom ditandai.'"></span>
                            </div>
                        </template>
                        <template x-if="selectedHeaderCols.length > 0 && !headerSubSelectOnly && getSelectedSingleGroup()">
                            <div class="flex items-center gap-2 min-w-0">
                                <span style="background-color: #2563eb; color: #ffffff;" class="inline-flex h-5 items-center rounded-md px-2 text-[10px] font-bold shrink-0">
                                    <span x-text="'Grup Kolom (' + selectedHeaderCols.length + ' Sub-Kolom)'"></span>
                                </span>
                                <span class="truncate font-semibold" x-text="'Judul Induk: ' + (getSelectedSingleGroup()?.title || 'Grup Kolom') + ' · Double-klik untuk ubah nama atau pisahkan grup.'"></span>
                            </div>
                        </template>
                        <template x-if="selectedHeaderCols.length > 0 && !headerSubSelectOnly && !getSelectedSingleGroup()">
                            <div class="flex items-center gap-2 min-w-0">
                                <span style="background-color: #2563eb; color: #ffffff;" class="inline-flex h-5 items-center rounded-md px-2 text-[10px] font-bold shrink-0">
                                    <span x-text="selectedHeaderCols.length + ' Kolom Ditandai'"></span>
                                </span>
                                <span x-show="selectedHeaderCols.length === 1" class="truncate">
                                    <strong>Tip:</strong> Klik kotak penanda / seret ke judul sebelah / <kbd class="px-1 py-0.5 rounded bg-white border border-blue-300 font-mono text-[10px]">Shift+Klik</kbd> judul lain untuk gabung kolom · <strong>Double-klik</strong> judul untuk ubah nama.
                                </span>
                                <span x-show="selectedHeaderCols.length >= 2" class="truncate font-semibold">
                                    Judul kolom siap digabung di bawah 1 header induk.
                                </span>
                            </div>
                        </template>
                        <template x-if="selectedHeaderCols.length === 0 && canMergeSelectedCells()">
                            <div class="flex items-center gap-2 min-w-0">
                                <span style="background-color: #2563eb; color: #ffffff;" class="inline-flex h-5 items-center rounded-md px-2 text-[10px] font-bold shrink-0">
                                    <span x-text="'Blok Sel ' + getActiveCellCoord()"></span>
                                </span>
                                <span class="truncate font-semibold">
                                    Blok sel ditandai (bisa gabung ke samping/kolom maupun ke bawah/baris).
                                </span>
                            </div>
                        </template>
                        <template x-if="selectedHeaderCols.length === 0 && !canMergeSelectedCells() && selectionHasMerge()">
                            <div class="flex items-center gap-2 min-w-0">
                                <span style="background-color: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe;" class="inline-flex h-5 items-center rounded-md px-2 text-[10px] font-bold shrink-0">
                                    Sel Gabungan
                                </span>
                                <span class="truncate">Sel ini merupakan sel gabungan. Anda bisa mengetik langsung atau klik <strong>Pisahkan Sel</strong>.</span>
                            </div>
                        </template>
                        <template x-if="selectedHeaderCols.length === 0 && !canMergeSelectedCells() && !selectionHasMerge()">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="truncate">💡 <strong>Tips Cepat:</strong> Seret beberapa sel untuk memblok &amp; gabung sel · Klik judul kolom untuk gabung header · Klik kanan untuk menu cepat.</span>
                            </div>
                        </template>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button x-show="canQuickMergeSelectedHeaders()" type="button" @click="openQuickMergeModal()"
                            style="background-color: #2563eb; color: #ffffff;"
                            class="inline-flex items-center gap-1 rounded-lg px-3 py-1 text-xs font-bold shadow-xs hover:opacity-95 transition">
                            <span>🔲 Gabungkan <span x-text="selectedHeaderCols.length"></span> Judul Kolom</span>
                        </button>
                        <button x-show="selectedHeaderCols.length === 1 && headerSubSelectOnly" type="button" @click="startEditingHeaderCol(selectedHeaderCols[0])"
                            style="background-color: #ffffff; color: #1e40af; border: 1px solid #93c5fd;"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold hover:opacity-95 transition">
                            ✎ Ubah Nama Sub-Kolom
                        </button>
                        <button x-show="selectedHeaderCols.length === 1 && headerSubSelectOnly" type="button" @click="clearSubHeaderTitle(selectedHeaderCols[0])"
                            style="background-color: #ffffff; color: #b45309; border: 1px solid #fcd34d;"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold hover:opacity-95 transition">
                            ✕ Kosongkan Sub-Judul
                        </button>
                        <button x-show="selectedHeaderCols.length === 1 && headerSubSelectOnly && headers.length > 1" type="button" @click="pushHistoryNow(); removeColumn(selectedHeaderCols[0])"
                            style="background-color: #fff1f2; color: #be123c; border: 1px solid #fda4af;"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold hover:opacity-95 transition">
                            🗑 Hapus Sub-Kolom
                        </button>
                        <button x-show="getSelectedSingleGroup()" type="button" @click="const g = getSelectedSingleGroup(); if (g) startEditingTier0Group({ colIdx: g.startCol })"
                            style="background-color: #ffffff; color: #1e40af; border: 1px solid #93c5fd;"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold hover:opacity-95 transition">
                            ✎ Ubah Nama Grup
                        </button>
                        <button x-show="getSelectedSingleGroup()" type="button" @click="pushHistoryNow(); const g = getSelectedSingleGroup(); const gIdx = g ? getColumnGroupAt(g.startCol) : -1; if (gIdx > -1) removeColumnGroup(gIdx); clearHeaderSelection();"
                            style="background-color: #fff1f2; color: #be123c; border: 1px solid #fda4af;"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold hover:opacity-95 transition">
                            ↺ Pisahkan Grup Kolom
                        </button>
                        <button x-show="selectedHeaderCols.length === 0 && canMergeSelectedCells()" type="button" @click="mergeSelectedCells()"
                            style="background-color: #059669; color: #ffffff;"
                            class="inline-flex items-center gap-1 rounded-lg px-3 py-1 text-xs font-bold shadow-xs hover:opacity-95 transition">
                            <span>🧱 Gabungkan Sel Terpilih</span>
                        </button>
                        <button x-show="selectedHeaderCols.length === 0 && selectionHasMerge()" type="button" @click="unmergeSelectedCells()"
                            style="background-color: #fff1f2; color: #be123c; border: 1px solid #fda4af;"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold hover:opacity-95 transition">
                            ↺ Pisahkan Sel
                        </button>
                        <button x-show="selectedHeaderCols.length > 0" type="button" @click="clearHeaderSelection()"
                            style="background-color: #ffffff; color: #1e40af; border: 1px solid #93c5fd;"
                            class="rounded-lg px-2.5 py-1 text-xs font-semibold hover:bg-blue-50 transition">
                            Batal
                        </button>
                    </div>
                </div>

                {{-- Formula Bar (Bilah Rumus & Koordinat Sel Aktif Excel + Tombol Navigasi Scroll) --}}
                <div class="shrink-0 bg-slate-50 border-b border-slate-300 px-4 sm:px-6 py-1.5 flex items-center gap-2 text-xs select-none">
                    <div class="flex items-center gap-1 px-2.5 py-0.5 bg-white border border-slate-300 rounded-md font-mono text-slate-800 font-bold shadow-2xs min-w-[76px] justify-center" title="Koordinat Sel / Rentang Aktif">
                        <span class="text-emerald-700 text-[10px] uppercase font-bold">SEL</span>
                        <span x-text="getActiveCellCoord()"></span>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-[11px] font-semibold text-slate-700 truncate max-w-[200px]" x-text="getActiveColName()" :title="getActiveColName()"></span>
                    <span class="font-serif italic font-bold text-slate-400 select-none text-xs px-1">fx</span>
                    <input type="text"
                        :value="activeCellVal"
                        @input="updateActiveCellValue($event.target.value)"
                        @keydown.enter.prevent="const nextR = activeRow + 1; if (nextR >= rows.length) addRow(); focusCell(nextR, activeCol);"
                        placeholder="Klik sel di bawah atau seret untuk memblok rentang sel (Shift+Klik juga didukung)..."
                        class="flex-1 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-800 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 shadow-2xs font-sans">

                    {{-- Tombol Navigasi Scroll Cepat (Geser Kiri / Kanan) --}}
                    <div class="flex items-center gap-1 shrink-0 border-l border-slate-300 pl-2">
                        <span class="text-[10px] text-slate-500 font-semibold hidden md:inline">Geser:</span>
                        <button type="button" @click="$refs.tableContainer.scrollBy({ left: -320, behavior: 'smooth' })"
                            class="h-6 px-2 flex items-center justify-center rounded bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 shadow-2xs font-bold text-xs"
                            title="Geser tabel ke kiri">◀ Kiri</button>
                        <button type="button" @click="$refs.tableContainer.scrollBy({ left: 320, behavior: 'smooth' })"
                            class="h-6 px-2 flex items-center justify-center rounded bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 shadow-2xs font-bold text-xs"
                            title="Geser tabel ke kanan">Kanan ▶</button>
                    </div>
                </div>

                {{-- CSS Scrollbar Kustom untuk Navigasi 4 Arah --}}
                <style>
                    .excel-viewport {
                        scrollbar-width: auto !important;
                        scrollbar-color: #64748b #e2e8f0 !important;
                        -webkit-overflow-scrolling: touch;
                        overflow-x: scroll !important;
                        overflow-y: auto !important;
                    }
                    .excel-viewport::-webkit-scrollbar {
                        width: 14px !important;
                        height: 14px !important;
                        display: block !important;
                    }
                    .excel-viewport::-webkit-scrollbar-track {
                        background: #f1f5f9 !important;
                        border-top: 1px solid #cbd5e1 !important;
                    }
                    .excel-viewport::-webkit-scrollbar-thumb {
                        background: #64748b !important;
                        border-radius: 7px !important;
                        border: 3px solid #f1f5f9 !important;
                    }
                    .excel-viewport::-webkit-scrollbar-thumb:hover {
                        background: #334155 !important;
                    }
                    .excel-viewport::-webkit-scrollbar-corner {
                        background: #e2e8f0 !important;
                    }
                </style>

                {{-- Canvas Tabel Luas & Spreadsheet Grid (Bidirectional Scroll: Horizontal & Vertikal) --}}
                <div x-ref="tableContainer" class="flex-1 min-h-0 min-w-0 w-full max-w-full overflow-x-scroll overflow-y-auto bg-slate-100 relative excel-viewport">
                    <table class="text-left text-xs border-collapse divide-none" style="min-width: 100%; width: max-content;">

                            @if ($tableCode === '2.B.1')
                                {{-- TABEL 2.B.1 KHUSUS --}}
                                <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 z-10 border-b-2 border-slate-300 shadow-xs">
                                    <tr>
                                        <th class="py-2.5 px-3 w-12 text-center bg-slate-100 border-r border-b border-slate-300 font-mono text-[11px] text-slate-500">No</th>
                                        <th class="py-2.5 px-4 min-w-[260px] border-r border-b border-slate-300">Mata Kuliah</th>
                                        <th class="py-2.5 px-3 w-20 text-center border-r border-b border-slate-300">SKS</th>
                                        <th class="py-2.5 px-3 w-24 text-center border-r border-b border-slate-300">Semester</th>
                                        <template x-for="(pl, plIdx) in headers" :key="plIdx">
                                            <th class="py-2 px-2 text-center min-w-[110px] bg-violet-50/60 border-r border-b border-slate-300">
                                                <div class="flex items-center justify-center gap-1">
                                                    <input type="text" x-model="headers[plIdx]"
                                                        class="w-full text-center bg-transparent border-0 focus:bg-white text-xs font-bold text-violet-900 py-1 px-1 rounded transition"
                                                        title="Klik untuk mengubah nama Profil Lulusan">
                                                    <button type="button" @click="removePlColumn(plIdx)" class="text-slate-300 hover:text-rose-500 font-bold px-1" title="Hapus kolom PL">×</button>
                                                </div>
                                            </th>
                                        </template>
                                        <th class="py-2.5 px-3 w-12 text-center border-b border-slate-300">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white">
                                    <template x-for="(row, idx) in rows" :key="idx">
                                        <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                                            <td class="py-2 px-3 text-center font-mono text-[11px] font-bold text-slate-400 bg-slate-50 border-r border-slate-200" x-text="idx + 1"></td>
                                            <td class="py-1.5 px-2 min-w-[260px] border-r border-slate-200">
                                                <input type="text" x-model="row.mata_kuliah" placeholder="Nama mata kuliah..."
                                                    class="w-full rounded border-slate-200 text-xs py-1 px-2 focus:border-violet-500 focus:ring-1 focus:ring-violet-500">
                                            </td>
                                            <td class="py-1.5 px-2 w-20 border-r border-slate-200">
                                                <input type="number" min="0" max="10" x-model.number="row.sks" @input="calcSummary2B1()"
                                                    class="w-full rounded border-slate-200 text-xs py-1 px-2 text-center focus:border-violet-500 focus:ring-1 focus:ring-violet-500">
                                            </td>
                                            <td class="py-1.5 px-2 w-24 border-r border-slate-200">
                                                <input type="number" min="1" max="8" x-model.number="row.semester"
                                                    class="w-full rounded border-slate-200 text-xs py-1 px-2 text-center focus:border-violet-500 focus:ring-1 focus:ring-violet-500">
                                            </td>
                                            <template x-for="(pl, plIdx) in headers" :key="plIdx">
                                                <td class="py-1.5 px-2 text-center bg-violet-50/10 border-r border-slate-200 min-w-[110px]">
                                                    <input type="checkbox"
                                                        :checked="row.profil_lulusan && (row.profil_lulusan[pl] == 1 || row.profil_lulusan[pl] === true)"
                                                        @change="togglePlCheck(row, pl, $event.target.checked)"
                                                        class="h-4 w-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                                </td>
                                            </template>
                                            <td class="py-1.5 px-2 text-center w-12">
                                                <button type="button" @click="removeRow(idx)" class="text-rose-400 hover:text-rose-600 p-1" title="Hapus baris">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>

                            @elseif ($tableCode === '2.B.2')
                                {{-- TABEL 2.B.2 KHUSUS --}}
                                <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 z-10 border-b-2 border-slate-300 shadow-xs">
                                    <tr>
                                        <th class="py-2.5 px-4 min-w-[320px] border-r border-b border-slate-300">Capaian Pembelajaran Lulusan (CPL)</th>
                                        <template x-for="(pl, plIdx) in headers" :key="plIdx">
                                            <th class="py-2 px-2 text-center min-w-[110px] bg-violet-50/60 border-r border-b border-slate-300">
                                                <div class="flex items-center justify-center gap-1">
                                                    <input type="text" x-model="headers[plIdx]"
                                                        class="w-full text-center bg-transparent border-0 focus:bg-white text-xs font-bold text-violet-900 py-1 px-1 rounded transition"
                                                        title="Klik untuk mengubah nama Profil Lulusan">
                                                    <button type="button" @click="removePlColumn(plIdx)" class="text-slate-300 hover:text-rose-500 font-bold px-1">×</button>
                                                </div>
                                            </th>
                                        </template>
                                        <th class="py-2.5 px-3 w-12 text-center border-b border-slate-300">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white">
                                    <template x-for="(row, idx) in rows" :key="idx">
                                        <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                                            <td class="py-1.5 px-3 min-w-[320px] border-r border-slate-200">
                                                <input type="text" x-model="row.cpl" placeholder="Contoh: CPL 01 - Mampu merancang sistem..."
                                                    class="w-full rounded border-slate-200 text-xs py-1 px-2 focus:border-violet-500 focus:ring-1 focus:ring-violet-500">
                                            </td>
                                            <template x-for="(pl, plIdx) in headers" :key="plIdx">
                                                <td class="py-1.5 px-2 text-center bg-violet-50/10 border-r border-slate-200 min-w-[110px]">
                                                    <input type="checkbox"
                                                        :checked="row.profil_lulusan && (row.profil_lulusan[pl] == 1 || row.profil_lulusan[pl] === true)"
                                                        @change="togglePlCheck(row, pl, $event.target.checked)"
                                                        class="h-4 w-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                                </td>
                                            </template>
                                            <td class="py-1.5 px-2 text-center w-12">
                                                <button type="button" @click="removeRow(idx)" class="text-rose-400 hover:text-rose-600 p-1" title="Hapus baris">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>

                            @elseif ($tableCode === '6')
                                {{-- TABEL 6 KHUSUS: KESESUAIAN VISI, MISI (3 Kolom x 4 Baris sesuai template resmi) --}}
                                <thead class="bg-slate-200/90 text-slate-900 font-bold border-b border-slate-300">
                                    <tr class="divide-x divide-slate-300">
                                        <th class="py-2.5 px-4 text-center w-1/3">Visi PT</th>
                                        <th class="py-2.5 px-4 text-center w-1/3">Visi UPPS</th>
                                        <th class="py-2.5 px-4 text-center w-1/3">Visi Keilmuan PS</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-200">
                                    <tr class="divide-x divide-slate-200">
                                        <td class="p-0 align-top">
                                            <textarea rows="4"
                                                :value="(rows[0] && rows[0].cells) ? (rows[0].cells[0] ?? '') : ''"
                                                @input="if (!rows[0]) rows[0] = { cells: ['', '', '', '', ''] }; setCellVal(rows[0], 0, $event.target.value)"
                                                placeholder="Tuliskan Visi Perguruan Tinggi (PT)..."
                                                class="w-full p-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none resize-y"></textarea>
                                        </td>
                                        <td class="p-0 align-top">
                                            <textarea rows="4"
                                                :value="(rows[0] && rows[0].cells) ? (rows[0].cells[1] ?? '') : ''"
                                                @input="if (!rows[0]) rows[0] = { cells: ['', '', '', '', ''] }; setCellVal(rows[0], 1, $event.target.value)"
                                                placeholder="Tuliskan Visi UPPS..."
                                                class="w-full p-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none resize-y"></textarea>
                                        </td>
                                        <td class="p-0 align-top">
                                            <textarea rows="4"
                                                :value="(rows[0] && rows[0].cells) ? (rows[0].cells[2] ?? '') : ''"
                                                @input="if (!rows[0]) rows[0] = { cells: ['', '', '', '', ''] }; setCellVal(rows[0], 2, $event.target.value)"
                                                placeholder="Tuliskan Visi Keilmuan Program Studi..."
                                                class="w-full p-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none resize-y"></textarea>
                                        </td>
                                    </tr>
                                    <tr class="divide-x divide-slate-300 bg-slate-200/90 font-bold text-slate-900">
                                        <td class="py-2.5 px-4 text-center">Misi PT</td>
                                        <td class="py-2.5 px-4 text-center">Misi UPPS</td>
                                        <td class="py-2.5 px-4 text-center">&nbsp;</td>
                                    </tr>
                                    <tr class="divide-x divide-slate-200">
                                        <td class="p-0 align-top">
                                            <textarea rows="4"
                                                :value="(rows[0] && rows[0].cells) ? (rows[0].cells[3] ?? '') : ''"
                                                @input="if (!rows[0]) rows[0] = { cells: ['', '', '', '', ''] }; setCellVal(rows[0], 3, $event.target.value)"
                                                placeholder="Tuliskan Misi Perguruan Tinggi (PT)..."
                                                class="w-full p-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none resize-y"></textarea>
                                        </td>
                                        <td class="p-0 align-top">
                                            <textarea rows="4"
                                                :value="(rows[0] && rows[0].cells) ? (rows[0].cells[4] ?? '') : ''"
                                                @input="if (!rows[0]) rows[0] = { cells: ['', '', '', '', ''] }; setCellVal(rows[0], 4, $event.target.value)"
                                                placeholder="Tuliskan Misi UPPS..."
                                                class="w-full p-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none resize-y"></textarea>
                                        </td>
                                        <td class="p-0 align-top">
                                            <textarea rows="4"
                                                :value="(rows[0] && rows[0].cells) ? (rows[0].cells[5] ?? '') : ''"
                                                @input="if (!rows[0]) rows[0] = { cells: ['', '', '', '', '', ''] }; setCellVal(rows[0], 5, $event.target.value)"
                                                placeholder="Tuliskan Misi Keilmuan PS (opsional)..."
                                                class="w-full p-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none resize-y"></textarea>
                                        </td>
                                    </tr>
                                </tbody>

                            @else
                                {{-- TABEL UMUM / STANDAR EXCEL SPREADSHEET GRID --}}
                                <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 z-20 border-b-2 border-slate-300 shadow-xs select-none">
                                    {{-- Baris Huruf Kolom Excel (A, B, C, D...) --}}
                                    <tr class="bg-slate-200/80 border-b border-slate-300">
                                        <th class="py-1 px-2 w-11 text-center bg-slate-200 text-slate-500 font-mono text-[10px] border-r border-slate-300 sticky top-0 left-0 z-30"></th>
                                        <template x-for="(col, cIdx) in headers" :key="'letter-' + cIdx">
                                            <th @mousedown="onColHeaderMouseDown($event, cIdx, 1, false)"
                                                @mouseenter="onColHeaderMouseEnter($event, cIdx, 1, false)"
                                                @contextmenu="openColContextMenu($event, cIdx)"
                                                :style="getColHeaderSelectionStyle(cIdx, true, false) || (activeCol === cIdx ? 'background-color: #d1fae5; color: #064e3b;' : 'background-color: #e2e8f0;')"
                                                class="py-1 px-2 text-center font-mono text-[10px] font-bold border-r border-slate-300 cursor-pointer transition"
                                                :class="isTopHeaderRowColSelected(cIdx) ? 'text-blue-900 font-black' : (activeCol === cIdx ? 'font-extrabold' : 'text-slate-600 hover:bg-slate-300/60')"
                                                title="Klik & seret untuk menandai beberapa kolom, atau klik kanan untuk menu kolom">
                                                <span x-text="getColLetter(cIdx)"></span>
                                            </th>
                                        </template>
                                        <th class="py-1 px-2 w-10 bg-slate-200 border-l border-slate-300"></th>
                                    </tr>

                                    {{-- Roadmap Top Row (khusus Tabel 3.A.2 & 4.A.2 sesuai template resmi) --}}
                                    <tr x-show="tableCode === '3.A.2' || tableCode === '4.A.2'" class="bg-slate-100">
                                        <th class="py-1.5 px-2 text-center bg-slate-200 text-slate-500 font-mono text-[11px] border-b border-r border-slate-300 sticky left-0 z-30">RM</th>
                                        <th class="py-1.5 px-2.5 text-center bg-slate-200/90 text-slate-900 font-bold text-xs border-b border-r border-slate-300">Roadmap</th>
                                        <th :colspan="Math.max(1, headers.length - 1)" class="p-0 bg-white border-b border-r border-slate-300">
                                            <input type="text"
                                                x-model="roadmapLink"
                                                @input="markDirty()"
                                                :placeholder="tableCode === '3.A.2' ? 'Tuliskan link ke dokumen roadmap penelitian...' : 'Link dokumen roadmap Pengabdian kepada Masyarakat...'"
                                                class="w-full py-1.5 px-3 text-xs text-slate-900 bg-white border-0 focus:ring-2 focus:ring-emerald-500 outline-none font-normal">
                                        </th>
                                        <th class="bg-slate-100 border-b border-slate-300 w-10"></th>
                                    </tr>

                                    {{-- Multi-tier Tier 1 (Jika ada header gabungan bertingkat aktif) --}}
                                    <tr x-show="headerStructure && headerStructure.length >= 2">
                                        <th :rowspan="headerStructure ? headerStructure.length : 2" class="py-2 px-2 w-11 text-center bg-slate-200 text-slate-500 font-mono text-[11px] border-b-2 border-r border-slate-300 sticky left-0 z-30 shadow-xs">#</th>
                                        <template x-for="(col, cIdx) in (headerStructure ? headerStructure[0] : [])" :key="'h0-' + cIdx">
                                            <th :rowspan="col.rowspan || 1"
                                                :colspan="col.colspan || 1"
                                                @mousedown="onColHeaderMouseDown($event, col.colIdx, col.colspan || 1, false)"
                                                @mouseenter="onColHeaderMouseEnter($event, col.colIdx, col.colspan || 1, false)"
                                                @dblclick="if (!col.colspan || col.colspan === 1) startEditingHeaderCol(col.colIdx); else startEditingTier0Group(col);"
                                                @contextmenu="openColContextMenu($event, col.colIdx)"
                                                :style="(col.width ? 'min-width: ' + col.width + ';' : 'min-width: 110px;') + getHeaderCustomStyle(0, col.colIdx) + ((col.colspan || 1) > 1 ? getColGroupHeaderSelectionStyle(col) : getColHeaderSelectionStyle(col.colIdx, false, true))"
                                                class="py-2 px-2.5 text-center border-b border-r border-slate-300 font-bold text-xs group/col cursor-pointer transition align-middle"
                                                :class="(col.colspan || 1) > 1 ? (isColGroupSelected(col) ? 'text-blue-950 font-black' : 'bg-slate-200/90 text-slate-900') : (isTopHeaderRowColSelected(col.colIdx) ? 'text-blue-950' : 'bg-slate-100 text-slate-800')">
                                                <div class="flex items-center justify-between gap-1">
                                                    <template x-if="(!col.colspan || col.colspan === 1) && col.colIdx !== undefined">
                                                        <button type="button"
                                                            @mousedown.stop
                                                            @click.stop="toggleColHeaderSelect($event, col.colIdx, false)"
                                                            :style="isTopHeaderRowColSelected(col.colIdx) ? 'background-color: #2563eb; color: #ffffff; border-color: #1d4ed8;' : ''"
                                                            :class="isTopHeaderRowColSelected(col.colIdx) ? 'opacity-100' : 'opacity-0 group-hover/col:opacity-100 bg-white text-slate-400 border-slate-300 hover:border-blue-500 hover:text-blue-600'"
                                                            class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-[9px] font-bold transition"
                                                            title="Tandai kolom ini (klik beberapa untuk gabung)">✓</button>
                                                    </template>

                                                    <template x-if="(col.colspan || 1) > 1 && col.colIdx !== undefined">
                                                        <button type="button"
                                                            @mousedown.stop
                                                            @click.stop="toggleColGroupSelect($event, col)"
                                                            :style="isColGroupSelected(col) ? 'background-color: #2563eb; color: #ffffff; border-color: #1d4ed8;' : ''"
                                                            :class="isColGroupSelected(col) ? 'opacity-100' : 'opacity-0 group-hover/col:opacity-100 bg-white text-slate-400 border-slate-300 hover:border-blue-500 hover:text-blue-600'"
                                                            class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-[9px] font-bold transition"
                                                            title="Tandai grup kolom ini sebagai 1 blok">✓</button>
                                                    </template>

                                                    <template x-if="(!col.colspan || col.colspan === 1) && editingHeaderCol === col.colIdx">
                                                        <input type="text"
                                                            :id="'header-input-' + col.colIdx"
                                                            x-model="col.label"
                                                            @mousedown.stop
                                                            @input="onHeaderTier0Input(col)"
                                                            @keydown.enter.prevent="finishEditingHeaderCol()"
                                                            @blur="finishEditingHeaderCol()"
                                                            class="w-full text-center border-0 bg-white text-xs font-bold p-0.5 text-slate-900 focus:ring-1 focus:ring-blue-500 rounded transition"
                                                            title="Ketik nama header lalu tekan Enter">
                                                    </template>

                                                    <template x-if="(col.colspan || 1) > 1 && editingTier0GroupCol === col.colIdx">
                                                        <input type="text"
                                                            :id="'header-group-input-' + col.colIdx"
                                                            x-model="col.label"
                                                            @mousedown.stop
                                                            @input="onHeaderTier0Input(col)"
                                                            @keydown.enter.prevent="finishEditingHeaderCol(); editingTier0GroupCol = null"
                                                            @blur="finishEditingHeaderCol(); editingTier0GroupCol = null"
                                                            class="w-full text-center border-0 bg-white text-xs font-bold p-0.5 text-violet-900 focus:ring-1 focus:ring-blue-500 rounded transition"
                                                            title="Ketik nama grup kolom lalu tekan Enter">
                                                    </template>

                                                    <template x-if="((!col.colspan || col.colspan === 1) && editingHeaderCol !== col.colIdx) || ((col.colspan || 1) > 1 && editingTier0GroupCol !== col.colIdx)">
                                                        <span class="flex-1 whitespace-normal leading-snug text-center px-1 min-h-[16px]" x-text="(col.label !== undefined && col.label !== null) ? col.label : ((col.colspan || 1) > 1 ? 'Grup Kolom' : 'Kolom')" title="Klik untuk tandai · Double-klik untuk ubah nama"></span>
                                                    </template>

                                                    <template x-if="(col.colspan || 1) > 1">
                                                        <div class="flex items-center gap-0.5 shrink-0">
                                                            <button type="button" @mousedown.stop @click.stop="startEditingTier0Group(col)"
                                                                class="opacity-0 group-hover/col:opacity-100 text-slate-500 hover:text-blue-600 p-0.5 rounded transition text-[11px]"
                                                                title="Ubah nama grup kolom">✎</button>
                                                            <button type="button"
                                                                @mousedown.stop
                                                                @click.stop="pushHistoryNow(); const gIdx = getColumnGroupAt(col.colIdx); if (gIdx > -1) removeColumnGroup(gIdx); else clearColumnGroups(); clearHeaderSelection();"
                                                                class="opacity-0 group-hover/col:opacity-100 shrink-0 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-bold text-rose-600 hover:bg-rose-50 border border-rose-200 transition"
                                                                title="Pisahkan gabungan kolom ini">↺ Pisah</button>
                                                        </div>
                                                    </template>

                                                    <template x-if="col.colIdx !== undefined && (!col.colspan || col.colspan === 1) && headers.length > 1">
                                                        <button type="button" @mousedown.stop @click.stop="pushHistoryNow(); removeColumn(col.colIdx)"
                                                            class="opacity-0 group-hover/col:opacity-100 text-slate-400 hover:text-rose-600 p-0.5 rounded transition shrink-0 font-bold text-xs"
                                                            title="Hapus kolom ini">
                                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </template>
                                                </div>
                                            </th>
                                        </template>
                                        <th :rowspan="headerStructure ? headerStructure.length : 2" class="py-2 px-2 w-10 text-center bg-slate-100 border-b-2 border-slate-300">
                                            <button type="button" @click="pushHistoryNow(); addColumn()" class="flex h-6 w-6 mx-auto items-center justify-center rounded bg-emerald-100 text-emerald-700 hover:bg-emerald-200 transition font-bold text-xs" title="Tambah kolom baru">+</button>
                                        </th>
                                    </tr>

                                    {{-- Multi-tier Tier 2 (Sub-Kolom atau Sub-Grup 3-Tier) --}}
                                    <tr x-show="headerStructure && headerStructure.length >= 2" class="bg-slate-100">
                                        <template x-for="(subCol, sIdx) in (headerStructure && headerStructure[1] ? headerStructure[1] : [])" :key="'h1-' + sIdx">
                                            <th :rowspan="subCol.rowspan || 1"
                                                :colspan="subCol.colspan || 1"
                                                @mousedown="onColHeaderMouseDown($event, subCol.colIdx, subCol.colspan || 1, true)"
                                                @mouseenter="onColHeaderMouseEnter($event, subCol.colIdx, subCol.colspan || 1, true)"
                                                @dblclick="if (!subCol.colspan || subCol.colspan === 1) startEditingHeaderCol(subCol.colIdx)"
                                                @contextmenu="openColContextMenu($event, subCol.colIdx)"
                                                :style="(subCol.width ? 'min-width: ' + subCol.width + ';' : 'min-width: 85px;') + getHeaderCustomStyle(1, subCol.colIdx) + getColHeaderSelectionStyle(subCol.colIdx, headerSubSelectOnly, true, true)"
                                                class="py-1.5 px-2 text-center border-b border-r border-slate-300 font-bold text-xs group/col cursor-pointer transition"
                                                :class="subCol.is_dtpr_input ? 'bg-white p-0' : ((subCol.colspan || 1) > 1 ? 'bg-indigo-100/80 text-indigo-900 border-b-2 border-indigo-300' : (isColHeaderSelected(subCol.colIdx) ? 'text-blue-950' : (activeCol === subCol.colIdx ? 'bg-emerald-100 text-emerald-900 border-b-2 border-emerald-600' : 'text-slate-700')))">
                                                <template x-if="subCol.is_dtpr_input">
                                                    <input type="text"
                                                        x-model="dtprCounts[subCol.dtpr_idx]"
                                                        @mousedown.stop
                                                        @input="markDirty()"
                                                        placeholder="0"
                                                        class="w-full py-2 px-2 text-center border-0 bg-white text-xs font-bold text-slate-900 focus:ring-2 focus:ring-emerald-500 outline-none">
                                                </template>
                                                <div x-show="!subCol.is_dtpr_input" class="flex items-center justify-between gap-1">
                                                    <button x-show="!subCol.colspan || subCol.colspan === 1" type="button"
                                                        @mousedown.stop
                                                        @click.stop="toggleColHeaderSelect($event, subCol.colIdx, true)"
                                                        :style="headerSubSelectOnly && isColHeaderSelected(subCol.colIdx) ? 'background-color: #2563eb; color: #ffffff; border-color: #1d4ed8;' : ''"
                                                        :class="headerSubSelectOnly && isColHeaderSelected(subCol.colIdx) ? 'opacity-100' : 'opacity-0 group-hover/col:opacity-100 bg-white text-slate-400 border-slate-300 hover:border-blue-500 hover:text-blue-600'"
                                                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-[9px] font-bold transition"
                                                        title="Tandai sub-kolom ini">✓</button>
                                                    <template x-if="(!subCol.colspan || subCol.colspan === 1) && editingHeaderCol === subCol.colIdx">
                                                        <input type="text"
                                                            :id="'header-input-' + subCol.colIdx"
                                                            x-model="subCol.label"
                                                            @mousedown.stop
                                                            @input="if (headers[subCol.colIdx] !== undefined) headers[subCol.colIdx] = subCol.label"
                                                            @keydown.enter.prevent="finishEditingHeaderCol()"
                                                            @blur="finishEditingHeaderCol()"
                                                            class="w-full text-center border-0 bg-white text-xs font-bold text-slate-900 p-0.5 focus:ring-1 focus:ring-blue-500 rounded transition">
                                                    </template>
                                                    <template x-if="(subCol.colspan || 1) > 1 || editingHeaderCol !== subCol.colIdx">
                                                        <span class="flex-1 whitespace-normal leading-snug text-center min-h-[18px]"
                                                            x-text="(subCol.label !== undefined && subCol.label !== null) ? subCol.label : (headers[subCol.colIdx] ?? '')"
                                                            title="Klik untuk tandai · Double-klik untuk ubah nama sub-kolom"></span>
                                                    </template>
                                                    <div x-show="!subCol.colspan || subCol.colspan === 1" class="flex items-center gap-0.5 shrink-0">
                                                        <button type="button" @mousedown.stop @click.stop="startEditingHeaderCol(subCol.colIdx)"
                                                            class="opacity-0 group-hover/col:opacity-100 text-slate-400 hover:text-blue-600 p-0.5 rounded transition text-[11px]"
                                                            title="Ubah nama sub-kolom">✎</button>
                                                        <button x-show="headers.length > 1" type="button" @mousedown.stop @click.stop="pushHistoryNow(); removeColumn(subCol.colIdx)"
                                                            class="opacity-0 group-hover/col:opacity-100 text-slate-400 hover:text-rose-600 p-0.5 rounded transition font-bold text-xs"
                                                            title="Hapus sub-kolom ini">
                                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </div>
                                                </div>
                                            </th>
                                        </template>
                                    </tr>

                                    {{-- Multi-tier Tier 3 (Untuk header 3 tingkatan seperti Tabel 2.A.1) --}}
                                    <tr x-show="headerStructure && headerStructure.length >= 3" class="bg-slate-50">
                                        <template x-for="(leafCol, lIdx) in (headerStructure && headerStructure[2] ? headerStructure[2] : [])" :key="'h2-' + lIdx">
                                            <th :rowspan="leafCol.rowspan || 1"
                                                :colspan="leafCol.colspan || 1"
                                                @mousedown="onColHeaderMouseDown($event, leafCol.colIdx, leafCol.colspan || 1, true)"
                                                @mouseenter="onColHeaderMouseEnter($event, leafCol.colIdx, leafCol.colspan || 1, true)"
                                                @dblclick="if (!leafCol.colspan || leafCol.colspan === 1) startEditingHeaderCol(leafCol.colIdx)"
                                                @contextmenu="openColContextMenu($event, leafCol.colIdx)"
                                                :style="(leafCol.width ? 'min-width: ' + leafCol.width + ';' : 'min-width: 85px;') + getHeaderCustomStyle(2, leafCol.colIdx) + getColHeaderSelectionStyle(leafCol.colIdx, headerSubSelectOnly, true, true)"
                                                class="py-1.5 px-2 text-center border-b-2 border-r border-slate-300 text-slate-700 font-bold text-xs group/col cursor-pointer transition"
                                                :class="isColHeaderSelected(leafCol.colIdx) ? 'text-blue-950' : (activeCol === leafCol.colIdx ? 'bg-emerald-100 text-emerald-900 border-b-2 border-emerald-600' : '')">
                                                <div class="flex items-center justify-between gap-1">
                                                    <template x-if="editingHeaderCol === leafCol.colIdx">
                                                        <input type="text"
                                                            :id="'header-input-' + leafCol.colIdx"
                                                            x-model="leafCol.label"
                                                            @mousedown.stop
                                                            @input="if (headers[leafCol.colIdx] !== undefined) headers[leafCol.colIdx] = leafCol.label"
                                                            @keydown.enter.prevent="finishEditingHeaderCol()"
                                                            @blur="finishEditingHeaderCol()"
                                                            class="w-full text-center border-0 bg-white text-xs font-bold text-slate-900 p-0.5 focus:ring-1 focus:ring-blue-500 rounded transition">
                                                    </template>
                                                    <template x-if="editingHeaderCol !== leafCol.colIdx">
                                                        <span class="flex-1 whitespace-normal leading-snug text-center min-h-[18px]"
                                                            x-text="(leafCol.label !== undefined && leafCol.label !== null) ? leafCol.label : (headers[leafCol.colIdx] ?? '')"
                                                            title="Double-klik untuk ubah nama kolom"></span>
                                                    </template>
                                                </div>
                                            </th>
                                        </template>
                                    </tr>

                                    {{-- Header 1 Baris Standar Excel (Names) --}}
                                    <tr x-show="!headerStructure || headerStructure.length < 2">
                                        <th class="py-2 px-2 w-11 text-center bg-slate-200 text-slate-500 font-mono text-[11px] border-b-2 border-r border-slate-300 sticky left-0 z-30 shadow-xs">#</th>
                                        <template x-for="(col, cIdx) in headers" :key="'col-' + cIdx">
                                            <th @mousedown="onColHeaderMouseDown($event, cIdx, 1, false)"
                                                @mouseenter="onColHeaderMouseEnter($event, cIdx, 1, false)"
                                                @dblclick="startEditingHeaderCol(cIdx)"
                                                @contextmenu="openColContextMenu($event, cIdx)"
                                                class="py-2 px-2.5 border-b-2 border-r border-slate-300 transition group/col cursor-pointer"
                                                :class="isColHeaderSelected(cIdx) ? 'text-blue-950 font-black' : (activeCol === cIdx ? 'bg-emerald-100 text-emerald-900 border-b-2 border-emerald-600' : 'bg-slate-100 text-slate-700 hover:bg-slate-200/60')"
                                                :style="((cIdx === 0 && (headers[0] === 'No' || headers[0] === 'No.')) ? 'min-width: 60px; width: 60px;' : 'min-width: 170px;') + getColHeaderSelectionStyle(cIdx, false, true)">
                                                <div class="flex items-center justify-between gap-1.5">
                                                    <button type="button"
                                                        @mousedown.stop
                                                        @click.stop="toggleColHeaderSelect($event, cIdx)"
                                                        :style="isColHeaderSelected(cIdx) ? 'background-color: #2563eb; color: #ffffff; border-color: #1d4ed8;' : ''"
                                                        :class="isColHeaderSelected(cIdx) ? 'opacity-100' : 'opacity-0 group-hover/col:opacity-100 bg-white text-slate-400 border-slate-300 hover:border-blue-500 hover:text-blue-600'"
                                                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-[9px] font-bold transition"
                                                        title="Tandai judul kolom ini (klik beberapa kolom untuk digabung)">✓</button>

                                                    <template x-if="editingHeaderCol === cIdx">
                                                        <input type="text"
                                                            :id="'header-input-' + cIdx"
                                                            x-model="headers[cIdx]"
                                                            @mousedown.stop
                                                            @keydown.enter.prevent="finishEditingHeaderCol()"
                                                            @blur="finishEditingHeaderCol()"
                                                            class="w-full border-0 text-xs font-bold p-1 bg-white text-slate-900 focus:ring-2 focus:ring-blue-500 rounded transition outline-none">
                                                    </template>

                                                    <template x-if="editingHeaderCol !== cIdx">
                                                        <span class="flex-1 truncate text-left py-0.5 text-xs font-bold min-h-[18px]"
                                                              x-text="(headers[cIdx] !== undefined && headers[cIdx] !== null) ? headers[cIdx] : ('Kolom ' + (cIdx + 1))"
                                                              title="Klik untuk menandai · Seret / Shift+Klik untuk blok 2+ judul · Double-klik untuk ubah nama"></span>
                                                    </template>

                                                    <div class="flex items-center gap-0.5 shrink-0">
                                                        <button type="button" @mousedown.stop @click.stop="startEditingHeaderCol(cIdx)"
                                                            class="opacity-0 group-hover/col:opacity-100 text-slate-400 hover:text-blue-600 p-0.5 rounded transition text-[11px]"
                                                            title="Ubah nama judul kolom">✎</button>
                                                        <button type="button" @mousedown.stop @click.stop="pushHistoryNow(); removeColumn(cIdx)"
                                                            class="opacity-0 group-hover/col:opacity-100 text-slate-400 hover:text-rose-600 p-0.5 rounded transition font-bold text-xs"
                                                            title="Hapus kolom ini">
                                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </div>
                                                </div>
                                            </th>
                                        </template>
                                        <th class="py-2 px-2 w-10 text-center bg-slate-100 border-b-2 border-slate-300">
                                            <button type="button" @click="pushHistoryNow(); addColumn()" class="flex h-6 w-6 mx-auto items-center justify-center rounded bg-emerald-100 text-emerald-700 hover:bg-emerald-200 transition font-bold text-xs" title="Tambah kolom baru">+</button>
                                        </th>
                                    </tr>
                                </thead>

                                {{-- Spreadsheet Grid Data Cells --}}
                                <tbody class="bg-white select-none">
                                    <template x-for="(row, rIdx) in rows" :key="rIdx">
                                        <tr x-show="!(tableCode === '2.D' && pctBaseRow !== null && Number(pctBaseRow) === rIdx)" class="transition group" :class="row.is_total ? 'bg-slate-100/70 font-bold' : ''">
                                            {{-- Sticky Row Number Column (Excel Style: klik untuk pilih baris) --}}
                                            <td @click="selectRow(rIdx)"
                                                @contextmenu="openContextMenu($event, rIdx, 0)"
                                                :style="(rIdx >= getSelectionBounds().minR && rIdx <= getSelectionBounds().maxR) ? 'background-color: #d1fae5; color: #064e3b; font-weight: 700;' : 'background-color: #f1f5f9;'"
                                                class="py-1 px-2 text-center font-mono text-[11px] select-none border-b border-r border-slate-300 sticky left-0 z-10 cursor-pointer transition shadow-2xs"
                                                :class="(rIdx >= getSelectionBounds().minR && rIdx <= getSelectionBounds().maxR) ? '' : 'text-slate-500 hover:bg-slate-200'"
                                                title="Klik nomor baris untuk memilih seluruh baris, klik kanan untuk menu baris">
                                                <div class="flex items-center justify-center gap-0.5">
                                                    <span x-text="rIdx + 1"></span>
                                                    <button type="button" @click.stop="pushHistoryNow(); removeRow(rIdx)"
                                                        class="hidden group-hover:inline text-rose-500 hover:text-rose-700 text-[10px] ml-0.5 font-bold"
                                                        title="Hapus baris ini">×</button>
                                                </div>
                                            </td>

                                            {{-- Data Cells --}}
                                            <template x-for="(col, cIdx) in headers" :key="'cell-' + cIdx">
                                                <td @mousedown="onCellMouseDown($event, rIdx, cIdx)"
                                                    @mouseenter="onCellMouseEnter($event, rIdx, cIdx)"
                                                    @contextmenu="openContextMenu($event, rIdx, cIdx)"
                                                    class="p-0 border-b border-r border-slate-200 relative transition-colors"
                                                    :rowspan="getCellRowMerge(rIdx, cIdx) ? (getCellRowMerge(rIdx, cIdx).rowspan || 1) : 1"
                                                    :colspan="getCellRowMerge(rIdx, cIdx) ? (getCellRowMerge(rIdx, cIdx).colspan || 1) : 1"
                                                    :class="[
                                                        (activeRow === rIdx && activeCol === cIdx) ? 'z-10' : '',
                                                        isFillPreviewCell(rIdx, cIdx) ? 'bg-emerald-100/60 ring-1 ring-dashed ring-emerald-500' : '',
                                                        (!isCellSelected(rIdx, cIdx) && !isFillPreviewCell(rIdx, cIdx) && getCellRowMerge(rIdx, cIdx)) ? 'bg-indigo-50/30' : '',
                                                        (!isCellSelected(rIdx, cIdx) && !isFillPreviewCell(rIdx, cIdx) && !getCellRowMerge(rIdx, cIdx)) ? 'bg-white' : ''
                                                    ]"
                                                    :style="getCellStyle(rIdx, cIdx)">
                                                    <div class="relative w-full h-full flex items-center group/cell">
                                                        <input type="text"
                                                            :id="'cell-' + rIdx + '-' + cIdx"
                                                            :value="row.cells ? row.cells[cIdx] : ''"
                                                            @focus="onCellFocus(rIdx, cIdx)"
                                                            @input="setCellVal(row, cIdx, $event.target.value)"
                                                            @paste="pushHistoryNow(); handleExcelPaste($event, rIdx, cIdx)"
                                                            @keydown="handleKeyNavigation($event, rIdx, cIdx)"
                                                            :style="getCellInputStyle(rIdx, cIdx)"
                                                            class="w-full h-full py-2 px-2.5 text-xs text-slate-900 bg-transparent border-0 outline-none focus:outline-none focus:ring-0 font-sans select-text"
                                                            :class="[
                                                                row.is_total ? 'font-bold text-slate-900' : '',
                                                                (cIdx === 0 && (headers[0] === 'No' || headers[0] === 'No.')) ? 'text-center font-bold text-slate-500' : '',
                                                                (getCellRowMerge(rIdx, cIdx) && (getCellRowMerge(rIdx, cIdx).colspan || 1) > 1) ? 'text-center font-semibold' : ''
                                                            ]">

                                                        {{-- Excel Auto-Fill Handle di pojok kanan bawah sel/rentang terpilih --}}
                                                        <div x-show="(getCellRowMerge(rIdx, cIdx) ? Number(getCellRowMerge(rIdx, cIdx).endRow) : rIdx) === getSelectionBounds().maxR && (getCellRowMerge(rIdx, cIdx) ? Number(getCellRowMerge(rIdx, cIdx).endCol ?? getCellRowMerge(rIdx, cIdx).colIdx) : cIdx) === getSelectionBounds().maxC"
                                                             @mousedown="startFillHandle($event)"
                                                             style="background-color: #059669;"
                                                             class="absolute -bottom-[3px] -right-[3px] h-2.5 w-2.5 rounded-[1px] border border-white cursor-crosshair z-20 hover:scale-125 transition-transform shadow-2xs"
                                                             title="Seret ke bawah untuk mengisi otomatis (Auto-Fill seperti Excel)"></div>

                                                        {{-- Tombol Unmerge halus hanya saat hover --}}
                                                        <button x-show="getCellRowMerge(rIdx, cIdx)"
                                                            type="button"
                                                            @click.stop="pushHistoryNow(); unmergeCell(rIdx, cIdx)"
                                                            class="absolute top-1 right-1 opacity-0 group-hover/cell:opacity-100 flex h-4 w-4 items-center justify-center rounded bg-slate-500/80 text-white hover:bg-rose-600 text-[10px] transition z-10"
                                                            title="Pisahkan sel gabungan (Unmerge)">↺</button>
                                                    </div>
                                                </td>
                                            </template>
                                            {{-- Row Action Cell --}}
                                            <td class="py-1 px-1.5 text-center border-b border-slate-200 w-10 bg-white">
                                                <button type="button" @click="pushHistoryNow(); insertRow(rIdx, 'below')" class="text-slate-300 hover:text-emerald-600 p-1 rounded hover:bg-slate-100 transition" title="Sisipkan baris baru di bawah">+</button>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="rows.length === 0">
                                        <td :colspan="headers.length + 2" class="text-center py-12 text-slate-400 border-b border-slate-200">
                                            <p class="font-medium text-slate-600">Belum ada baris data pada tabel ini.</p>
                                            <p class="text-xs mt-1">Klik tombol <span class="font-bold text-emerald-700">+1 Baris</span> di toolbar atau gunakan tombol <span class="font-bold text-emerald-700">Tempel dari Excel</span>.</p>
                                        </td>
                                    </tr>
                                </tbody>
                            @endif

                            {{-- Footer Live Sum / Total, Average & Percentage Rows --}}
                            <tfoot class="border-t-2 border-slate-300 bg-slate-100 font-semibold text-slate-700" x-show="hasTotal || hasAverage || hasPercentage">
                                <tr x-show="tableCode === '4.C.2' && hasTotal" class="bg-slate-50 border-b border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200 sticky left-0 z-10">#</td>
                                    <td colspan="2" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200">Jumlah Judul PkM</td>
                                    <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200" x-text="countNonEmptyRows(2)"></td>
                                    <td :colspan="Math.max(1, headers.length - 3)" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="hasTotal">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200 sticky left-0 z-10">∑</td>
                                    <template x-for="(col, cIdx) in headers" :key="'foot-total-' + cIdx">
                                        <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                            <span x-show="cIdx === totalLabelCol" class="font-black text-slate-900 text-xs" x-text="totalLabel || 'Jumlah'"></span>
                                            <span x-show="sumCols.includes(cIdx)" class="font-bold text-emerald-800 text-xs font-mono" x-text="calcColumnSum(cIdx)"></span>
                                            <span x-show="cIdx !== totalLabelCol && !sumCols.includes(cIdx)" class="text-slate-300">-</span>
                                        </td>
                                    </template>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="tableCode === '2.D' && pctBaseRow !== null && rows[Number(pctBaseRow)]" class="bg-slate-50 border-t border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200 sticky left-0 z-10">#</td>
                                    <template x-for="(col, cIdx) in headers" :key="'foot-grad-' + cIdx">
                                        <td class="p-0 text-center border-r border-slate-200">
                                            <span x-show="cIdx === totalLabelCol" class="block py-2 px-2.5 font-black text-slate-900 text-xs" x-text="(rows[Number(pctBaseRow)] && rows[Number(pctBaseRow)].cells && rows[Number(pctBaseRow)].cells[0]) ? rows[Number(pctBaseRow)].cells[0] : 'Jumlah Lulusan'"></span>
                                            <input x-show="sumCols.includes(cIdx)" type="text"
                                                :value="(rows[Number(pctBaseRow)] && rows[Number(pctBaseRow)].cells) ? (rows[Number(pctBaseRow)].cells[cIdx] ?? '') : ''"
                                                @input="if (rows[Number(pctBaseRow)]) setCellVal(rows[Number(pctBaseRow)], cIdx, $event.target.value)"
                                                placeholder="0"
                                                class="w-full py-2 px-2.5 text-center text-xs font-bold text-slate-900 bg-yellow-50/70 border-0 focus:ring-1 focus:ring-violet-500 font-mono">
                                            <span x-show="cIdx !== totalLabelCol && !sumCols.includes(cIdx)" class="text-slate-300">-</span>
                                        </td>
                                    </template>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="(tableCode === '3.A.2' || tableCode === '4.A.2') && hasTotal" class="bg-slate-50 border-t border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200 sticky left-0 z-10">#</td>
                                    <td colspan="2" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200" x-text="tableCode === '3.A.2' ? 'Jumlah Penelitian' : 'Jumlah PkM'"></td>
                                    <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200" x-text="countNonEmptyRows(2)"></td>
                                    <td :colspan="Math.max(1, headers.length - 3)" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="(tableCode === '3.A.2' || tableCode === '4.A.2') && hasTotal" class="bg-slate-50 border-t border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200 sticky left-0 z-10">#</td>
                                    <td colspan="4" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200" x-text="tableCode === '4.A.2' ? 'Jumlah Jenis Hibah PkM' : 'Jumlah Jenis Hibah'"></td>
                                    <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200" x-text="countDistinctNonEmpty(4)"></td>
                                    <td :colspan="Math.max(1, headers.length - 5)" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="(tableCode === '3.C.1' || tableCode === '4.C.1') && hasTotal" class="bg-slate-50 border-t border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 border-r border-slate-300 bg-slate-200 sticky left-0 z-10">#</td>
                                    <td colspan="2" class="py-2 px-3 text-right font-black text-slate-900 text-xs border-r border-slate-200">Jumlah Mitra Kerjasama</td>
                                    <td class="py-2 px-2.5 text-center font-bold text-violet-700 text-xs font-mono border-r border-slate-200" x-text="countDistinctNonEmpty(2)"></td>
                                    <td :colspan="Math.max(1, headers.length - 3)" class="py-2 px-2.5 text-slate-300 text-center">-</td>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="hasPercentage" class="bg-sky-50/80 border-t border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-sky-700 border-r border-slate-300 bg-sky-100 sticky left-0 z-10">%</td>
                                    <template x-for="(col, cIdx) in headers" :key="'foot-pct-' + cIdx">
                                        <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                            <span x-show="cIdx === totalLabelCol" class="font-black text-slate-900 text-xs" x-text="percentageLabel || 'Persentase'"></span>
                                            <span x-show="sumCols.includes(cIdx)" class="font-bold text-sky-800 text-xs font-mono" x-text="calcColumnPct(cIdx)"></span>
                                            <span x-show="cIdx !== totalLabelCol && !sumCols.includes(cIdx)" class="text-slate-300">-</span>
                                        </td>
                                    </template>
                                    <td class="w-10"></td>
                                </tr>
                                <tr x-show="hasAverage" class="bg-amber-50/80 border-t border-slate-200">
                                    <td class="py-2 px-2 text-center font-mono font-bold text-amber-700 border-r border-slate-300 bg-amber-100 sticky left-0 z-10">x̄</td>
                                    <template x-for="(col, cIdx) in headers" :key="'foot-avg-' + cIdx">
                                        <td class="py-2 px-2.5 text-center border-r border-slate-200">
                                            <span x-show="cIdx === totalLabelCol" class="font-black text-slate-900 text-xs" x-text="averageLabel || 'Rata-rata'"></span>
                                            <span x-show="sumCols.includes(cIdx)" class="font-bold text-amber-800 text-xs font-mono" x-text="calcColumnAvg(cIdx)"></span>
                                            <span x-show="cIdx !== totalLabelCol && !sumCols.includes(cIdx)" class="text-slate-300">-</span>
                                        </td>
                                    </template>
                                    <td class="w-10"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                {{-- Modal Pengaturan Hitung Total, Rata-rata & Persentase (Otomatis / Kustom Kolom & Baris) --}}
                <div x-show="showSummaryConfigModal" x-cloak
                    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex min-h-screen items-center justify-center p-4">
                    <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <div class="border-b border-slate-200 bg-slate-900 px-5 py-4 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-white">Pengaturan Hitung Total, Rata-rata &amp; Persentase</h3>
                                <p class="text-xs text-slate-300 mt-0.5">Pilih mode otomatis atau tentukan sendiri kolom &amp; baris mana yang dihitung.</p>
                            </div>
                            <button type="button" @click="showSummaryConfigModal = false" class="text-slate-400 hover:text-white font-bold text-lg p-1">✕</button>
                        </div>

                        <div class="p-5 space-y-4 text-xs max-h-[75vh] overflow-y-auto">
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <span class="font-semibold text-slate-700">Deteksi kolom angka &amp; baris secara otomatis:</span>
                                <button type="button" @click="pushHistoryNow(); autoDetectCalcConfig()"
                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                                    Deteksi Otomatis
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Label Baris Jumlah</label>
                                    <input type="text" x-model="totalLabel" placeholder="Jumlah / Jumlah Rekognisi / ..."
                                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-violet-500 focus:ring-violet-500">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Label Baris Rata-rata</label>
                                    <input type="text" x-model="averageLabel" placeholder="Rata-rata"
                                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-amber-500 focus:ring-amber-500">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Label Baris Persentase</label>
                                    <input type="text" x-model="percentageLabel" placeholder="Persentase"
                                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-sky-500 focus:ring-sky-500">
                                </div>
                            </div>

                            <div>
                                <div class="font-bold text-slate-800 mb-2">1. Kolom yang Dihitung (Jumlah / Rata-rata / Persentase)</div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    <template x-for="(col, cIdx) in headers" :key="'cfg-col-' + cIdx">
                                        <label class="flex items-center gap-2 rounded-lg border px-2.5 py-2 cursor-pointer transition"
                                            :class="sumCols.includes(cIdx) ? 'border-emerald-400 bg-emerald-50 text-emerald-900 font-semibold' : 'border-slate-200 bg-white text-slate-600'">
                                            <input type="checkbox" :checked="sumCols.includes(cIdx)" @change="pushHistoryNow(); toggleCalcCol(cIdx)" class="rounded text-emerald-600 focus:ring-emerald-500">
                                            <span class="truncate" x-text="(cIdx + 1) + '. ' + (col || ('Kolom ' + (cIdx + 1)))"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-slate-800">2. Baris yang Ikut Dihitung</span>
                                    <button type="button" @click="pushHistoryNow(); calcRows = []" class="text-[11px] font-bold text-violet-700 hover:underline">
                                        Pakai Semua Baris (Otomatis)
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-2.5 bg-slate-50/50">
                                    <template x-for="(r, rIdx) in rows" :key="'cfg-row-' + rIdx">
                                        <label class="flex items-center gap-2 rounded-lg border px-2.5 py-1.5 cursor-pointer transition"
                                            :class="getTargetRowIndices().includes(rIdx) ? 'border-violet-300 bg-violet-50 text-violet-900 font-semibold' : 'border-slate-200 bg-white text-slate-500'">
                                            <input type="checkbox" :checked="getTargetRowIndices().includes(rIdx)" @change="pushHistoryNow(); toggleCalcRow(rIdx)" class="rounded text-violet-600 focus:ring-violet-500">
                                            <span class="truncate" x-text="'Baris ' + (rIdx + 1) + ': ' + ((r.cells && r.cells[0]) ? r.cells[0] : '-')"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1.5">3. Baris Pembagi untuk Persentase (Opsional)</label>
                                <select x-model="pctBaseRow" @change="pushHistoryNow()" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-sky-500 focus:ring-sky-500">
                                    <option :value="null">Otomatis (Proporsi terhadap Total Keseluruhan)</option>
                                    <template x-for="(r, rIdx) in rows" :key="'cfg-base-' + rIdx">
                                        <option :value="rIdx" x-text="'Baris ' + (rIdx + 1) + ': ' + ((r.cells && r.cells[0]) ? r.cells[0] : '-')"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div class="border-t border-slate-200 bg-slate-50 px-5 py-3 flex justify-end">
                            <button type="button" @click="showSummaryConfigModal = false" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 transition">
                                Selesai
                            </button>
                        </div>
                    </div>
                </div>

                    {{-- Bar Catatan Kaki Tabel (Terpisah di Bawah Grid, tidak mengganggu scroll) --}}
                    <div x-data="{ openNote: {{ !empty($note) ? 'true' : 'false' }} }" class="shrink-0 bg-amber-50 border-t border-amber-200 px-4 py-2 text-xs">
                        <div class="flex items-center justify-between">
                            <button type="button" @click="openNote = !openNote" class="inline-flex items-center gap-1.5 font-bold text-amber-900 hover:text-amber-700 transition">
                                <span class="text-sm">📝</span>
                                <span>Catatan Kaki Tabel LKPS (Opsional)</span>
                                <span class="text-[10px] text-amber-700 font-medium" x-text="openNote ? '(Sembunyikan)' : '(Buka untuk mengedit)'"></span>
                            </button>
                            <span class="text-[11px] text-amber-700 hidden sm:inline">Tercetak di bawah tabel saat diexport ke Excel</span>
                        </div>
                        <div x-show="openNote" class="mt-1.5">
                            <textarea rows="2" x-model="note" placeholder="Contoh: *) Data yang ditulis dalam tabel ini termasuk Unit Penjaminan Mutu..."
                                class="w-full rounded-lg border border-amber-200 bg-white text-xs py-1.5 px-3 text-slate-800 leading-relaxed focus:border-violet-500 focus:ring-1 focus:ring-violet-500 shadow-2xs"></textarea>
                        </div>
                    </div>

                {{-- Modal Asisten Tempel dari Excel (Paste Assistant Modal) --}}
                <div x-show="showPasteModal" x-cloak
                    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex min-h-screen items-center justify-center p-4">
                    <div class="w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl transition-all">
                        {{-- Header Modal --}}
                        <div class="border-b border-emerald-100 bg-emerald-50/80 p-4 sm:p-5 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold text-base shadow-xs">📋</span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Tempel Data Langsung dari Excel</h3>
                                    <p class="text-xs text-slate-500">Salin (Copy) tabel di berkas Excel Anda (<kbd class="px-1 py-0.5 rounded bg-slate-200 font-mono text-[10px]">Cmd+C</kbd> / <kbd class="px-1 py-0.5 rounded bg-slate-200 font-mono text-[10px]">Ctrl+C</kbd>), lalu tempel di sini.</p>
                                </div>
                            </div>
                            <button type="button" @click="closePasteModal()" class="text-slate-400 hover:text-slate-600 font-bold text-lg p-1">✕</button>
                        </div>

                        <div class="p-4 sm:p-6 space-y-4 text-xs">
                            {{-- Area Tempel / Textarea --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5 font-bold text-slate-700">
                                    <label for="excel-paste-input">1. Tempel (Paste) Teks Tabel dari Excel:</label>
                                    <span class="text-[11px] text-slate-400 font-normal">Tekan Cmd+V atau Ctrl+V pada kotak di bawah</span>
                                </div>
                                <textarea id="excel-paste-input"
                                    x-model="pasteRawText"
                                    @input="onPasteInputChange()"
                                    rows="6"
                                    placeholder="Klik di sini lalu tekan Cmd+V atau Ctrl+V..."
                                    class="w-full rounded-xl border border-slate-300 p-3 font-mono text-xs text-slate-800 placeholder-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 shadow-2xs"></textarea>
                            </div>

                            {{-- Pilihan Opsi Penerapan --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-slate-50 rounded-xl border border-slate-200">
                                <div>
                                    <span class="block font-bold text-slate-800 mb-1.5">2. Mode Penerapan Data:</span>
                                    <div class="space-y-1.5">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="radio" x-model="pasteMode" value="replace" class="text-emerald-600 focus:ring-emerald-500">
                                            <span><strong>Ganti seluruh isi tabel</strong> (Hapus data lama)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="radio" x-model="pasteMode" value="append" class="text-emerald-600 focus:ring-emerald-500">
                                            <span><strong>Tambahkan di bawah</strong> data yang sudah ada</span>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <span class="block font-bold text-slate-800 mb-1.5">3. Baris Judul (Header):</span>
                                    <label class="flex items-start gap-2 cursor-pointer mt-1">
                                        <input type="checkbox" x-model="pasteHasHeaders" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 mt-0.5">
                                        <span class="text-slate-600 leading-snug">Baris pertama berisi nama kolom / judul (jangan dimasukkan sebagai data baris).</span>
                                    </label>
                                </div>
                            </div>

                            {{-- Live Preview Parsed Grid --}}
                            <div x-show="pastePreviewRows.length > 0" class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                                    <span>Pratinjau Data Terdeteksi: <span class="text-emerald-700" x-text="(pasteHasHeaders ? pastePreviewRows.length - 1 : pastePreviewRows.length) + ' baris terdeteksi'"></span></span>
                                    <span class="text-slate-400 font-normal">Kolom tujuan: <span x-text="headers.length"></span> kolom</span>
                                </div>
                                <div class="max-h-48 overflow-auto rounded-xl border border-slate-200 bg-white shadow-2xs">
                                    <table class="w-full text-left text-[11px] divide-y divide-slate-200">
                                        <thead class="bg-slate-100 font-bold text-slate-600 sticky top-0">
                                            <tr>
                                                <th class="py-1.5 px-2 w-8 text-center bg-slate-200">#</th>
                                                <template x-for="(col, cIdx) in headers" :key="'preview-col-' + cIdx">
                                                    <th class="py-1.5 px-2 border-r border-slate-200 truncate max-w-[140px]" x-text="col"></th>
                                                </template>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-for="(pRow, rIdx) in (pasteHasHeaders ? pastePreviewRows.slice(1, 6) : pastePreviewRows.slice(0, 5))" :key="'preview-row-' + rIdx">
                                                <tr class="hover:bg-slate-50">
                                                    <td class="py-1 px-2 text-center text-slate-400 bg-slate-50 font-mono" x-text="rIdx + 1"></td>
                                                    <template x-for="(h, cIdx) in headers" :key="'pr-cell-' + cIdx">
                                                        <td class="py-1 px-2 border-r border-slate-100 text-slate-700 truncate max-w-[140px]" x-text="pRow[cIdx] || '-'"></td>
                                                    </template>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                                <p x-show="pastePreviewRows.length > 5" class="text-[11px] text-slate-400 italic text-right">Menampilkan 5 baris pertama dari total <span x-text="pastePreviewRows.length"></span> baris.</p>
                            </div>

                            {{-- Footer Aksi Modal --}}
                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="closePasteModal()" class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:bg-slate-100 transition">
                                    Batal
                                </button>
                                <button type="button" @click="applyPasteModal()" :disabled="pastePreviewRows.length === 0"
                                    class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2 font-bold text-white shadow-xs hover:from-emerald-700 hover:to-teal-700 transition disabled:opacity-50">
                                    ✓ Terapkan ke Tabel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Modal Gabungkan Kolom atau Baris (Colspan & Rowspan) --}}
                <div x-show="showMergeModal" x-cloak
                    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex min-h-screen items-center justify-center p-4">
                    <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl transition-all">
                        {{-- Modal Header & Tabs --}}
                        <div class="border-b border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                            <div class="flex items-center justify-between pb-3">
                                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 font-bold">🔲</span>
                                    <span>Fitur Gabungkan Kolom / Baris (Excel Style)</span>
                                </h3>
                                <button type="button" @click="closeMergeModal()" class="text-slate-400 hover:text-slate-600 font-bold text-base">✕</button>
                            </div>

                            {{-- Navigation Tabs --}}
                            <div class="flex items-center gap-1.5 pt-1">
                                <button type="button" @click="mergeTab = 'columns'"
                                    :class="mergeTab === 'columns' ? 'bg-white text-violet-700 shadow-xs border-violet-200' : 'bg-slate-100 text-slate-600 border-transparent hover:bg-slate-200/70'"
                                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-bold transition">
                                    <span>🔲 Gabung Kolom (Colspan)</span>
                                </button>
                                <button type="button" @click="mergeTab = 'rows'"
                                    :class="mergeTab === 'rows' ? 'bg-white text-violet-700 shadow-xs border-violet-200' : 'bg-slate-100 text-slate-600 border-transparent hover:bg-slate-200/70'"
                                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-bold transition">
                                    <span>🧱 Gabung Baris (Rowspan)</span>
                                </button>
                                <button type="button" @click="mergeTab = 'active'"
                                    :class="mergeTab === 'active' ? 'bg-white text-violet-700 shadow-xs border-violet-200' : 'bg-slate-100 text-slate-600 border-transparent hover:bg-slate-200/70'"
                                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-bold transition">
                                    <span>📋 Kelola Gabungan Aktif</span>
                                    <span x-show="headerStructure || (rowMerges && rowMerges.length > 0)"
                                        class="h-2 w-2 rounded-full bg-violet-600"></span>
                                </button>
                            </div>
                        </div>

                        {{-- TAB 1: GABUNG KOLOM (COLSPAN) --}}
                        <div x-show="mergeTab === 'columns'" class="p-4 sm:p-6 space-y-4 text-xs">
                            <div class="rounded-xl bg-violet-50/70 border border-violet-100 p-3 text-slate-700 leading-relaxed">
                                💡 <strong>Petunjuk:</strong> Centang kolom-kolom yang ingin digabungkan di bawah 1 judul grup bertingkat (<strong>bisa pilih lebih dari 2 kolom</strong>, misalnya 8 kolom S3 s/d SMA pada Tabel 1.A.5).
                            </div>

                            <div>
                                <div class="flex items-center justify-between pb-1.5">
                                    <span class="font-bold text-slate-800">1. Centang Kolom yang Ingin Digabungkan:</span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="selectAllColumnsToMerge()" class="text-violet-600 hover:underline font-bold">Pilih Semua</button>
                                        <span class="text-slate-300">|</span>
                                        <button type="button" @click="clearColumnsToMerge()" class="text-slate-500 hover:underline">Bersihkan</button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-52 overflow-y-auto p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                                    <template x-for="(colName, cIdx) in headers" :key="'col-select-' + cIdx">
                                        <label :class="selectedColumnsToMerge.includes(cIdx) ? 'border-violet-500 bg-violet-100/80 text-violet-900 ring-2 ring-violet-400 font-bold' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-medium'"
                                            class="flex items-center gap-2.5 p-2 rounded-xl border cursor-pointer transition select-none text-xs shadow-2xs">
                                            <input type="checkbox" :checked="selectedColumnsToMerge.includes(cIdx)" @change="toggleColumnToMerge(cIdx)"
                                                class="rounded border-slate-300 text-violet-600 focus:ring-violet-500 h-4 w-4 shrink-0">
                                            <span class="truncate" x-text="(cIdx + 1) + '. ' + colName"></span>
                                        </label>
                                    </template>
                                </div>

                                <div class="mt-2 flex items-center justify-between text-xs">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2.5 py-0.5 font-bold text-violet-800">
                                        <strong x-text="selectedColumnsToMerge.length"></strong> kolom dipilih (Bisa lebih dari 2)
                                    </span>
                                    <span class="text-[11px] text-slate-500" x-show="selectedColumnsToMerge.length >= 2">
                                        Rentang: Kolom <strong x-text="Math.min(...selectedColumnsToMerge) + 1"></strong> s/d <strong x-text="Math.max(...selectedColumnsToMerge) + 1"></strong>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">2. Judul Header Induk (Merged Header Title):</label>
                                <input type="text" x-model="mergeGroupTitle" placeholder="Contoh: Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir"
                                    class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 shadow-2xs">
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="closeMergeModal()" class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:bg-slate-100 transition">Batal</button>
                                <button type="button" @click="applyMultiColumnMerge()" class="rounded-xl bg-violet-600 px-5 py-2 font-bold text-white hover:bg-violet-700 transition shadow-xs">
                                    ✓ Terapkan Gabung Kolom
                                </button>
                            </div>
                        </div>

                        {{-- TAB 2: GABUNG BARIS (ROWSPAN) --}}
                        <div x-show="mergeTab === 'rows'" class="p-4 sm:p-6 space-y-4 text-xs">
                            <div class="rounded-xl bg-violet-50/70 border border-violet-100 p-3 text-slate-700 leading-relaxed">
                                💡 <strong>Petunjuk:</strong> Pilih kolom dan centang baris-baris yang ingin disatukan selnya secara vertikal (<strong>bisa pilih lebih dari 2 baris</strong>, misalnya Baris 1, 2, 3 untuk unit kerja atau kategori yang sama).
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">1. Pilih Kolom Target Penggabungan Baris:</label>
                                <select x-model.number="rowMergeColIdx" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 shadow-2xs">
                                    <template x-for="(h, idx) in headers" :key="'rmc-' + idx">
                                        <option :value="idx" x-text="'Kolom ' + (idx + 1) + ': ' + h"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <div class="flex items-center justify-between pb-1.5">
                                    <span class="font-bold text-slate-800">2. Centang Baris yang Ingin Digabungkan Vertikal:</span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="selectAllRowsToMerge()" class="text-violet-600 hover:underline font-bold">Pilih Semua</button>
                                        <span class="text-slate-300">|</span>
                                        <button type="button" @click="clearRowsToMerge()" class="text-slate-500 hover:underline">Bersihkan</button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-52 overflow-y-auto p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                                    <template x-for="(row, rIdx) in rows" :key="'row-select-' + rIdx">
                                        <label :class="selectedRowsToMerge.includes(rIdx) ? 'border-violet-500 bg-violet-100/80 text-violet-900 ring-2 ring-violet-400 font-bold' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-medium'"
                                            class="flex items-center gap-2.5 p-2 rounded-xl border cursor-pointer transition select-none text-xs shadow-2xs">
                                            <input type="checkbox" :checked="selectedRowsToMerge.includes(rIdx)" @change="toggleRowToMerge(rIdx)"
                                                class="rounded border-slate-300 text-violet-600 focus:ring-violet-500 h-4 w-4 shrink-0">
                                            <span class="truncate">
                                                Baris <strong x-text="rIdx + 1"></strong>:
                                                <span class="text-slate-500 font-normal" x-text="row.cells ? (row.cells[rowMergeColIdx] || '(kosong)') : ''"></span>
                                            </span>
                                        </label>
                                    </template>
                                </div>

                                <div class="mt-2 flex items-center justify-between text-xs">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2.5 py-0.5 font-bold text-violet-800">
                                        <strong x-text="selectedRowsToMerge.length"></strong> baris dipilih (Bisa lebih dari 2)
                                    </span>
                                    <span class="text-[11px] text-slate-500" x-show="selectedRowsToMerge.length >= 2">
                                        Rentang: Baris <strong x-text="Math.min(...selectedRowsToMerge) + 1"></strong> s/d <strong x-text="Math.max(...selectedRowsToMerge) + 1"></strong>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">3. Teks / Isi Sel Gabungan:</label>
                                <input type="text" x-model="rowMergeValue" placeholder="Teks yang akan ditampilkan pada sel vertikal gabungan..."
                                    class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 shadow-2xs">
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="closeMergeModal()" class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:bg-slate-100 transition">Batal</button>
                                <button type="button" @click="applyMultiRowMerge()" class="rounded-xl bg-violet-600 px-5 py-2 font-bold text-white hover:bg-violet-700 transition shadow-xs">
                                    ✓ Terapkan Gabung Baris
                                </button>
                            </div>
                        </div>

                        {{-- TAB 3: KELOLA GABUNGAN AKTIF --}}
                        <div x-show="mergeTab === 'active'" class="p-4 sm:p-6 space-y-5 text-xs">
                            {{-- Status Gabungan Kolom --}}
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-bold text-slate-800">Gabungan Kolom (Header Colspan)</h4>
                                    <button x-show="columnGroups && columnGroups.length > 0" type="button" @click="unmergeColumns()" class="text-rose-600 hover:underline font-bold text-[11px]">
                                        ↺ Pisahkan Semua Kolom
                                    </button>
                                </div>
                                <div x-show="columnGroups && columnGroups.length > 0" class="space-y-2 max-h-48 overflow-y-auto">
                                    <template x-for="(grp, gIdx) in columnGroups" :key="'grp-' + gIdx">
                                        <div class="flex items-center justify-between rounded-xl border border-violet-200 bg-violet-50/50 p-2.5 shadow-2xs">
                                            <div>
                                                <span class="font-bold text-violet-900" x-text="grp.title"></span>
                                                <p class="text-slate-500 text-[11px] mt-0.5">
                                                    Kolom <strong x-text="grp.startCol + 1"></strong> s/d <strong x-text="grp.endCol + 1"></strong>
                                                    (<span x-text="grp.endCol - grp.startCol + 1"></span> kolom digabung)
                                                </p>
                                            </div>
                                            <button type="button" @click="removeColumnGroup(gIdx)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition shadow-2xs">
                                                Pisahkan
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div x-show="!columnGroups || columnGroups.length === 0">
                                    <p class="text-slate-400 italic">Tidak ada gabungan kolom header yang aktif (tabel 1 tingkat standar).</p>
                                </div>
                            </div>

                            {{-- Status Gabungan Baris --}}
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-bold text-slate-800">Gabungan Baris Vertikal (Rowspan Sel)</h4>
                                    <button x-show="rowMerges && rowMerges.length > 0" type="button" @click="clearAllRowMerges()" class="text-rose-600 hover:underline font-bold text-[11px]">
                                        Hapus Semua Gabungan Baris
                                    </button>
                                </div>
                                <div x-show="rowMerges && rowMerges.length > 0" class="space-y-2 max-h-48 overflow-y-auto">
                                    <template x-for="(rm, rmIdx) in rowMerges" :key="'active-rm-' + rmIdx">
                                        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 p-2.5 shadow-2xs">
                                            <div>
                                                <span class="font-bold text-slate-800" x-text="rm.colName"></span>:
                                                <span class="text-slate-600">Baris <strong x-text="rm.startRow + 1"></strong> s/d <strong x-text="rm.endRow + 1"></strong></span>
                                                <span class="ml-1 text-[11px] text-violet-700 font-semibold" x-text="'(Isi: ' + (rm.value || '-') + ')'"></span>
                                            </div>
                                            <button type="button" @click="removeRowMerge(rmIdx)" class="rounded-lg border border-slate-200 bg-white px-2 py-1 font-semibold text-rose-600 hover:bg-rose-50 transition shadow-2xs">
                                                Hapus
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div x-show="!rowMerges || rowMerges.length === 0">
                                    <p class="text-slate-400 italic">Belum ada baris yang digabungkan secara vertikal.</p>
                                </div>
                            </div>

                            <div class="flex items-center justify-end pt-2 border-t border-slate-100">
                                <button type="button" @click="closeMergeModal()" class="rounded-xl bg-slate-800 px-5 py-2 font-bold text-white hover:bg-slate-900 transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Context Menu Klik Kanan Ala Excel --}}
                <div x-show="contextMenu.show" x-cloak @click.stop>
                    <div :style="'left: ' + contextMenu.x + 'px; top: ' + contextMenu.y + 'px; z-index: 80; width: 215px;'"
                         class="fixed overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-2xl ring-1 ring-slate-900/5 text-xs select-none">
                    <button type="button" @click="pushHistoryNow(); insertRow(contextMenu.r, 'above'); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-emerald-50 hover:text-emerald-900 transition">
                        <span class="font-bold text-emerald-600">+</span>
                        <span>Sisipkan Baris di Atas</span>
                    </button>
                    <button type="button" @click="pushHistoryNow(); insertRow(contextMenu.r, 'below'); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-emerald-50 hover:text-emerald-900 transition">
                        <span class="font-bold text-emerald-600">+</span>
                        <span>Sisipkan Baris di Bawah</span>
                    </button>
                    <button type="button" @click="duplicateRow(contextMenu.r); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-slate-50 transition">
                        <span>⎘</span>
                        <span>Duplikat Baris Ini</span>
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <button type="button" @click="copySelection(false); contextMenu.show = false"
                        class="flex w-full items-center justify-between px-3.5 py-2 text-left text-slate-700 hover:bg-slate-50 transition">
                        <span>Salin Sel Terpilih</span>
                        <span class="text-[10px] font-mono text-slate-400">Ctrl+C</span>
                    </button>
                    <button x-show="canMergeSelectedCells()" type="button" @click="mergeSelectedCells(); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-blue-700 hover:bg-blue-50 transition font-bold">
                        <span>🔲</span>
                        <span>Gabung Sel Terpilih (Merge)</span>
                    </button>
                    <button x-show="selectionHasMerge()" type="button" @click="unmergeSelectedCells(); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-rose-700 hover:bg-rose-50 transition font-semibold">
                        <span>↺</span>
                        <span>Pisahkan Sel Gabungan</span>
                    </button>
                    <button type="button" @click="openMergeModal('rows'); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-indigo-700 hover:bg-indigo-50 transition font-semibold">
                        <span>Pengaturan Gabung Lainnya...</span>
                    </button>
                    <button type="button" @click="clearSelectedCells(); contextMenu.show = false"
                        class="flex w-full items-center justify-between px-3.5 py-2 text-left text-slate-700 hover:bg-slate-50 transition">
                        <span>Kosongkan Sel</span>
                        <span class="text-[10px] font-mono text-slate-400">Del</span>
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <button type="button" @click="pushHistoryNow(); removeRow(contextMenu.r); contextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-rose-600 hover:bg-rose-50 transition font-semibold">
                        <span>🗑</span>
                        <span>Hapus Baris Ini</span>
                    </button>
                    </div>
                </div>

                {{-- Context Menu Klik Kanan Header Kolom Ala Excel --}}
                <div x-show="colContextMenu.show" x-cloak @click.stop>
                    <div :style="'left: ' + colContextMenu.x + 'px; top: ' + colContextMenu.y + 'px; z-index: 80; width: 230px;'"
                         class="fixed overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-2xl ring-1 ring-slate-900/5 text-xs select-none">
                    <button type="button" @click="selectColumn(colContextMenu.cIdx); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-blue-50 hover:text-blue-900 transition">
                        <span>▦</span>
                        <span>Pilih Semua Sel Kolom Ini</span>
                    </button>
                    <button type="button" @click="insertColumnAt(colContextMenu.cIdx, 'left'); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-blue-50 hover:text-blue-900 transition">
                        <span class="font-bold text-blue-600">+</span>
                        <span>Sisipkan Kolom di Kiri</span>
                    </button>
                    <button type="button" @click="insertColumnAt(colContextMenu.cIdx, 'right'); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-blue-50 hover:text-blue-900 transition">
                        <span class="font-bold text-blue-600">+</span>
                        <span>Sisipkan Kolom di Kanan</span>
                    </button>
                    <button type="button" @click="startEditingHeaderCol(colContextMenu.cIdx); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-slate-700 hover:bg-slate-50 transition">
                        <span>✎</span>
                        <span>Ubah Nama Judul Kolom</span>
                    </button>
                    <button x-show="headerStructure && headerStructure.length >= 2" type="button" @click="clearSubHeaderTitle(colContextMenu.cIdx); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-amber-700 hover:bg-amber-50 transition">
                        <span>✕</span>
                        <span>Kosongkan Judul Sub-Kolom</span>
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <button x-show="canQuickMergeSelectedHeaders()" type="button" @click="openQuickMergeModal(); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-blue-700 hover:bg-blue-50 transition font-bold">
                        <span>🔲</span>
                        <span x-text="'Gabungkan ' + selectedHeaderCols.length + ' Kolom Terpilih...'"></span>
                    </button>
                    <button x-show="getColumnGroupAt(colContextMenu.cIdx) > -1" type="button"
                        @click="pushHistoryNow(); const gIdx = getColumnGroupAt(colContextMenu.cIdx); if (gIdx > -1) removeColumnGroup(gIdx); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-amber-700 hover:bg-amber-50 transition font-semibold">
                        <span>↺</span>
                        <span>Pisahkan Gabungan Kolom</span>
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <button type="button" @click="pushHistoryNow(); removeColumn(colContextMenu.cIdx); colContextMenu.show = false"
                        class="flex w-full items-center gap-2 px-3.5 py-2 text-left text-rose-600 hover:bg-rose-50 transition font-semibold">
                        <span>🗑</span>
                        <span>Hapus Kolom Ini</span>
                    </button>
                    </div>
                </div>

                {{-- Modal Cepat Gabungkan Judul Kolom Terpilih --}}
                <div x-show="showQuickMergeModal" x-cloak
                    style="z-index: 85; background-color: rgba(15, 23, 42, 0.6);"
                    class="fixed inset-0 overflow-y-auto backdrop-blur-xs flex min-h-screen items-center justify-center p-4"
                    @click.self="showQuickMergeModal = false">
                    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                        <div style="background-color: #eff6ff; border-bottom: 1px solid #bfdbfe;" class="p-4 flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <span style="background-color: #2563eb; color: #ffffff;" class="flex h-8 w-8 items-center justify-center rounded-xl text-sm font-bold">🔲</span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Gabungkan <span x-text="selectedColumnsToMerge.length"></span> Kolom Terpilih</h3>
                                    <p class="text-[11px] text-slate-600">
                                        Kolom ke-<span x-text="selectedColumnsToMerge.length ? (Math.min(...selectedColumnsToMerge) + 1) : 1"></span>
                                        s/d ke-<span x-text="selectedColumnsToMerge.length ? (Math.max(...selectedColumnsToMerge) + 1) : 1"></span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="showQuickMergeModal = false" class="text-slate-400 hover:text-slate-700 font-bold p-1">✕</button>
                        </div>

                        <div class="p-5 space-y-4 text-xs">
                            <div>
                                <label for="quick-merge-title-input" class="block font-bold text-slate-800 mb-1.5">
                                    Nama Judul Induk (Header Gabungan):
                                </label>
                                <input id="quick-merge-title-input" type="text" x-model="quickMergeTitle"
                                    @keydown.enter.prevent="confirmQuickMergeColumns()"
                                    placeholder="Contoh: Jumlah Pendanaan (Rp Juta)"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20">
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button type="button" @click="showQuickMergeModal = false"
                                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50 transition">
                                    Batal
                                </button>
                                <button type="button" @click="confirmQuickMergeColumns()"
                                    style="background-color: #2563eb; color: #ffffff;"
                                    class="rounded-xl px-4 py-2 font-bold shadow-xs hover:opacity-95 transition">
                                    ✓ Gabungkan Sekarang
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Excel Status Bar & Aksi Simpan Bawah Sticky --}}
                <div class="shrink-0 bg-slate-50 border-t border-slate-200 px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-3 text-xs select-none">
                    <div class="flex flex-wrap items-center gap-3 text-slate-500">
                        <template x-if="isMultiCellSelected()">
                            <div class="flex flex-wrap items-center gap-2.5 text-[11px] font-semibold text-slate-700">
                                <span class="rounded-md bg-emerald-100/80 px-2 py-0.5 text-emerald-900">
                                    Terpilih: <strong x-text="getSelectionStats().totalCells"></strong> sel
                                    (<span x-text="getSelectionStats().filledCount"></span> terisi)
                                </span>
                                <template x-if="getSelectionStats().numericCount > 0">
                                    <span class="rounded-md bg-white border border-slate-200 px-2 py-0.5 font-mono">
                                        Sum: <strong class="text-emerald-700" x-text="getSelectionStats().sum"></strong>
                                        · Rata-rata: <strong class="text-violet-700" x-text="getSelectionStats().avg"></strong>
                                    </span>
                                </template>
                            </div>
                        </template>
                        <template x-if="!isMultiCellSelected()">
                            <span class="text-[11px] text-slate-500">
                                Tips: <kbd class="px-1 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Seret</kbd> / <kbd class="px-1 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Shift+Klik</kbd> judul kolom untuk tandai &amp; gabung · <kbd class="px-1 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Double-Klik</kbd> judul untuk ubah nama · <kbd class="px-1 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Klik Kanan</kbd> menu cepat
                            </span>
                        </template>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="saveTableData()" :disabled="saving"
                            style="background-color: #059669; color: #ffffff;"
                            class="inline-flex items-center gap-1.5 rounded-xl px-5 py-2 text-xs font-bold shadow-md hover:opacity-95 transition disabled:opacity-50"
                            title="Simpan ke server (Ctrl+S / Cmd+S)">
                            <svg x-show="!saving" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <svg x-show="saving" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span x-text="saving ? 'Menyimpan...' : 'Simpan Data'">Simpan Data</span>
                            <kbd style="background-color: rgba(255,255,255,0.2);" class="hidden md:inline-block rounded px-1.5 py-0.5 text-[10px] font-mono">Ctrl+S</kbd>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Perlu Revisi untuk LKPS Viewer (Role Perti) --}}
    @if ($routePrefix === 'perti' && $submission)
        {{-- Modal Validasi Data Tabel LKPS (Disesuaikan persis tampilan Dokumen LED PPEPP) --}}
        <div id="lkpsViewerValidateModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="lkpsValTitle">
            <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity" onclick="closeLkpsViewerValidateModal()"></div>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-950/10">
                    <div class="border-b border-slate-100 bg-gradient-to-r from-violet-50/80 to-white px-6 py-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-violet-700">VALIDASI DOKUMEN</p>
                        <h3 class="mt-1 text-base font-bold text-slate-900" id="lkpsValTitle">Tabel {{ $tableCode }}</h3>
                    </div>

                    <form method="POST" action="{{ route('perti.prodis.lkps.validate', [$prodi->id, $tableCode]) }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">STATUS VALIDASI</label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="status" value="approved" id="lkps_status_approved" class="text-emerald-600 focus:ring-emerald-500">
                                    <div>
                                        <span class="block text-xs font-bold text-emerald-800">Sesuai</span>
                                        <span class="block text-[11px] text-slate-500">Dokumen sah &amp; sesuai</span>
                                    </div>
                                </label>
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="status" value="revision" id="lkps_status_revision" class="text-rose-600 focus:ring-rose-500">
                                    <div>
                                        <span class="block text-xs font-bold text-rose-800">Perlu Revisi</span>
                                        <span class="block text-[11px] text-slate-500">Ada berkas keliru</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="viewer_validation_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">CATATAN VALIDASI (WAJIB JIKA REVISI)</label>
                            <textarea id="viewer_validation_notes" name="validation_notes" rows="3"
                                placeholder="Tulis catatan atau instruksi perbaikan untuk prodi..."
                                class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 focus:border-violet-500 focus:ring-1 focus:ring-violet-500">{{ $submission->validation_notes }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" onclick="closeLkpsViewerValidateModal()"
                                class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="rounded-xl bg-violet-600 px-5 py-2 text-xs font-bold text-white hover:bg-violet-700 transition shadow-sm">
                                Simpan Validasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Script Modal Validasi LKPS (Perti) --}}
        <script>
            function openLkpsViewerValidateModal(status = 'approved') {
                if (status === 'approved') {
                    document.getElementById('lkps_status_approved').checked = true;
                } else {
                    document.getElementById('lkps_status_revision').checked = true;
                }
                document.getElementById('lkpsViewerValidateModal')?.classList.remove('hidden');
            }
            function closeLkpsViewerValidateModal() {
                document.getElementById('lkpsViewerValidateModal')?.classList.add('hidden');
            }
        </script>
    @endif
    @include('partials.related-archives-modal')
</x-viewer-layout>
