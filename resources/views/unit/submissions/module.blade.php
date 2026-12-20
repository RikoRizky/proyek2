<x-app-layout>
    @php
        $userId = auth()->id();
        $docReqs = $module->requirements->filter(fn ($req) => !$req->isTable());
        $tableReqs = $module->requirements->filter(fn ($req) => $req->isTable());

        $docUploadedCount = $docReqs->filter(fn ($req) => $req->submissions->first() && $req->submissions->first()->status !== \App\Enums\SubmissionStatus::Pending)->count();
        $tableUploadedCount = $tableReqs->filter(function ($req) use ($userId) {
            $sub = $req->lkpsSubmissions->first() ?? \App\Models\LkpsSubmission::where('user_id', $userId)->where('table_code', $req->table_code)->first();
            return $sub && !empty($sub->table_rows);
        })->count();

        $hasTable = $tableReqs->isNotEmpty();
        $hasDoc = $docReqs->isNotEmpty();
        $initialTab = request('tab', ($hasDoc ? 'led' : 'lkps'));
        $uploadedCount = $initialTab === 'lkps' ? $tableUploadedCount : $docUploadedCount;
        $totalCount = $initialTab === 'lkps' ? $tableReqs->count() : $docReqs->count();
        $progressPercent = $totalCount > 0 ? round(($uploadedCount / $totalCount) * 100) : 0;
    @endphp

    <x-slot name="header">
        <div
            x-data="{ activeTab: @js($initialTab) }"
            @module-tab-change.window="activeTab = $event.detail.tab"
            class="flex flex-wrap items-end justify-between gap-4"
        >
            <div>
                <div class="inline-flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B34728]">Unit Kerja · Program Studi</span>
                    <span class="rounded-md bg-[#1B2632] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                        {{ $initialTab === 'lkps' ? 'Tabel LKPS' : 'Dokumen LED' }}
                    </span>
                </div>
                <h1
                    class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#141E28]"
                    data-module-title
                    data-led-title="{{ $module->ledLabel() }}"
                    data-lkps-title="{{ $module->name }}"
                    x-text="activeTab === 'lkps' ? $el.dataset.lkpsTitle : $el.dataset.ledTitle"
                >{{ $initialTab === 'lkps' ? $module->name : $module->ledLabel() }}</h1>
                @if ($module->description)
                    <p class="mt-1 max-w-3xl text-sm text-[#223142]/80">{{ $module->description }}</p>
                @endif
            </div>
            <div class="min-w-[190px] rounded-xl border border-slate-200 bg-white px-4 py-3 text-right shadow-sm" style="border-top: 3px solid #A35139;">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    {{ $initialTab === 'lkps' ? 'Progress Tabel LKPS' : 'Progress Dokumen LED' }}
                </p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-[#141E28]">{{ $uploadedCount }}/{{ $totalCount }} <span class="text-xs font-semibold text-slate-500">({{ $progressPercent }}%)</span></p>
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full transition-all duration-300" style="width: {{ $progressPercent }}%; background-color: #A35139;"></div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:border-[#A35139]/40 hover:text-[#A35139] transition">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Ringkasan
        </a>
    </div>

    @if (session('upload_partial_failure'))
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-sm text-amber-950 ring-1 ring-amber-500/15">
            <p class="font-semibold">Beberapa berkas gagal diunggah</p>
            <p class="mt-1">Berkas yang valid sudah tersimpan. Periksa bagian yang ditandai merah di bawah, lalu unggah ulang hanya berkas yang bermasalah.</p>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="mb-6 rounded-2xl border border-red-100 bg-red-50/90 px-4 py-3 text-sm font-medium text-red-900 ring-1 ring-red-500/10">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Tabs Section: LED vs Tabel LKPS --}}
    <div x-data="{ activeTab: @js($initialTab) }" @module-tab-change.window="activeTab = $event.detail.tab">
        {{-- Content Tab 1: LED --}}
        @if ($hasDoc)
            <div x-show="activeTab === 'led'" class="ui-card overflow-hidden">
                <div class="ui-section-header">
                    <div>
                        <h2 class="text-sm font-bold text-[#141E28]">Dokumen Evaluasi Diri (LED)</h2>
                        <p class="text-xs text-[#223142]/70">Unggah naskah LED dan dokumen bukti pendukung (PDF/XLSX), atau sertakan link Google Drive.</p>
                    </div>
                    <span class="text-xs font-semibold text-[#223142]/75">{{ $docUploadedCount }}/{{ $docReqs->count() }} terunggah</span>
                </div>
                @include('unit.submissions._module-form', ['module' => $module])
            </div>
        @endif

        {{-- Content Tab 2: Tabel LKPS --}}
        @if ($hasTable)
            <div x-show="activeTab === 'lkps'" class="ui-card overflow-hidden">
                <div class="ui-section-header">
                    <div>
                        <h2 class="text-sm font-bold text-[#141E28]">Tabel Kinerja LKPS (Data Kuantitatif &amp; Matriks)</h2>
                        <p class="text-xs text-[#223142]/70">Input data langsung di web atau import sekali klik dari file Excel LKPS LAM INFOKOM.</p>
                    </div>
                    <span class="text-xs font-semibold text-[#223142]/75">{{ $tableUploadedCount }}/{{ $tableReqs->count() }} terisi</span>
                </div>
                @include('unit.submissions._lkps-tables', ['module' => $module])
            </div>
        @endif
    </div>

    @include('unit.submissions._module-modals', ['module' => $module])
    @include('unit.submissions._lkps-modals', ['module' => $module])
    @include('partials.related-archives-modal')
</x-app-layout>
