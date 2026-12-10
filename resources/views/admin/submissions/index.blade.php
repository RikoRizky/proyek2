@php
    use App\Enums\SubmissionStatus;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#A35139]">Dokumen &amp; LKPS</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Data Akreditasi per Perguruan Tinggi</h1>
            <p class="mt-1 text-sm text-slate-600">Dokumen LED (PPEPP) dan Tabel Kinerja LKPS dikelompokkan berdasarkan Perguruan Tinggi induk.</p>
        </div>
    </x-slot>

    {{-- Search Bar --}}
    <div class="mb-6">
        <form method="GET" class="flex gap-3">
            <div class="relative flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 15.803 7.5 7.5 0 0016.803 15.803z"/>
                    </svg>
                </div>
                <input
                    type="text"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Cari nama prodi, syarat LED, kode tabel LKPS, berkas..."
                    class="w-full rounded-xl border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 shadow-sm ring-1 ring-slate-200 focus:border-[#A35139] focus:ring-[#A35139]/30 placeholder:text-slate-400"
                >
            </div>
            <button type="submit" class="ui-btn-primary px-5 py-2.5 text-sm">Cari</button>
            @if($q)
                <a href="{{ route('admin.submissions.index') }}" class="ui-btn-secondary px-5 py-2.5 text-sm">Reset</a>
            @endif
        </form>
    </div>

    @forelse ($pertis as $perti)
        <div class="mb-10">
            <!-- University Header -->
            <div class="mb-4 flex items-center justify-between border-b border-slate-200 pb-2">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                        <svg class="h-6 w-6 text-[#A35139] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.33l-7.5-5-7.5 5V21m16.5 0H3"/></svg>
                        {{ $perti->name }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Kode PT: {{ $perti->pertiProfile?->kode_pt ?? '-' }} | Alamat: {{ $perti->pertiProfile?->alamat ?? '-' }}</p>
                </div>
            </div>

            <!-- List of Prodis under this university -->
            <div class="grid gap-6">
                @php
                    $prodis = $perti->pertiProfile?->prodis ?? collect();
                    $reqMap = $requirementsByCode ?? collect();
                @endphp
                @forelse ($prodis as $prodiRecord)
                    @php
                        $unit = $prodiRecord->user;
                    @endphp
                    @if ($unit)
                        @php
                            $docItems = ($unit->submissions ?? collect())
                                ->filter(fn ($sub) => $sub->status !== SubmissionStatus::Pending && $sub->requirement && $sub->requirement->module)
                                ->map(function ($sub) {
                                    $statusKey = match ($sub->status) {
                                        SubmissionStatus::Approved => 'approved',
                                        SubmissionStatus::Revision => 'revision',
                                        default => 'pending',
                                    };
                                    return [
                                        'kind'        => 'led',
                                        'module'      => $sub->requirement->module,
                                        'sort_order'  => $sub->requirement->sort_order ?? 0,
                                        'title'       => $sub->requirement->title,
                                        'badge_text'  => 'LED',
                                        'meta_text'   => 'Versi ' . $sub->version,
                                        'status_key'  => $statusKey,
                                        'status_label'=> $sub->status->label(),
                                        'badge_class' => $sub->status->badgeClass(),
                                        'submission'  => $sub,
                                    ];
                                });

                            $lkpsItems = ($unit->lkpsSubmissions ?? collect())
                                ->filter(fn ($lkps) => ! empty($lkps->table_rows))
                                ->map(function ($lkps) use ($reqMap) {
                                    $req = $lkps->requirement ?? ($lkps->table_code ? $reqMap->get($lkps->table_code) : null);
                                    $module = $req?->module;
                                    if (! $module) {
                                        return null;
                                    }
                                    $statusKey = match ($lkps->status) {
                                        'approved' => 'approved',
                                        'revision' => 'revision',
                                        default => 'pending',
                                    };
                                    [$statusLabel, $badgeClass] = match ($statusKey) {
                                        'approved' => ['Sesuai', 'bg-emerald-50 text-emerald-800 ring-emerald-600/20'],
                                        'revision' => ['Perlu Revisi', 'bg-rose-50 text-rose-800 ring-rose-600/20'],
                                        default    => ['Menunggu Validasi', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
                                    };
                                    $rowCount = is_array($lkps->table_rows) ? count($lkps->table_rows) : 0;
                                    return [
                                        'kind'        => 'lkps',
                                        'module'      => $module,
                                        'sort_order'  => $req?->sort_order ?? 999,
                                        'title'       => $req?->title ?? ('Tabel ' . $lkps->table_code),
                                        'badge_text'  => 'LKPS ' . ($lkps->table_code ?? ''),
                                        'meta_text'   => $rowCount . ' baris data terisi',
                                        'status_key'  => $statusKey,
                                        'status_label'=> $statusLabel,
                                        'badge_class' => $badgeClass,
                                        'submission'  => null,
                                    ];
                                })
                                ->filter();

                            $allItems = collect()->merge($docItems)->merge($lkpsItems);
                            $ledItemCount = $docItems->count();
                            $lkpsItemCount = $lkpsItems->count();
                            $pendingCount = $allItems->where('status_key', 'pending')->count();
                            $revisionCount = $allItems->where('status_key', 'revision')->count();
                            $approvedCount = $allItems->where('status_key', 'approved')->count();
                        @endphp

                        <div class="ui-card overflow-hidden">
                            <div class="ui-section-header flex-wrap gap-3">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $unit->name }}</h3>
                                    <p class="text-xs text-slate-500">{{ $unit->email }} | Kode Prodi: {{ $prodiRecord->kode_prodi ?? '-' }}</p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-slate-700 ring-1 ring-slate-200">
                                        {{ $ledItemCount }} LED &middot; {{ $lkpsItemCount }} LKPS
                                    </span>
                                    @if ($pendingCount > 0)
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold text-amber-800 ring-1 ring-amber-200 animate-pulse">{{ $pendingCount }} Menunggu Validasi</span>
                                    @endif
                                    @if ($revisionCount > 0)
                                        <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-extrabold text-rose-700 ring-1 ring-rose-200">! {{ $revisionCount }} Perlu Revisi</span>
                                    @endif
                                    @if ($approvedCount > 0)
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">✓ {{ $approvedCount }} Sesuai</span>
                                    @endif
                                </div>
                            </div>

                            @if ($allItems->isEmpty())
                                <p class="px-6 py-8 text-center text-sm text-slate-500">Belum ada Dokumen LED terunggah atau Tabel LKPS terisi.</p>
                            @else
                                @php
                                    $groupedByModule = $allItems
                                        ->sortBy([
                                            fn ($item) => $item['module']->sort_order ?? 0,
                                            fn ($item) => $item['sort_order'],
                                        ])
                                        ->groupBy(fn ($item) => $item['module']->id);
                                @endphp

                                <div class="p-4 space-y-3 bg-slate-50/40">
                                    @foreach ($groupedByModule as $moduleId => $items)
                                        @php
                                            $moduleObj = $items->first()['module'];
                                            $modPending = $items->where('status_key', 'pending')->count();
                                            $modRevision = $items->where('status_key', 'revision')->count();
                                            $modApproved = $items->where('status_key', 'approved')->count();
                                            $modLed = $items->where('kind', 'led')->count();
                                            $modLkps = $items->where('kind', 'lkps')->count();
                                            $hasAction = $modPending > 0 || $modRevision > 0;
                                        @endphp

                                        <div class="rounded-2xl border transition duration-150 overflow-hidden {{ $hasAction ? 'border-amber-200 bg-white shadow-sm ring-1 ring-amber-200/50' : 'border-slate-200/80 bg-white' }}" x-data="{ open: {{ $hasAction ? 'true' : 'false' }} }">
                                            <button type="button" @click="open = !open" class="flex w-full items-center justify-between px-5 py-4 text-left hover:bg-slate-50/80 transition">
                                                <div class="flex items-center gap-3">
                                                    <span class="rounded-lg bg-[#EEE9DF] px-2.5 py-1 text-xs font-extrabold text-[#A35139] shrink-0">{{ $moduleObj->shortLabel() }}</span>
                                                    <div>
                                                        <h4 class="text-sm font-bold text-slate-900">{{ $moduleObj->name }}</h4>
                                                        <p class="text-xs text-slate-500 font-medium">{{ $modLed }} Dokumen LED &middot; {{ $modLkps }} Tabel LKPS</p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    @if ($modPending > 0)
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-800 animate-pulse">{{ $modPending }} pending</span>
                                                    @endif
                                                    @if ($modRevision > 0)
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-extrabold text-rose-700">! {{ $modRevision }} revisi</span>
                                                    @endif
                                                    @if ($modApproved === $items->count())
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">✓ Sesuai</span>
                                                    @endif
                                                    <svg class="h-4 w-4 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                                    </svg>
                                                </div>
                                            </button>

                                            <div x-show="open" x-collapse class="border-t border-slate-100 px-5 py-3 bg-slate-50/30">
                                                <div class="overflow-x-auto">
                                                    <table class="ui-table w-full">
                                                        <thead>
                                                            <tr>
                                                                <th>Jenis</th>
                                                                <th>Persyaratan (LED / Tabel LKPS)</th>
                                                                <th>Status</th>
                                                                <th class="text-right">Keterangan / Aksi</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($items as $item)
                                                                <tr>
                                                                    <td class="whitespace-nowrap">
                                                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $item['kind'] === 'lkps' ? 'bg-[#EEE9DF] text-[#A35139]' : 'bg-slate-100 text-slate-700' }}">
                                                                            {{ $item['badge_text'] }}
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <div class="text-sm font-semibold text-slate-900">{{ $item['title'] }}</div>
                                                                        <div class="text-xs text-slate-500">{{ $item['meta_text'] }}</div>
                                                                    </td>
                                                                    <td>
                                                                        <span class="ui-badge {{ $item['badge_class'] }}">{{ $item['status_label'] }}</span>
                                                                    </td>
                                                                    <td class="text-right space-x-3 text-xs font-bold whitespace-nowrap">
                                                                        @if ($item['kind'] === 'led' && $item['submission'])
                                                                            <a href="{{ route('admin.submissions.view', $item['submission']) }}" class="text-[#A35139] hover:text-[#8A412C] underline">Lihat →</a>
                                                                            <a href="{{ route('admin.submissions.download', $item['submission']) }}" class="text-slate-600 hover:text-slate-900">Unduh ↓</a>
                                                                        @else
                                                                            <span class="font-medium text-slate-500">{{ $item['meta_text'] }}</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                @empty
                    <div class="ui-card p-6 text-center text-sm text-slate-500 bg-slate-50/50">Belum ada program studi terdaftar.</div>
                @endforelse
            </div>
        </div>
    @empty
        <div class="ui-empty ui-card py-16 text-sm">Tidak ada perguruan tinggi/program studi yang cocok.</div>
    @endforelse

    {{-- Pagination Perguruan Tinggi --}}
    @if ($pertis->hasPages())
        <div class="mt-8 flex flex-col items-center gap-2">
            <p class="text-xs text-slate-500">
                Menampilkan halaman <span class="font-semibold text-slate-700">{{ $pertis->currentPage() }}</span>
                dari <span class="font-semibold text-slate-700">{{ $pertis->lastPage() }}</span>
                (total <span class="font-semibold text-slate-700">{{ $pertis->total() }}</span> universitas)
            </p>
            <div class="mt-1">{{ $pertis->links() }}</div>
        </div>
    @endif
</x-app-layout>
