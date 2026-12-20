<x-app-layout>
    @php
        $modules = $progress['modules'];
        $moduleLabels = collect($modules)->pluck('short_label')->values()->all();
        $moduleLedPercents = collect($modules)->map(fn ($m) => ($m['led_total'] ?? 0) > 0 ? round((($m['led_uploaded'] ?? 0) / $m['led_total']) * 100) : 0)->values()->all();
        $moduleLkpsPercents = collect($modules)->map(fn ($m) => ($m['lkps_total'] ?? 0) > 0 ? round((($m['lkps_uploaded'] ?? 0) / $m['lkps_total']) * 100) : 0)->values()->all();
        $moduleLedCounts = collect($modules)->map(fn ($m) => ($m['led_uploaded'] ?? 0) . '/' . ($m['led_total'] ?? 0) . ' Dokumen LED')->values()->all();
        $moduleLkpsCounts = collect($modules)->map(fn ($m) => ($m['lkps_total'] ?? 0) > 0 ? (($m['lkps_uploaded'] ?? 0) . '/' . $m['lkps_total'] . ' Tabel LKPS') : 'Tidak ada tabel LKPS')->values()->all();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#B34728]">Perguruan Tinggi · Monitoring Prodi</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#141E28] sm:text-3xl">Progress: {{ $prodi->name }}</h1>
                <p class="mt-1 text-sm text-[#223142]/75">{{ $progress['uploaded'] }}/{{ $progress['total'] }} persyaratan terpenuhi ({{ $progress['percent'] }}%) &middot; LED {{ $progress['led_uploaded'] ?? 0 }}/{{ $progress['led_total'] ?? 0 }} &middot; LKPS {{ $progress['lkps_uploaded'] ?? 0 }}/{{ $progress['lkps_total'] ?? 0 }}</p>
            </div>
            <a href="{{ route('perti.search', ['prodi_id' => $prodi->id]) }}" class="ui-btn-secondary shrink-0 text-xs">
                <svg class="h-4 w-4 text-[#B34728]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                Cari Berkas Prodi Ini
            </a>
        </div>
    </x-slot>

    @php
        $notUploaded = $progress['total'] - $progress['uploaded'];
        $hasRevision = ($progress['revision'] ?? 0) > 0;
        $hasPending = ($progress['pending_validation'] ?? 0) > 0;
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#223142]/80 hover:text-[#B34728] transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Ringkasan
        </a>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Progress Keseluruhan -->
        <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $hasRevision ? 'ring-2 ring-amber-500/40 bg-amber-50/40' : '' }}">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider {{ $hasRevision ? 'text-amber-800' : 'text-slate-500' }}">Progress Keseluruhan</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $hasRevision ? 'bg-amber-100 text-amber-700 font-black' : 'bg-emerald-50 text-emerald-600 font-extrabold' }} text-xs">
                    {{ $hasRevision ? '!' : '%' }}
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold tracking-tight {{ $hasRevision ? 'text-amber-900' : 'text-slate-900' }}">{{ $progress['percent'] }}%</p>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full transition-all duration-500 {{ $hasRevision ? 'bg-amber-500' : 'bg-emerald-500' }}" style="width: {{ $progress['percent'] }}%"></div>
            </div>
            @if ($hasRevision)
                <p class="mt-2 text-xs font-bold text-amber-800 flex items-center gap-1">
                    <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                    </svg>
                    <span>{{ $progress['uploaded'] }} dari {{ $progress['total'] }} ({{ $progress['revision'] }} perlu revisi)</span>
                </p>
            @else
                <p class="mt-2 text-xs font-medium text-slate-500">{{ $progress['uploaded'] }} dari {{ $progress['total'] }} persyaratan</p>
            @endif
        </div>

        <!-- Sudah Terpenuhi -->
        <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Sudah Terpenuhi</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#EEE9DF] text-[#A35139]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">{{ $progress['uploaded'] }}</p>
            <p class="mt-4 text-xs font-medium text-slate-500">LED {{ $progress['led_uploaded'] ?? 0 }}/{{ $progress['led_total'] ?? 0 }} &middot; LKPS {{ $progress['lkps_uploaded'] ?? 0 }}/{{ $progress['lkps_total'] ?? 0 }}</p>
        </div>

        <!-- Perlu Divalidasi (Klik untuk gulir ke Detail per kriteria) -->
        <a
            href="#detail-per-kriteria"
            onclick="event.preventDefault(); document.getElementById('detail-per-kriteria')?.scrollIntoView({ behavior: 'smooth', block: 'start' });"
            class="block ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg cursor-pointer {{ $hasPending ? 'ring-2 ring-amber-500/40 bg-amber-50/40' : '' }}"
            title="Klik untuk melihat detail per kriteria di bawah"
        >
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider {{ $hasPending ? 'text-amber-800 font-extrabold' : 'text-slate-500' }}">Perlu Divalidasi</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $hasPending ? 'bg-amber-100 text-amber-700 animate-pulse font-black' : 'bg-slate-100 text-slate-400' }}">
                    {{ $hasPending ? '!' : '✓' }}
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold tracking-tight {{ $hasPending ? 'text-amber-900' : 'text-slate-900' }}">{{ $progress['pending_validation'] }}</p>
            <p class="mt-4 text-xs {{ $hasPending ? 'font-bold text-amber-800' : 'font-medium text-slate-500' }}">
                {{ $hasPending ? 'LED / LKPS menunggu pemeriksaan ↓' : 'Tidak ada antrean validasi' }}
            </p>
        </a>

        <!-- Belum Terpenuhi -->
        <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Belum Terpenuhi</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">{{ $notUploaded }}</p>
            <p class="mt-4 text-xs font-medium text-slate-500">Dari {{ $progress['total'] }} syarat (LED &amp; LKPS)</p>
        </div>
    </div>

    <div class="mb-8 grid gap-6 lg:grid-cols-2">
        <x-chart-card title="Progress LED vs LKPS per kriteria" subtitle="Perbandingan kelengkapan Dokumen LED dan Tabel LKPS {{ $prodi->name }}" canvas-id="pertiModulesBar" />
        <x-chart-card title="Ringkasan keseluruhan" subtitle="LED terunggah, LKPS terisi, dan persyaratan belum terpenuhi" canvas-id="pertiOverallDoughnut" height="280px" />
    </div>

    @php
        $ledModules = collect($modules)->filter(fn ($m) => ($m['led_total'] ?? 0) > 0)->values();
        $lkpsModules = collect($modules)->filter(fn ($m) => ($m['lkps_total'] ?? 0) > 0)->values();
    @endphp

    <div id="detail-per-kriteria" class="space-y-6 scroll-mt-6">
        {{-- Bagian 1: Detail Kriteria Dokumen LED --}}
        <div class="ui-card overflow-hidden" style="border-top: 3px solid #1B2632;">
            <div class="ui-section-header flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="rounded-md bg-[#1B2632] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LED</span>
                    <h2 class="text-base font-bold text-slate-900 sm:text-lg">Detail per Kriteria — Dokumen LED</h2>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $progress['led_uploaded'] ?? 0 }}/{{ $progress['led_total'] ?? 0 }} terunggah</span>
            </div>
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>Kriteria LED</th>
                            <th>Terpenuhi</th>
                            <th>Progress</th>
                            <th>Status Validasi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ledModules as $module)
                            @php
                                $ledPending = $module['led_pending_validation'] ?? 0;
                                $ledRev = $module['led_revision'] ?? 0;
                                $ledApp = $module['led_approved'] ?? 0;
                                $ledUp = $module['led_uploaded'] ?? 0;
                                $ledTot = $module['led_total'] ?? 0;
                                $ledPct = $ledTot > 0 ? (int) round(($ledUp / $ledTot) * 100) : 0;
                            @endphp
                            <tr class="{{ $ledPending > 0 ? 'bg-amber-50/30' : ($ledRev > 0 ? 'bg-rose-50/20' : '') }}">
                                <td>
                                    <div class="flex items-center gap-2">
                                        <p class="font-semibold text-slate-900">{{ $module['led_label'] ?? $module['short_label'] }}</p>
                                        @if ($ledPending > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-100/90 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                {{ $ledPending }} Perlu Validasi
                                            </span>
                                        @elseif ($ledRev > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-100/90 px-2 py-0.5 text-[11px] font-extrabold text-rose-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                {{ $ledRev }} Perlu Revisi
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500">{{ $module['name'] }}</p>
                                </td>
                                <td class="tabular-nums">
                                    <span class="font-semibold text-slate-800">{{ $ledUp }}/{{ $ledTot }}</span>
                                    <span class="block text-xs text-slate-400">Dokumen LED</span>
                                </td>
                                <td class="min-w-[10rem]">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-slate-100">
                                            <div class="h-full rounded-full {{ $ledPending > 0 ? 'bg-amber-500' : ($ledRev > 0 ? 'bg-rose-500' : 'bg-emerald-500') }}" style="width: {{ $ledPct }}%"></div>
                                        </div>
                                        <span class="text-sm font-bold tabular-nums">{{ $ledPct }}%</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($ledPending > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            {{ $ledPending }} pending
                                        </span>
                                    @elseif ($ledRev > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-extrabold text-rose-700">
                                            <svg class="h-3 w-3 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                                            {{ $ledRev }} Perlu Revisi
                                        </span>
                                    @elseif ($ledUp > 0 && $ledApp === $ledUp)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            ✓ Valid
                                        </span>
                                    @elseif ($ledUp > 0)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                            {{ $ledUp }}/{{ $ledTot }} Terunggah
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($ledPending > 0)
                                        <a href="{{ route('perti.prodis.modul', [$prodi->id, $module['module_id'], 'tab' => 'led']) }}" class="text-xs font-extrabold text-amber-700 hover:text-amber-800 underline">
                                            Validasi LED →
                                        </a>
                                    @elseif ($ledRev > 0)
                                        <a href="{{ route('perti.prodis.modul', [$prodi->id, $module['module_id'], 'tab' => 'led']) }}" class="text-xs font-extrabold text-rose-600 hover:text-rose-700 underline">
                                            Lihat Revisi LED →
                                        </a>
                                    @else
                                        <a href="{{ route('perti.prodis.modul', [$prodi->id, $module['module_id'], 'tab' => 'led']) }}" class="text-xs font-semibold text-[#B34728] hover:text-[#96371B]">
                                            Lihat LED →
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-xs text-slate-400">Tidak ada kriteria Dokumen LED.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Bagian 2: Detail Kriteria Tabel Kinerja LKPS --}}
        <div class="ui-card overflow-hidden" style="border-top: 3px solid #A35139;">
            <div class="ui-section-header flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="rounded-md bg-[#A35139] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LKPS</span>
                    <h2 class="text-base font-bold text-slate-900 sm:text-lg">Detail per Kriteria — Tabel Kinerja LKPS</h2>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $progress['lkps_uploaded'] ?? 0 }}/{{ $progress['lkps_total'] ?? 0 }} terisi</span>
            </div>
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>Kriteria LKPS</th>
                            <th>Terisi</th>
                            <th>Progress</th>
                            <th>Status Validasi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lkpsModules as $module)
                            @php
                                $lkpsPending = $module['lkps_pending_validation'] ?? 0;
                                $lkpsRev = $module['lkps_revision'] ?? 0;
                                $lkpsApp = $module['lkps_approved'] ?? 0;
                                $lkpsUp = $module['lkps_uploaded'] ?? 0;
                                $lkpsTot = $module['lkps_total'] ?? 0;
                                $lkpsPct = $lkpsTot > 0 ? (int) round(($lkpsUp / $lkpsTot) * 100) : 0;
                            @endphp
                            <tr class="{{ $lkpsPending > 0 ? 'bg-amber-50/30' : ($lkpsRev > 0 ? 'bg-rose-50/20' : '') }}">
                                <td>
                                    <div class="flex items-center gap-2">
                                        <p class="font-semibold text-slate-900">{{ $module['name'] }}</p>
                                        @if ($lkpsPending > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-100/90 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                {{ $lkpsPending }} Perlu Validasi
                                            </span>
                                        @elseif ($lkpsRev > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-100/90 px-2 py-0.5 text-[11px] font-extrabold text-rose-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                {{ $lkpsRev }} Perlu Revisi
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500">Tabel Kinerja LKPS</p>
                                </td>
                                <td class="tabular-nums">
                                    <span class="font-semibold text-slate-800">{{ $lkpsUp }}/{{ $lkpsTot }}</span>
                                    <span class="block text-xs text-slate-400">Tabel LKPS</span>
                                </td>
                                <td class="min-w-[10rem]">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-slate-100">
                                            <div class="h-full rounded-full {{ $lkpsPending > 0 ? 'bg-amber-500' : ($lkpsRev > 0 ? 'bg-rose-500' : 'bg-emerald-500') }}" style="width: {{ $lkpsPct }}%"></div>
                                        </div>
                                        <span class="text-sm font-bold tabular-nums">{{ $lkpsPct }}%</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($lkpsPending > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            {{ $lkpsPending }} pending
                                        </span>
                                    @elseif ($lkpsRev > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-extrabold text-rose-700">
                                            <svg class="h-3 w-3 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                                            {{ $lkpsRev }} Perlu Revisi
                                        </span>
                                    @elseif ($lkpsUp > 0 && $lkpsApp === $lkpsUp)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            ✓ Valid
                                        </span>
                                    @elseif ($lkpsUp > 0)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                            {{ $lkpsUp }}/{{ $lkpsTot }} Terisi
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($lkpsPending > 0)
                                        <a href="{{ route('perti.prodis.modul', [$prodi->id, $module['module_id'], 'tab' => 'lkps']) }}" class="text-xs font-extrabold text-amber-700 hover:text-amber-800 underline">
                                            Validasi LKPS →
                                        </a>
                                    @elseif ($lkpsRev > 0)
                                        <a href="{{ route('perti.prodis.modul', [$prodi->id, $module['module_id'], 'tab' => 'lkps']) }}" class="text-xs font-extrabold text-rose-600 hover:text-rose-700 underline">
                                            Lihat Revisi LKPS →
                                        </a>
                                    @else
                                        <a href="{{ route('perti.prodis.modul', [$prodi->id, $module['module_id'], 'tab' => 'lkps']) }}" class="text-xs font-semibold text-[#B34728] hover:text-[#96371B]">
                                            Lihat LKPS →
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-xs text-slate-400">Tidak ada kriteria Tabel Kinerja LKPS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const labels = @json($moduleLabels);
            const ledPercents = @json($moduleLedPercents);
            const lkpsPercents = @json($moduleLkpsPercents);
            const ledCounts = @json($moduleLedCounts);
            const lkpsCounts = @json($moduleLkpsCounts);
            const overall = @json($progress);

            new Chart(document.getElementById('pertiModulesBar'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Dokumen LED (%)',
                            data: ledPercents,
                            backgroundColor: '#1B2632',
                            borderRadius: 6,
                        },
                        {
                            label: 'Tabel LKPS (%)',
                            data: lkpsPercents,
                            backgroundColor: '#A35139',
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                afterLabel: (ctx) => ctx.datasetIndex === 0 ? ledCounts[ctx.dataIndex] : lkpsCounts[ctx.dataIndex],
                            },
                        },
                    },
                    scales: {
                        y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                    },
                },
            });

            new Chart(document.getElementById('pertiOverallDoughnut'), {
                type: 'doughnut',
                data: {
                    labels: ['LED Terunggah', 'LKPS Terisi', 'Belum Terpenuhi'],
                    datasets: [{
                        data: [
                            overall.led_uploaded || 0,
                            overall.lkps_uploaded || 0,
                            Math.max(0, (overall.total || 0) - (overall.uploaded || 0))
                        ],
                        backgroundColor: ['#1B2632', '#A35139', '#EBE5D8'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: { legend: { position: 'bottom' } },
                },
            });
        });
    </script>
</x-app-layout>
