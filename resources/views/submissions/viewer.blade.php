<x-viewer-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-violet-600">Pratinjau dokumen</p>
            <h1 class="mt-0.5 truncate text-base font-bold text-slate-900 sm:text-lg">{{ $title }}</h1>
            <p class="mt-0.5 truncate text-xs text-slate-500" id="header-filename">{{ $filename }}</p>
        </div>
    </x-slot>

    @php
        $googleDriveLinks = $submission->google_drive_links ?? [];
        $files = $submission->files ?? [];
        $hasMultiple = !empty($googleDriveLinks) || count($files) > 1;
        
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $isPdf = $ext === 'pdf';
        $isExcel = in_array($ext, ['xlsx', 'xls', 'csv']);
    @endphp

    @if (session('status'))
        <div class="border-b border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-900 flex items-center gap-2">
            <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <div class="flex shrink-0 flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-2.5 select-none">
        <div class="flex items-center gap-3">
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-violet-600 hover:text-violet-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali
            </a>
            <span class="text-slate-300">|</span>
            <span class="ui-badge {{ $submission->status->badgeClass() }}">{{ $submission->status->label() }}</span>
        </div>

        <div class="flex items-center gap-2">
            @php
                $relatedDocArchives = $relatedArchives ?? [];
            @endphp
            @if (!empty($relatedDocArchives))
                <button type="button"
                    onclick='openRelatedArchivesModal(@json($title), @json($relatedDocArchives))'
                    class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 shadow-xs hover:bg-amber-100 hover:border-amber-400 transition"
                    title="Lihat arsip dan berkas pendukung yang dikaitkan ke butir ini">
                    <svg class="h-3.5 w-3.5 text-amber-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                    </svg>
                    <span>Arsip Terkait ({{ count($relatedDocArchives) }})</span>
                </button>
            @endif

            @if ($routePrefix === 'perti')
                <button type="button"
                    id="btnViewerValidate"
                    onclick="openViewerValidationModal('{{ $submission->status === \App\Enums\SubmissionStatus::Approved ? 'approved' : ($submission->status === \App\Enums\SubmissionStatus::Revision ? 'revision' : 'approved') }}')"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-violet-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-violet-700 transition">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    <span>Validasi Dokumen</span>
                </button>
            @endif

            @if ($submission->file_path || (!empty($submission->files)))
                <a href="{{ $inlineUrl }}" id="btn-tab-baru" target="_blank" rel="noopener" class="ui-btn-secondary py-1.5 px-3.5 text-xs">Tab baru</a>
                <a href="{{ $downloadUrl }}" id="btn-download" class="ui-btn-secondary py-1.5 px-3.5 text-xs">Unduh</a>
            @endif
        </div>
    </div>

    @if ($hasMultiple)
        <div class="flex flex-1 overflow-hidden min-h-0">
            <!-- Left panel: Sidebar listing files and links -->
            <div class="w-80 shrink-0 border-r border-slate-200 bg-slate-50 flex flex-col overflow-y-auto p-4 select-none">
                <!-- Google Drive Links Section -->
                @if (!empty($googleDriveLinks))
                    <div class="mb-6">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Link Google Drive</h3>
                        <div class="space-y-2">
                            @foreach ($googleDriveLinks as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" class="flex items-start gap-2.5 rounded-xl border border-slate-200/60 bg-white p-3 hover:border-violet-300 hover:shadow-sm transition">
                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-800 break-words">{{ $link['name'] }}</p>
                                        <span class="mt-0.5 inline-flex items-center gap-0.5 text-[10px] font-medium text-violet-600">
                                            Buka Link
                                            <svg style="width:10px;height:10px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Files Section -->
                @if (!empty($files))
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Berkas Dokumen</h3>
                        <div class="space-y-2" id="file-list">
                            @foreach ($files as $index => $file)
                                @php
                                    $fileInlineUrl = route($routePrefix . '.submissions.inline', [$submission, 'file' => $index]);
                                    $fileDownloadUrl = route($routePrefix . '.submissions.download', [$submission, 'file' => $index]);
                                    $isActive = (int)$activeFileIndex === $index;
                                @endphp
                                <button
                                    type="button"
                                    data-file-index="{{ $index }}"
                                    data-inline-url="{{ $fileInlineUrl }}"
                                    data-download-url="{{ $fileDownloadUrl }}"
                                    data-filename="{{ $file['original_filename'] }}"
                                    onclick='selectFile({{ $index }}, {{ json_encode($fileInlineUrl) }}, {{ json_encode($fileDownloadUrl) }}, {{ json_encode($file["original_filename"]) }})'
                                    class="w-full text-left flex items-start gap-2.5 rounded-xl border p-3 transition file-item-btn
                                        {{ $isActive 
                                            ? 'border-violet-500 bg-violet-50/50 text-violet-900 font-medium' 
                                            : 'border-slate-200/60 bg-white hover:border-slate-300' }}"
                                >
                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-800 truncate" title="{{ $file['original_filename'] }}">{{ $file['original_filename'] }}</p>
                                        <p class="mt-0.5 text-[10px] text-slate-500">{{ number_format($file['file_size'] / 1024, 1) }} KB</p>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right panel: iframe, excel viewer, or empty state -->
            <div class="flex-1 flex flex-col min-h-0 bg-slate-100 relative">
                @if (!empty($files))
                    {{-- Excel In-App Spreadsheet Viewer --}}
                    <div id="excel-preview-container" class="flex-1 flex flex-col min-h-0 bg-white overflow-hidden" style="display: none;">
                        <div class="shrink-0 bg-slate-50 border-b border-slate-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 select-none">
                            <div class="flex items-center gap-1.5 overflow-x-auto" id="excel-sheet-tabs">
                                <!-- Dynamic Sheet Tabs -->
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-slate-500 font-semibold" id="excel-row-count"></span>
                            </div>
                        </div>
                        <div class="flex-1 overflow-auto p-4 sm:p-6" id="excel-table-canvas">
                            <div id="excel-loading" class="flex flex-col items-center justify-center py-16 text-slate-400">
                                <svg class="h-8 w-8 animate-spin text-violet-600 mb-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span class="text-xs font-semibold">Memuat lembar kerja Excel...</span>
                            </div>
                            <div id="excel-table-wrapper" class="rounded-xl border border-slate-200 overflow-hidden shadow-xs"></div>
                        </div>
                    </div>

                    {{-- PDF / Generic Iframe Viewer --}}
                    <iframe
                        id="viewer-iframe"
                        src="{{ route($routePrefix . '.submissions.inline', [$submission, 'file' => $activeFileIndex]) }}"
                        title="Pratinjau Dokumen"
                        class="min-h-0 w-full flex-1 border-0 bg-white"
                    ></iframe>
                @else
                    <!-- No files, links only dashboard -->
                    <div class="flex-1 flex flex-col items-center justify-center p-8 text-center" style="background: linear-gradient(145deg, #f8f7ff 0%, #ffffff 60%, #f0f4ff 100%);">
                        <div style="max-width: 360px; width: 100%;">
                            <!-- Icon container - strictly sized with inline style -->
                            <div style="width: 72px; height: 72px; border-radius: 20px; background: linear-gradient(135deg, #ede9fe 0%, #ddd6fe 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; box-shadow: 0 4px 16px rgba(139,92,246,0.18);">
                                <svg style="width: 32px; height: 32px; flex-shrink: 0;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#7c3aed">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/>
                                </svg>
                            </div>

                            <!-- Decorative badge -->
                            <div style="display: inline-flex; align-items: center; gap: 6px; background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 99px; padding: 4px 12px; margin-bottom: 16px;">
                                <svg style="width: 10px; height: 10px; flex-shrink: 0;" fill="#8b5cf6" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #7c3aed;">Google Drive</span>
                            </div>

                            <h2 style="font-size: 18px; font-weight: 800; color: #1e293b; margin: 0 0 10px; line-height: 1.3;">Dokumen Berupa Link</h2>
                            <p style="font-size: 13px; color: #64748b; line-height: 1.65; margin: 0 0 24px;">
                                Berkas fisik tidak diunggah untuk persyaratan ini.<br>
                                Gunakan tautan di panel sebelah kiri untuk mengakses dokumen.
                            </p>

                            <!-- Arrow hint -->
                            <div style="display: inline-flex; align-items: center; gap: 8px; color: #a78bfa; font-size: 12px; font-weight: 600;">
                                <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                                </svg>
                                Pilih link di panel kiri
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
        <script>
            let currentWorkbook = null;

            function selectFile(index, inlineUrl, downloadUrl, filename) {
                const ext = filename.split('.').pop().toLowerCase();
                const isExcel = ['xlsx', 'xls', 'csv'].includes(ext);

                // Update headers & links
                document.getElementById('header-filename').textContent = filename;
                document.getElementById('btn-tab-baru').href = inlineUrl;
                document.getElementById('btn-download').href = downloadUrl;

                const iframe = document.getElementById('viewer-iframe');
                const excelContainer = document.getElementById('excel-preview-container');

                if (isExcel) {
                    if (iframe) iframe.style.display = 'none';
                    if (excelContainer) {
                        excelContainer.style.display = 'flex';
                        loadExcelPreview(inlineUrl);
                    }
                } else {
                    if (excelContainer) excelContainer.style.display = 'none';
                    if (iframe) {
                        iframe.style.display = 'block';
                        iframe.src = inlineUrl;
                    }
                }

                // Update active state in sidebar
                document.querySelectorAll('.file-item-btn').forEach(btn => {
                    const btnIdx = parseInt(btn.dataset.fileIndex);
                    if (btnIdx === index) {
                        btn.className = "w-full text-left flex items-start gap-2.5 rounded-xl border p-3 transition file-item-btn border-violet-500 bg-violet-50/50 text-violet-900 font-medium";
                    } else {
                        btn.className = "w-full text-left flex items-start gap-2.5 rounded-xl border p-3 transition file-item-btn border-slate-200/60 bg-white hover:border-slate-300";
                    }
                });
            }

            async function loadExcelPreview(url) {
                const loading = document.getElementById('excel-loading');
                const wrapper = document.getElementById('excel-table-wrapper');
                const tabs = document.getElementById('excel-sheet-tabs');
                const rowCount = document.getElementById('excel-row-count');

                if (loading) loading.style.display = 'flex';
                if (wrapper) wrapper.innerHTML = '';
                if (tabs) tabs.innerHTML = '';
                if (rowCount) rowCount.textContent = '';

                try {
                    const response = await fetch(url);
                    if (!response.ok) throw new Error('Gagal mengunduh berkas');
                    const arrayBuffer = await response.arrayBuffer();
                    currentWorkbook = XLSX.read(arrayBuffer, { type: 'array' });

                    if (loading) loading.style.display = 'none';

                    if (!currentWorkbook.SheetNames || currentWorkbook.SheetNames.length === 0) {
                        wrapper.innerHTML = '<p class="p-8 text-center text-xs text-slate-400">Berkas Excel tidak memiliki sheet yang dapat dibaca.</p>';
                        return;
                    }

                    // Render sheet tabs
                    currentWorkbook.SheetNames.forEach((name, idx) => {
                        const tabBtn = document.createElement('button');
                        tabBtn.type = 'button';
                        tabBtn.className = idx === 0
                            ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-violet-600 text-white shadow-xs'
                            : 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition';
                        tabBtn.textContent = name;
                        tabBtn.onclick = () => renderSheet(name, tabBtn);
                        tabs.appendChild(tabBtn);
                    });

                    // Render first sheet
                    renderSheet(currentWorkbook.SheetNames[0], tabs.firstChild);
                } catch (err) {
                    if (loading) loading.style.display = 'none';
                    if (wrapper) {
                        wrapper.innerHTML = `<div class="p-8 text-center text-xs text-rose-600 font-semibold">Gagal memuat pratinjau Excel secara langsung (${err.message}). Silakan klik tombol "Unduh" di atas untuk membuka di Microsoft Excel.</div>`;
                    }
                }
            }

            function renderSheet(sheetName, activeBtn) {
                if (!currentWorkbook) return;
                const wrapper = document.getElementById('excel-table-wrapper');
                const tabs = document.getElementById('excel-sheet-tabs');
                const rowCount = document.getElementById('excel-row-count');

                if (tabs) {
                    Array.from(tabs.children).forEach(b => {
                        b.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition';
                    });
                }
                if (activeBtn) {
                    activeBtn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-violet-600 text-white shadow-xs';
                }

                const worksheet = currentWorkbook.Sheets[sheetName];
                const rawHtml = XLSX.utils.sheet_to_html(worksheet, {
                    id: 'excel-rendered-table',
                    editable: false
                });

                wrapper.innerHTML = rawHtml;

                const table = wrapper.querySelector('table');
                if (table) {
                    table.className = 'w-full text-left text-xs divide-y divide-slate-200 border-collapse';
                    table.querySelectorAll('tr').forEach((tr, rIdx) => {
                        if (rIdx === 0) {
                            tr.className = 'bg-slate-100 font-bold text-slate-700 sticky top-0 border-b border-slate-200';
                        } else {
                            tr.className = 'hover:bg-violet-50/30 transition';
                        }
                        tr.querySelectorAll('td, th').forEach(cell => {
                            cell.className = 'py-2 px-3 border border-slate-200 text-slate-800 whitespace-nowrap';
                        });
                    });
                    const rowsCount = table.querySelectorAll('tr').length;
                    if (rowCount) rowCount.textContent = `${rowsCount} baris · Sheet "${sheetName}"`;
                }
            }

            // Auto-detect Excel on initial load
            document.addEventListener('DOMContentLoaded', () => {
                const initialExt = @json($ext);
                if (['xlsx', 'xls', 'csv'].includes(initialExt)) {
                    const iframe = document.getElementById('viewer-iframe');
                    const excelContainer = document.getElementById('excel-preview-container');
                    if (iframe) iframe.style.display = 'none';
                    if (excelContainer) {
                        excelContainer.style.display = 'flex';
                        loadExcelPreview(@json($inlineUrl));
                    }
                }
            });
        </script>
    @else
        <!-- Single file layout with Excel + PDF support -->
        <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
        <div class="flex min-h-0 flex-1 flex-col bg-slate-100">
            @if ($isExcel)
                <div id="excel-preview-container" class="flex-1 flex flex-col min-h-0 bg-white overflow-hidden">
                    <div class="shrink-0 bg-slate-50 border-b border-slate-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 select-none">
                        <div class="flex items-center gap-1.5 overflow-x-auto" id="excel-sheet-tabs"></div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500 font-semibold" id="excel-row-count"></span>
                        </div>
                    </div>
                    <div class="flex-1 overflow-auto p-4 sm:p-6" id="excel-table-canvas">
                        <div id="excel-loading" class="flex flex-col items-center justify-center py-16 text-slate-400">
                            <svg class="h-8 w-8 animate-spin text-violet-600 mb-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span class="text-xs font-semibold">Memuat lembar kerja Excel...</span>
                        </div>
                        <div id="excel-table-wrapper" class="rounded-xl border border-slate-200 overflow-hidden shadow-xs"></div>
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        let currentWorkbook = null;
                        async function loadSingleExcel() {
                            const loading = document.getElementById('excel-loading');
                            const wrapper = document.getElementById('excel-table-wrapper');
                            const tabs = document.getElementById('excel-sheet-tabs');
                            const rowCount = document.getElementById('excel-row-count');

                            try {
                                const response = await fetch(@json($inlineUrl));
                                const arrayBuffer = await response.arrayBuffer();
                                currentWorkbook = XLSX.read(arrayBuffer, { type: 'array' });
                                if (loading) loading.style.display = 'none';

                                currentWorkbook.SheetNames.forEach((name, idx) => {
                                    const tabBtn = document.createElement('button');
                                    tabBtn.type = 'button';
                                    tabBtn.className = idx === 0
                                        ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-violet-600 text-white shadow-xs'
                                        : 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition';
                                    tabBtn.textContent = name;
                                    tabBtn.onclick = () => renderSingleSheet(name, tabBtn);
                                    tabs.appendChild(tabBtn);
                                });

                                if (currentWorkbook.SheetNames.length > 0) {
                                    renderSingleSheet(currentWorkbook.SheetNames[0], tabs.firstChild);
                                }
                            } catch (err) {
                                if (loading) loading.style.display = 'none';
                                if (wrapper) wrapper.innerHTML = `<div class="p-8 text-center text-xs text-rose-600 font-semibold">Gagal memuat berkas Excel: ${err.message}. Silakan unduh untuk melihat di Microsoft Excel.</div>`;
                            }
                        }

                        function renderSingleSheet(sheetName, activeBtn) {
                            if (!currentWorkbook) return;
                            const wrapper = document.getElementById('excel-table-wrapper');
                            const tabs = document.getElementById('excel-sheet-tabs');
                            const rowCount = document.getElementById('excel-row-count');

                            if (tabs) {
                                Array.from(tabs.children).forEach(b => {
                                    b.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition';
                                });
                            }
                            if (activeBtn) {
                                activeBtn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-violet-600 text-white shadow-xs';
                            }

                            const ws = currentWorkbook.Sheets[sheetName];
                            wrapper.innerHTML = XLSX.utils.sheet_to_html(ws, { editable: false });
                            const table = wrapper.querySelector('table');
                            if (table) {
                                table.className = 'w-full text-left text-xs divide-y divide-slate-200 border-collapse';
                                table.querySelectorAll('tr').forEach((tr, rIdx) => {
                                    if (rIdx === 0) tr.className = 'bg-slate-100 font-bold text-slate-700 sticky top-0';
                                    else tr.className = 'hover:bg-violet-50/30 transition';
                                    tr.querySelectorAll('td, th').forEach(c => c.className = 'py-2 px-3 border border-slate-200 text-slate-800 whitespace-nowrap');
                                });
                                const rc = table.querySelectorAll('tr').length;
                                if (rowCount) rowCount.textContent = `${rc} baris · Sheet "${sheetName}"`;
                            }
                        }

                        loadSingleExcel();
                    });
                </script>
            @else
                <iframe
                    src="{{ $inlineUrl }}"
                    title="Pratinjau {{ $filename }}"
                    class="min-h-0 w-full flex-1 border-0 bg-white"
                ></iframe>
            @endif
        </div>
    @endif

    @if ($routePrefix === 'perti')
        {{-- Modal Validasi Dokumen (Disesuaikan persis tampilan Dokumen LED PPEPP) --}}
        <div id="viewerRevisionModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="viewerModalReqTitle">
            <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity" onclick="closeViewerRevisionModal()"></div>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-950/10">
                    <div class="border-b border-slate-100 bg-gradient-to-r from-violet-50/80 to-white px-6 py-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-violet-700">VALIDASI DOKUMEN</p>
                        <h3 class="mt-1 text-base font-bold text-slate-900" id="viewerModalReqTitle">{{ $submission->requirement->title }}</h3>
                    </div>

                    <form id="viewerRevisionForm" method="POST" action="{{ route('perti.submissions.validate', $submission) }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">STATUS VALIDASI</label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="status" value="approved" id="viewer_status_approved" class="text-emerald-600 focus:ring-emerald-500" onchange="toggleViewerTargetSection()">
                                    <div>
                                        <span class="block text-xs font-bold text-emerald-800">Sesuai</span>
                                        <span class="block text-[11px] text-slate-500">Dokumen sah & sesuai</span>
                                    </div>
                                </label>
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50 transition">
                                    <input type="radio" name="status" value="revision" id="viewer_status_revision" class="text-rose-600 focus:ring-rose-500" onchange="toggleViewerTargetSection()">
                                    <div>
                                        <span class="block text-xs font-bold text-rose-800">Perlu Revisi</span>
                                        <span class="block text-[11px] text-slate-500">Ada berkas keliru</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Selection for Files & Links to Revise -->
                        @php
                            $modalFiles = $submission->files ?? [];
                            $modalDriveLinks = $submission->google_drive_links ?? [];
                            $hasFilesOrLinks = !empty($modalFiles) || !empty($modalDriveLinks);
                        @endphp

                        @if ($hasFilesOrLinks)
                            <div id="viewerTargetSection" class="rounded-xl border border-rose-200/60 bg-rose-50/40 p-3.5 space-y-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-rose-900">Pilih Berkas / Link yang Perlu Direvisi:</label>
                                
                                @if (!empty($modalDriveLinks))
                                    <div>
                                        <p class="text-[11px] font-bold text-violet-700 uppercase tracking-wider mb-1 flex items-center gap-1">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                                            Link Google Drive:
                                        </p>
                                        <div class="space-y-1">
                                            @foreach ($modalDriveLinks as $idx => $link)
                                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-2 text-xs text-slate-800 cursor-pointer hover:border-rose-400 transition select-none">
                                                    <input type="checkbox" name="target_links[]" value="{{ $link['name'] }}" class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                    <span class="font-semibold text-violet-700">🔗 {{ $link['name'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($modalFiles))
                                    <div>
                                        <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1 flex items-center gap-1">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                            Berkas Dokumen:
                                        </p>
                                        <div class="space-y-1">
                                            @foreach ($modalFiles as $idx => $file)
                                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-2 text-xs text-slate-800 cursor-pointer hover:border-rose-400 transition select-none">
                                                    <input type="checkbox" name="target_files[]" value="{{ $file['original_filename'] }}" class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                    <span class="font-semibold text-slate-800 truncate">📄 {{ $file['original_filename'] }}</span>
                                                    <span class="text-[10px] text-slate-400">({{ number_format($file['file_size'] / 1024, 1) }} KB)</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div>
                            <label for="viewer_validation_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">CATATAN VALIDASI (WAJIB JIKA REVISI)</label>
                            <textarea id="viewer_validation_notes" name="validation_notes" rows="3"
                                placeholder="Tulis catatan atau instruksi perbaikan untuk prodi..."
                                class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 focus:border-violet-500 focus:ring-1 focus:ring-violet-500"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" onclick="closeViewerRevisionModal()" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="rounded-xl bg-violet-600 px-5 py-2 text-xs font-bold text-white hover:bg-violet-700 transition shadow-sm">
                                Simpan Validasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function toggleViewerTargetSection() {
                const isRevision = document.getElementById('viewer_status_revision')?.checked;
                const targetSec = document.getElementById('viewerTargetSection');
                if (targetSec) {
                    targetSec.style.display = isRevision ? 'block' : 'none';
                }
            }

            function parseValidationNotes(notesStr) {
                if (!notesStr) return { targetFiles: [], targetLinks: [], customNote: '' };

                let targetFiles = [];
                let targetLinks = [];
                let customNote = notesStr;

                if (notesStr.includes('📌 Target Revisi:')) {
                    const parts = notesStr.split('💬 Catatan Perti:');
                    const headerPart = parts[0];
                    customNote = parts[1] ? parts[1].trim() : '';

                    const fileMatch = headerPart.match(/• Berkas Dokumen:\s*(.+)/);
                    if (fileMatch && fileMatch[1]) {
                        targetFiles = fileMatch[1].split(',').map(s => s.trim());
                    }

                    const linkMatch = headerPart.match(/• Link Google Drive:\s*(.+)/);
                    if (linkMatch && linkMatch[1]) {
                        targetLinks = linkMatch[1].split(',').map(s => s.trim());
                    }
                }

                return { targetFiles, targetLinks, customNote };
            }

            function openViewerValidationModal(preferredStatus = 'approved') {
                const form = document.getElementById('viewerRevisionForm');
                if (form) {
                    form.action = @json(route('perti.submissions.validate', $submission));
                    document.getElementById('viewerModalReqTitle').textContent = @json($submission->requirement->title);
                    
                    const rawNotes = @json($submission->validation_notes ?? '');
                    const { targetFiles, targetLinks, customNote } = parseValidationNotes(rawNotes);

                    document.getElementById('viewer_validation_notes').value = customNote;

                    if (preferredStatus === 'revision') {
                        document.getElementById('viewer_status_revision').checked = true;
                    } else {
                        document.getElementById('viewer_status_approved').checked = true;
                    }

                    toggleViewerTargetSection();

                    // Pre-check target links
                    document.querySelectorAll('#viewerRevisionModal input[name="target_links[]"]').forEach(cb => {
                        cb.checked = targetLinks.includes(cb.value);
                    });

                    // Pre-check target files
                    document.querySelectorAll('#viewerRevisionModal input[name="target_files[]"]').forEach(cb => {
                        cb.checked = targetFiles.includes(cb.value);
                    });

                    document.getElementById('viewerRevisionModal').classList.remove('hidden');
                }
            }

            window.closeViewerRevisionModal = function() {
                const modal = document.getElementById('viewerRevisionModal');
                if (modal) {
                    modal.classList.add('hidden');
                }
            };

            document.addEventListener('DOMContentLoaded', () => {
                @if(request('action') === 'revision')
                    openViewerValidationModal('revision');
                @endif
            });
        </script>
    @endif
    @include('partials.related-archives-modal')
</x-viewer-layout>
