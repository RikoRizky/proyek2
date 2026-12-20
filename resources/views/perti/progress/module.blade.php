@php 
    use App\Enums\SubmissionStatus; 
    $prodiUserId = $prodi->user_id;

    $docReqs = $requirements->filter(fn($r) => !$r->isTable());
    $tableReqs = $requirements->filter(fn($r) => $r->isTable());

    $pendingDocCount = $docReqs->filter(fn($r) => $r->submissions->first()?->status === SubmissionStatus::Uploaded)->count();
    $approvedDocCount = $docReqs->filter(fn($r) => $r->submissions->first()?->status === SubmissionStatus::Approved)->count();
    $revisionDocCount = $docReqs->filter(fn($r) => $r->submissions->first()?->status === SubmissionStatus::Revision)->count();
    $uploadedDocTotal = $docReqs->filter(fn($r) => $r->submissions->first() && $r->submissions->first()->status !== SubmissionStatus::Pending)->count();

    $tableSubmissions = \App\Models\LkpsSubmission::where('user_id', $prodiUserId)->get()->keyBy('table_code');
    $pendingTableCount = $tableReqs->filter(function($r) use ($tableSubmissions) {
        $sub = $tableSubmissions->get($r->table_code);
        return $sub && in_array($sub->status, ['submitted', 'uploaded']);
    })->count();
    $approvedTableCount = $tableReqs->filter(fn($r) => $tableSubmissions->get($r->table_code)?->status === 'approved')->count();
    $revisionTableCount = $tableReqs->filter(fn($r) => $tableSubmissions->get($r->table_code)?->status === 'revision')->count();
    $uploadedTableTotal = $tableReqs->filter(fn($r) => !empty($tableSubmissions->get($r->table_code)?->table_rows))->count();

    $hasTable = $tableReqs->isNotEmpty();
    $hasDoc = $docReqs->isNotEmpty();
    $initialTab = request('tab', $hasDoc ? 'led' : 'lkps');
    $isLkpsTab = $initialTab === 'lkps';
    $pendingValidationCount = $isLkpsTab ? $pendingTableCount : $pendingDocCount;
    $approvedCount = $isLkpsTab ? $approvedTableCount : $approvedDocCount;
    $revisionCount = $isLkpsTab ? $revisionTableCount : $revisionDocCount;
    $uploadedTotal = $isLkpsTab ? $uploadedTableTotal : $uploadedDocTotal;
    $totalCount = $isLkpsTab ? $tableReqs->count() : $docReqs->count();
    $progressPercent = $totalCount > 0 ? round(($uploadedTotal / $totalCount) * 100) : 0;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div
            x-data="{ activeTab: @js($initialTab) }"
            @module-tab-change.window="activeTab = $event.detail.tab"
            class="flex flex-wrap items-center justify-between gap-4"
        >
            <div>
                <div class="inline-flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B34728]">Perguruan Tinggi · Monitoring &amp; Validasi</span>
                    <span class="rounded-md bg-[#1B2632] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                        {{ $isLkpsTab ? 'Tabel LKPS' : 'Dokumen LED' }}
                    </span>
                </div>
                <h1
                    class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#141E28] sm:text-3xl"
                    data-module-title
                    data-led-title="{{ $module->ledLabel() }}"
                    data-lkps-title="{{ $module->name }}"
                    x-text="activeTab === 'lkps' ? $el.dataset.lkpsTitle : $el.dataset.ledTitle"
                >{{ $initialTab === 'lkps' ? $module->name : $module->ledLabel() }}</h1>
                <p class="mt-1 text-sm text-[#223142]/80">
                    Prodi: <span class="font-semibold text-[#141E28]">{{ $prodi->name }}</span>
                    @if ($module->description)
                        · {{ $module->description }}
                    @endif
                </p>
            </div>
            @if ($pendingDocCount > 0)
                <form x-show="activeTab === 'led'" action="{{ route('perti.prodis.modul.batch-validate', [$prodi->id, $module->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyetujui semua dokumen yang perlu divalidasi pada modul kriteria ini?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:opacity-90" style="background-color: #059669 !important; color: #ffffff !important;">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Setujui Semua Dokumen (Batch Validasi)
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('perti.prodis.progress', $prodi->id) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:border-[#A35139]/40 hover:text-[#A35139] transition">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Progress Prodi
        </a>
    </div>

    {{-- Summary Stats: Tegas, Bersih & Mudah Dibaca --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" style="border-top: 3px solid #1B2632;">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Kelengkapan</p>
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $progressPercent }}%</span>
            </div>
            <p class="mt-2 text-2xl font-extrabold tabular-nums text-[#1B2632]">{{ $uploadedTotal }}<span class="text-sm font-semibold text-slate-400">/{{ $totalCount }}</span></p>
            <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full transition-all duration-300" style="width: {{ $progressPercent }}%; background-color: #1B2632;"></div>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" style="border-top: 3px solid #D97706;">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu Validasi</p>
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-700">{{ $pendingValidationCount }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Perlu diperiksa Perti</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" style="border-top: 3px solid #059669;">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Disetujui (Sesuai)</p>
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold tabular-nums text-emerald-700">{{ $approvedCount }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Dinyatakan sah &amp; valid</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" style="border-top: 3px solid #E11D48;">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Perlu Revisi</p>
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold tabular-nums text-rose-700">{{ $revisionCount }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Menunggu perbaikan Prodi</p>
        </div>
    </div>

    {{-- Tabs Section: Dokumen LED vs Tabel LKPS --}}
    <div x-data="{ activeTab: @js($initialTab) }">
        {{-- Section 1: Dokumen LED --}}
        @if ($hasDoc)
            <div x-show="activeTab === 'led'" class="ui-card overflow-hidden">
                <div class="ui-section-header flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Dokumen Evaluasi Diri (Siklus PPEPP)</h2>
                        <p class="text-xs text-slate-500">Periksa dan validasi dokumen bukti yang diunggah oleh prodi.</p>
                    </div>
                    <span class="text-xs text-slate-500 font-semibold">{{ $uploadedDocTotal }}/{{ $docReqs->count() }} terunggah</span>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($docReqs as $req)
                        @php
                            $submission = $req->submissions->first();
                            $hasSubmission = $submission && $submission->status !== SubmissionStatus::Pending;
                            $status = $submission?->status;
                            $isDocRevision = $status === SubmissionStatus::Revision;
                            $isDocApproved = $status === SubmissionStatus::Approved;
                        @endphp
                        <li id="req-{{ $req->id }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 px-6 py-5 transition hover:bg-slate-50/60 scroll-mt-20 {{ $isDocRevision ? 'bg-rose-50/30' : '' }}">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                {{-- Status icon --}}
                                @if ($status === SubmissionStatus::Approved)
                                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600" title="Disetujui / Sesuai">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                    </span>
                                @elseif ($status === SubmissionStatus::Revision)
                                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600" title="Perlu Revisi">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/></svg>
                                    </span>
                                @elseif ($status === SubmissionStatus::Uploaded)
                                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600" title="Menunggu Validasi">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    </span>
                                @else
                                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400" title="Belum diunggah">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                    </span>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-slate-900 leading-snug">{{ $req->title }}</p>
                                    @if ($req->description)
                                        <p class="mt-1 text-xs text-slate-500 leading-relaxed">{{ $req->description }}</p>
                                    @endif

                                    @if ($hasSubmission)
                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <span class="ui-badge {{ $status->badgeClass() }}">
                                                {{ $status->label() }}
                                            </span>
                                            <span class="text-xs text-slate-500 font-medium">Versi {{ $submission->version }}</span>
                                            <span class="text-xs text-slate-400">· {{ $submission->created_at->diffForHumans() }}</span>
                                        </div>

                                        {{-- File info & links --}}
                                        <div class="mt-2.5 flex flex-wrap items-center gap-3">
                                            @php
                                                $filesList = $submission->files ?? [];
                                                if (empty($filesList) && $submission->file_path) {
                                                    $filesList = [[
                                                        'path' => $submission->file_path,
                                                        'original_name' => $submission->original_filename,
                                                        'file_size' => $submission->file_size,
                                                        'mime_type' => $submission->mime_type,
                                                    ]];
                                                }
                                                $driveLinks = $submission->google_drive_links ?? [];
                                            @endphp

                                            @if (count($filesList) > 0)
                                                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-[#223142] bg-[#F7F4EC] px-2.5 py-1 rounded-lg">
                                                    <svg class="h-3.5 w-3.5 text-[#B34728]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                    </svg>
                                                    <span>{{ count($filesList) }} Berkas</span>
                                                </div>
                                            @endif

                                            @if (count($driveLinks) > 0)
                                                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-[#141E28] bg-[#FBF9F4] border border-[#B8AE9C]/50 px-2.5 py-1 rounded-lg">
                                                    <svg class="h-3.5 w-3.5 text-[#B34728]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                                    </svg>
                                                    <span>{{ count($driveLinks) }} Link Google Drive</span>
                                                </div>
                                            @endif

                                            <a href="{{ route('perti.submissions.view', $submission) }}" class="text-xs font-bold text-[#B34728] hover:text-[#96371B] hover:underline">
                                                Buka Berkas Dokumen →
                                            </a>
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs text-slate-400 italic">Belum ada dokumen yang diunggah oleh prodi.</p>
                                    @endif

                                    @php
                                        $reqArchives = $relatedArchives['by_requirement'][$req->id] ?? [];
                                    @endphp
                                    @if (!empty($reqArchives))
                                        <div class="mt-2">
                                            <button type="button"
                                                onclick='openRelatedArchivesModal(@json($req->title), @json($reqArchives))'
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50/90 px-2.5 py-1 text-xs font-bold text-amber-800 hover:bg-amber-100 hover:border-amber-400 transition shadow-xs"
                                                title="Lihat arsip dan berkas pendukung yang dikaitkan ke butir ini">
                                                <svg class="h-3.5 w-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                                                </svg>
                                                <span>Arsip Terkait ({{ count($reqArchives) }})</span>
                                            </button>
                                        </div>
                                    @endif

                                    @if ($hasSubmission && $submission->validation_notes)
                                        <div class="mt-3 rounded-xl border p-3 text-xs {{ $isDocRevision ? 'border-rose-200 bg-rose-50/90 text-rose-900' : 'border-slate-200 bg-slate-50 text-slate-800' }}">
                                            <p class="font-bold flex items-center gap-1.5 {{ $isDocRevision ? 'text-rose-800' : 'text-slate-700' }}">
                                                Catatan Review:
                                                @if ($submission->validated_at)
                                                    <span class="text-[10px] opacity-75 font-normal">({{ $submission->validated_at->translatedFormat('d M Y, H:i') }})</span>
                                                @endif
                                            </p>
                                            <p class="mt-1 leading-relaxed whitespace-pre-line">{{ $submission->validation_notes }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($hasSubmission)
                                @php
                                    $docBtnClass = $isDocApproved
                                        ? 'border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                                        : ($isDocRevision
                                            ? 'border border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100'
                                            : 'bg-[#B34728] text-white hover:bg-[#96371B]');
                                @endphp
                                <div class="flex items-center gap-2 self-start lg:self-center shrink-0">
                                    <button
                                        type="button"
                                        onclick="openValidateModal({{ $submission->id }}, '{{ addslashes($req->title) }}', '{{ $submission->status->value }}', {{ json_encode($submission->validation_notes ?? '') }}, {{ json_encode($submission->files ?? []) }}, {{ json_encode($submission->google_drive_links ?? []) }})"
                                        class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold shadow-xs transition {{ $docBtnClass }}"
                                    >
                                        @if ($isDocRevision)
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                            <span>Status: Revisi · Ubah</span>
                                        @elseif ($isDocApproved)
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                            <span>Ubah Validasi</span>
                                        @else
                                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                            <span>Validasi Dokumen</span>
                                        @endif
                                    </button>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="p-6 text-center text-xs text-slate-400">Tidak ada persyaratan dokumen.</li>
                    @endforelse
                </ul>
            </div>
        @endif

        {{-- Section 2: Tabel LKPS --}}
        @if ($hasTable)
            <div x-show="activeTab === 'lkps'" class="ui-card overflow-hidden">
                <div class="ui-section-header flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Tabel Kinerja LKPS (Data Kuantitatif & Matriks)</h2>
                        <p class="text-xs text-slate-500">Periksa baris data tabel prodi secara langsung di sistem atau unduh format Excel resminya.</p>
                    </div>
                    <span class="text-xs text-slate-500 font-semibold">{{ $uploadedTableTotal }}/{{ $tableReqs->count() }} terisi</span>
                </div>
                @include('perti.progress._lkps-review-section', [
                    'requirements' => $requirements,
                    'prodi' => $prodi,
                ])
            </div>
        @endif
    </div>

    {{-- Modal Validasi Dokumen PPEPP (Single item) --}}
    <div id="validateModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="valModalTitle">
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity" onclick="closeValidateModal()"></div>
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-950/10">
                <div class="border-b border-[#B8AE9C]/40 bg-gradient-to-r from-[#FBF9F4] to-white px-6 py-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#B34728]">VALIDASI DOKUMEN</p>
                    <h3 class="mt-1 text-base font-bold text-[#141E28]" id="valModalTitle">Nama Persyaratan</h3>
                </div>

                <form id="valForm" method="POST" action="" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">STATUS VALIDASI</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50 transition">
                                <input type="radio" name="status" value="approved" id="status_approved" class="text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <span class="block text-xs font-bold text-emerald-800">Sesuai</span>
                                    <span class="block text-[11px] text-slate-500">Dokumen sah & sesuai</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 p-3 cursor-pointer hover:bg-slate-50 transition">
                                <input type="radio" name="status" value="revision" id="status_revision" class="text-rose-600 focus:ring-rose-500">
                                <div>
                                    <span class="block text-xs font-bold text-rose-800">Perlu Revisi</span>
                                    <span class="block text-[11px] text-slate-500">Ada berkas keliru</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="validation_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">CATATAN VALIDASI (WAJIB JIKA REVISI)</label>
                        <textarea id="validation_notes" name="validation_notes" rows="3" placeholder="Tulis catatan atau instruksi perbaikan untuk prodi..."
                            class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 focus:border-violet-500 focus:ring-1 focus:ring-violet-500"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeValidateModal()" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                            Batal
                        </button>
                        <button type="submit" class="rounded-xl bg-[#B34728] px-5 py-2 text-xs font-bold text-white hover:bg-[#96371B] transition shadow-xs">
                            Simpan Validasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openValidateModal(subId, reqTitle, currentStatus, currentNotes) {
            document.getElementById('valModalTitle').textContent = reqTitle;
            document.getElementById('valForm').action = '/perti/submissions/' + subId + '/validate';
            document.getElementById('validation_notes').value = currentNotes || '';

            if (currentStatus === 'revision') {
                document.getElementById('status_revision').checked = true;
            } else {
                document.getElementById('status_approved').checked = true;
            }

            document.getElementById('validateModal').classList.remove('hidden');
        }

        function openPertiValidateTableModal(tableCode, tableTitle, currentStatus, currentNotes) {
            const displayTitle = tableTitle.startsWith('Tabel') ? tableTitle : ('Tabel ' + tableCode + ': ' + tableTitle);
            document.getElementById('valModalTitle').textContent = displayTitle;
            document.getElementById('valForm').action = '/perti/prodis/{{ $prodi->id }}/lkps/' + encodeURIComponent(tableCode) + '/validate';
            document.getElementById('validation_notes').value = currentNotes || '';

            if (currentStatus === 'revision') {
                document.getElementById('status_revision').checked = true;
            } else {
                document.getElementById('status_approved').checked = true;
            }

            document.getElementById('validateModal').classList.remove('hidden');
        }

        function closeValidateModal() {
            document.getElementById('validateModal').classList.add('hidden');
        }

        function closePertiValidateTableModal() {
            closeValidateModal();
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeValidateModal();
            }
        });
    </script>
    @include('partials.related-archives-modal')
</x-app-layout>
