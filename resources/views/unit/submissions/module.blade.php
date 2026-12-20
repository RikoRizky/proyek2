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
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#B34728]">Unit Kerja · Program Studi</p>
                <h1
                    class="mt-1 text-2xl font-bold tracking-tight text-[#141E28]"
                    data-module-title
                    data-led-title="{{ $module->ledLabel() }}"
                    data-lkps-title="{{ $module->name }}"
                    x-text="activeTab === 'lkps' ? $el.dataset.lkpsTitle : $el.dataset.ledTitle"
                >{{ $initialTab === 'lkps' ? $module->name : $module->ledLabel() }}</h1>
                @if ($module->description)
                    <p class="mt-1 max-w-3xl text-sm text-[#223142]/75">{{ $module->description }}</p>
                @endif
            </div>
            <div class="rounded-2xl border border-[#B8AE9C]/60 bg-[#FBF9F4] px-4 py-2.5 text-right shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#B34728]">Progress Tab Aktif</p>
                <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-[#141E28]">{{ $uploadedCount }}/{{ $totalCount }} <span class="text-xs font-semibold text-[#223142]/70">({{ $progressPercent }}%)</span></p>
            </div>
        </div>
    </x-slot>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#223142]/80 hover:text-[#B34728] transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Ringkasan
        </a>

        @if ($hasDoc && $hasTable)
            <div class="inline-flex items-center gap-1 rounded-xl border border-[#B8AE9C]/60 bg-white p-1 shadow-xs">
                <a href="{{ route('unit.submissions.module', ['module' => $module, 'tab' => 'led']) }}"
                   class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $initialTab !== 'lkps' ? 'bg-[#141E28] text-white shadow-xs' : 'text-[#223142] hover:bg-[#F7F4EC]' }}">
                    <span>Dokumen LED</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $initialTab !== 'lkps' ? 'bg-white/15 text-white' : 'bg-[#F7F4EC] text-[#141E28]' }}">{{ $docUploadedCount }}/{{ $docReqs->count() }}</span>
                </a>
                <a href="{{ route('unit.submissions.module', ['module' => $module, 'tab' => 'lkps']) }}"
                   class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $initialTab === 'lkps' ? 'bg-[#141E28] text-white shadow-xs' : 'text-[#223142] hover:bg-[#F7F4EC]' }}">
                    <span>Tabel LKPS</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $initialTab === 'lkps' ? 'bg-white/15 text-white' : 'bg-[#F7F4EC] text-[#141E28]' }}">{{ $tableUploadedCount }}/{{ $tableReqs->count() }}</span>
                </a>
            </div>
        @endif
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
