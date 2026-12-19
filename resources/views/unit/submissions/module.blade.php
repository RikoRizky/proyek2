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
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-violet-600">Unit kerja · Program Studi</p>
                <h1
                    class="mt-1 text-2xl font-bold tracking-tight text-slate-900"
                    data-module-title
                    data-led-title="{{ $module->ledLabel() }}"
                    data-lkps-title="{{ $module->name }}"
                    x-text="activeTab === 'lkps' ? $el.dataset.lkpsTitle : $el.dataset.ledTitle"
                >{{ $initialTab === 'lkps' ? $module->name : $module->ledLabel() }}</h1>
                @if ($module->description)
                    <p class="mt-1 max-w-3xl text-sm text-slate-600">{{ $module->description }}</p>
                @endif
            </div>
            <div class="rounded-2xl border border-violet-200/80 bg-violet-50/80 px-4 py-3 text-right">
                <p class="text-xs font-bold uppercase tracking-wider text-violet-700">Progress modul</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-violet-900">{{ $uploadedCount }}/{{ $totalCount }}</p>
                <p class="text-xs text-violet-700">{{ $progressPercent }}% terpenuhi</p>
            </div>
        </div>
    </x-slot>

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
    <div x-data="{ activeTab: @js($initialTab) }">
        {{-- Content Tab 1: LED --}}
        @if ($hasDoc)
            <div x-show="activeTab === 'led'" class="ui-card overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-4">
                    <h2 class="text-sm font-bold text-slate-800">LED</h2>
                    <p class="text-xs text-slate-500">Unggah naskah LED dan dokumen bukti pendukung (PDF/XLSX), atau sertakan link Google Drive.</p>
                </div>
                @include('unit.submissions._module-form', ['module' => $module])
            </div>
        @endif

        {{-- Content Tab 2: Tabel LKPS --}}
        @if ($hasTable)
            <div x-show="activeTab === 'lkps'" class="ui-card overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Tabel Kinerja LKPS (Data Kuantitatif & Matriks)</h2>
                        <p class="text-xs text-slate-500">Input data langsung di web atau import sekali klik dari file Excel LKPS LAM INFOKOM.</p>
                    </div>
                </div>
                @include('unit.submissions._lkps-tables', ['module' => $module])
            </div>
        @endif
    </div>

    @include('unit.submissions._module-modals', ['module' => $module])
    @include('unit.submissions._lkps-modals', ['module' => $module])
    @include('partials.related-archives-modal')
</x-app-layout>
