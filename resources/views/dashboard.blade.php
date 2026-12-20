@php
    use App\Enums\UserRole;
    use App\Enums\SubmissionStatus;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#B34728]">Beranda</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#141E28] sm:text-3xl">Ringkasan</h1>
            <p class="mt-1 text-sm text-[#223142]/75">Monitoring kelengkapan Dokumen LED (PPEPP) &amp; Tabel Kinerja LKPS</p>
        </div>
    </x-slot>

    @if ($stats['role'] === UserRole::Admin)
        @php
            $summary = $progress['summary'];
            $pertiGrouped = collect($progress['units'])->groupBy('university_name');
            $pertiLabels = $pertiGrouped->keys()->all();
            $pertiLedPercents = $pertiGrouped->map(function ($group) {
                $tot = $group->sum('led_total');
                return $tot > 0 ? round(($group->sum('led_uploaded') / $tot) * 100, 1) : 0;
            })->values()->all();
            $pertiLkpsPercents = $pertiGrouped->map(function ($group) {
                $tot = $group->sum('lkps_total');
                return $tot > 0 ? round(($group->sum('lkps_uploaded') / $tot) * 100, 1) : 0;
            })->values()->all();
        @endphp

        {{-- Welcome Banner Admin --}}
        <div class="mb-6 relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#141E28] via-[#1C2A38] to-[#223142] p-5 sm:p-7 shadow-lg shadow-[#141E28]/15 text-white">
            <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[#F59E0B] text-xs font-bold uppercase tracking-widest">Administrator · SILADATA</p>
                    <h2 class="mt-1 text-xl font-extrabold sm:text-2xl text-white">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="mt-1 text-sm text-[#D5CCBC]">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Kelola Akun
                    </a>
                    <a href="{{ route('admin.submissions.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Semua Dokumen &amp; LKPS
                    </a>
                    <a href="{{ route('admin.analytics') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#B34728] px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#96371B]">
                        Grafik Progress →
                    </a>
                </div>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-[#F59E0B]/10 blur-2xl"></div>
        </div>

        <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Perguruan Tinggi -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#B34728] to-[#F59E0B]"></div>
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Perguruan Tinggi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F7F4EC] text-[#B34728]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5M4.5 21V10.5" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $stats['pertiCount'] }}</p>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Perguruan Tinggi terdaftar</p>
            </div>

            <!-- Program Studi -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-x-0 top-0 h-1 bg-[#223142]"></div>
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Program Studi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#141E28]/5 text-[#223142]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $stats['unitCount'] }}</p>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Total prodi di seluruh perti</p>
            </div>

            <!-- Rata-rata Progress -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-x-0 top-0 h-1 bg-[#F59E0B]"></div>
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Rata-rata Progress</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700 text-sm font-black">
                        %
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $summary['average_percent'] }}%</p>
                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#F7F4EC]">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#B34728] to-[#F59E0B] transition-all duration-500" style="width: {{ $summary['average_percent'] }}%"></div>
                </div>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Rata-rata kelengkapan nasional</p>
            </div>

            <!-- Prodi Lengkap -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Prodi Lengkap</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $summary['complete_count'] }}</p>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Prodi progress 100%</p>
            </div>
        </div>

        <div class="mb-8 grid gap-6 lg:grid-cols-2">
            <x-chart-card title="Progress per Perguruan Tinggi" subtitle="Rata-rata kelengkapan Dokumen LED & Tabel LKPS per perguruan tinggi" canvas-id="dashAdminBar" height="280px" />
            <div class="ui-card flex flex-col justify-center p-6 sm:p-8">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#A35139]">Analitik</p>
                <h2 class="mt-2 text-xl font-bold text-slate-900">Perbandingan antar prodi</h2>
                <p class="mt-2 text-sm text-slate-600">Lihat grafik lengkap, breakdown per kriteria, dan status kelengkapan setiap program studi.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('admin.analytics') }}" class="ui-btn-primary text-sm">Buka grafik lengkap</a>
                    <a href="{{ route('home') }}" class="ui-btn-secondary text-sm">Dashboard publik</a>
                </div>
            </div>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="ui-section-header">
                <h2 class="text-lg font-bold text-slate-900">Modul akreditasi</h2>
                <a href="{{ route('admin.modules.index') }}" class="text-sm font-semibold text-[#A35139] hover:text-[#8A412C]">Kelola modul →</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($stats['modules'] as $module)
                    @php
                        $lkpsReqCount = (int) ($module->lkps_requirements_count ?? 0);
                        $ledReqCount = max(0, (int) $module->requirements_count - $lkpsReqCount);
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 transition hover:bg-[#EEE9DF]/30">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $module->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $ledReqCount }} Dokumen LED &middot; {{ $lkpsReqCount }} Tabel LKPS</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200/80">{{ $module->requirements_count }} syarat</span>
                    </li>
                @empty
                    <li class="ui-empty px-6 text-sm">Belum ada modul.</li>
                @endforelse
            </ul>
        </div>
        
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                new Chart(document.getElementById('dashAdminBar'), {
                    type: 'bar',
                    data: {
                        labels: @json($pertiLabels),
                        datasets: [
                            {
                                label: 'Dokumen LED (%)',
                                data: @json($pertiLedPercents),
                                backgroundColor: '#1B2632',
                                borderRadius: 6,
                            },
                            {
                                label: 'Tabel LKPS (%)',
                                data: @json($pertiLkpsPercents),
                                backgroundColor: '#A35139',
                                borderRadius: 6,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                        },
                    },
                });
            });
        </script>
    @elseif ($stats['role'] === UserRole::Perti)
        @php
            $summary = $progress['summary'];
            $units = $progress['units'];
            $unitLabels = collect($units)->pluck('name')->values()->all();
            $unitLedPercents = collect($units)->map(fn ($u) => ($u['led_total'] ?? 0) > 0 ? round((($u['led_uploaded'] ?? 0) / $u['led_total']) * 100, 1) : 0)->values()->all();
            $unitLkpsPercents = collect($units)->map(fn ($u) => ($u['lkps_total'] ?? 0) > 0 ? round((($u['lkps_uploaded'] ?? 0) / $u['lkps_total']) * 100, 1) : 0)->values()->all();
            $unitLedCounts = collect($units)->map(fn ($u) => ($u['led_uploaded'] ?? 0) . '/' . ($u['led_total'] ?? 0) . ' Dokumen LED')->values()->all();
            $unitLkpsCounts = collect($units)->map(fn ($u) => ($u['lkps_uploaded'] ?? 0) . '/' . ($u['lkps_total'] ?? 0) . ' Tabel LKPS')->values()->all();
        @endphp

        {{-- Welcome Banner Perti --}}
        <div class="mb-6 relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#141E28] via-[#1C2A38] to-[#223142] p-5 sm:p-7 shadow-lg shadow-[#141E28]/15 text-white">
            <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[#F59E0B] text-xs font-bold uppercase tracking-widest">Perguruan Tinggi · SILADATA</p>
                    <h2 class="mt-1 text-xl font-extrabold sm:text-2xl text-white">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="mt-1 text-sm text-[#D5CCBC]">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('perti.search') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Cari Dokumen &amp; LKPS
                    </a>
                    <a href="{{ route('perti.archives.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Arsip Tambahan
                    </a>
                    <a href="{{ route('perti.prodis.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#B34728] px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#96371B]">
                        Kelola Prodi →
                    </a>
                </div>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-[#F59E0B]/10 blur-2xl"></div>
        </div>

        @if (($stats['pendingValidationCount'] ?? 0) > 0)
            <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-[#F59E0B]/40 bg-gradient-to-r from-[#B34728] via-[#C6562E] to-[#D97706] p-5 text-white shadow-md shadow-[#B34728]/20 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/20 backdrop-blur-md">
                        <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold sm:text-lg">{{ $stats['pendingValidationCount'] }} Pengajuan Menunggu Validasi Anda</h2>
                        <p class="mt-0.5 text-xs text-white/90 sm:text-sm">Program studi telah mengunggah Dokumen LED atau mengisi Tabel LKPS baru. Pilih prodi di bawah untuk memeriksa.</p>
                    </div>
                </div>
                <a
                    href="#prodi-table"
                    onclick="event.preventDefault(); document.getElementById('prodi-table')?.scrollIntoView({ behavior: 'smooth', block: 'start' });"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-extrabold text-[#B34728] shadow-sm transition hover:bg-[#F7F4EC]"
                >
                    Periksa Pengajuan →
                </a>
            </div>
        @endif

        <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Program Studi -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Program Studi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5M4.5 21V10.5" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $stats['prodiCount'] }}</p>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Total prodi terdaftar</p>
            </div>

            <!-- Rata-rata Progress -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Rata-rata Progress</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#141E28]/5 text-[#223142] text-sm font-black">
                        %
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $summary['average_percent'] }}%</p>
                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#F7F4EC]">
                    <div class="h-full rounded-full bg-[#223142] transition-all duration-500" style="width: {{ $summary['average_percent'] }}%"></div>
                </div>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Rata-rata kelengkapan</p>
            </div>

            <!-- Prodi Lengkap -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#223142]/70">Prodi Lengkap</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F7F4EC] text-[#B34728]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight text-[#141E28]">{{ $summary['complete_count'] }}</p>
                <p class="mt-1.5 text-xs font-medium text-[#223142]/65">Prodi progress 100%</p>
            </div>

            <!-- Perlu Divalidasi (Klik untuk gulir ke Detail per program studi) -->
            <a
                href="#prodi-table"
                onclick="event.preventDefault(); document.getElementById('prodi-table')?.scrollIntoView({ behavior: 'smooth', block: 'start' });"
                class="block ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer
                    {{ $stats['pendingValidationCount'] > 0 ? 'ring-2 ring-amber-400/50 bg-amber-50/40' : '' }}"
                title="Klik untuk melihat daftar program studi di bawah"
            >
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $stats['pendingValidationCount'] > 0 ? 'text-amber-800' : 'text-[#223142]/70' }}">Perlu Divalidasi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl text-sm font-black
                        {{ $stats['pendingValidationCount'] > 0 ? 'bg-amber-100 text-amber-700' : 'bg-[#F7F4EC] text-[#223142]/60' }}">
                        {{ $stats['pendingValidationCount'] > 0 ? '!' : '✓' }}
                    </span>
                </div>
                <p class="mt-3 text-3xl font-black tracking-tight {{ $stats['pendingValidationCount'] > 0 ? 'text-amber-900' : 'text-[#141E28]' }}">{{ $stats['pendingValidationCount'] }}</p>
                <p class="mt-1.5 text-xs {{ $stats['pendingValidationCount'] > 0 ? 'font-semibold text-amber-800' : 'font-medium text-[#223142]/65' }}">
                    {{ $stats['pendingValidationCount'] > 0 ? 'Menunggu pemeriksaan Perti ↓' : 'Semua pengajuan telah divalidasi' }}
                </p>
            </a>
        </div>

        <div class="mb-8 grid gap-6 lg:grid-cols-2">
            <x-chart-card title="Perbandingan progress prodi" subtitle="Snapshot kelengkapan Dokumen LED & Tabel LKPS prodi Anda" canvas-id="dashPertiBar" height="280px" />
            <x-chart-card title="Status kelengkapan" subtitle="Distribusi prodi Anda berdasarkan progress" canvas-id="dashPertiStatusDoughnut" height="280px" />
        </div>

        <div id="prodi-table" class="mb-8 grid gap-6 lg:grid-cols-3 scroll-mt-6">
            <div class="lg:col-span-2 ui-card overflow-hidden">
                <div class="ui-section-header flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Detail per program studi</h2>
                    <span class="text-xs font-semibold text-slate-500">Total: {{ count($units) }} Program Studi</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>Program studi</th>
                                <th>Terpenuhi</th>
                                <th>Progress</th>
                                <th>Status Validasi</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($units as $unit)
                                @php
                                    $pendingVal = $unit['pending_validation'] ?? 0;
                                    $revisionVal = $unit['revision'] ?? 0;
                                    $approvedVal = $unit['approved'] ?? 0;
                                    $uploadedVal = $unit['uploaded'] ?? 0;
                                    $prodiTargetId = $unit['prodi_id'] ?? $unit['id'];
                                @endphp
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $unit['name'] }}</td>
                                    <td class="tabular-nums text-slate-600">
                                        <span class="font-semibold text-slate-800">{{ $unit['uploaded'] }}/{{ $unit['total'] }}</span>
                                        <span class="block text-xs text-slate-400">LED {{ $unit['led_uploaded'] ?? 0 }}/{{ $unit['led_total'] ?? 0 }} &middot; LKPS {{ $unit['lkps_uploaded'] ?? 0 }}/{{ $unit['lkps_total'] ?? 0 }}</span>
                                    </td>
                                    <td class="min-w-[10rem]">
                                        <div class="flex items-center gap-3">
                                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {{ $pendingVal > 0 ? 'bg-amber-500' : ($revisionVal > 0 ? 'bg-rose-500' : 'bg-emerald-500') }}" style="width: {{ $unit['percent'] }}%"></div>
                                            </div>
                                            <span class="w-10 text-right text-sm font-bold tabular-nums text-slate-700">{{ $unit['percent'] }}%</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($pendingVal > 0)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                {{ $pendingVal }} pending
                                            </span>
                                        @elseif ($revisionVal > 0)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-extrabold text-rose-700">
                                                <svg class="h-3 w-3 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                                                {{ $revisionVal }} perlu revisi
                                            </span>
                                        @elseif ($uploadedVal > 0 && $approvedVal === $uploadedVal)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                ✓ Selesai divalidasi
                                            </span>
                                        @elseif ($uploadedVal > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                                {{ $uploadedVal }}/{{ $unit['total'] }} terpenuhi
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @if ($prodiTargetId)
                                            @if ($pendingVal > 0)
                                                <a href="{{ route('perti.prodis.progress', $prodiTargetId) }}" class="inline-flex items-center gap-1 text-xs font-extrabold text-amber-700 hover:text-amber-800 underline">
                                                    Periksa Pengajuan →
                                                </a>
                                            @elseif ($revisionVal > 0)
                                                <a href="{{ route('perti.prodis.progress', $prodiTargetId) }}" class="inline-flex items-center gap-1 text-xs font-extrabold text-rose-600 hover:text-rose-700 underline">
                                                    Lihat Revisi →
                                                </a>
                                            @else
                                                <a href="{{ route('perti.prodis.progress', $prodiTargetId) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#B34728] hover:text-[#96371B]">
                                                    Lihat Detail →
                                                </a>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="ui-empty text-sm py-6">Belum ada program studi terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ui-card flex flex-col justify-center p-6 sm:p-8">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#A35139]">Manajemen</p>
                <h2 class="mt-2 text-xl font-bold text-slate-900">Kelola akun program studi</h2>
                <p class="mt-2 text-sm text-slate-600">Buat, edit, dan kelola akun program studi di bawah perguruan tinggi Anda.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('perti.prodis.index') }}" class="ui-btn-primary text-sm">Kelola program studi</a>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const labels = @json($unitLabels);
                const ledPercents = @json($unitLedPercents);
                const lkpsPercents = @json($unitLkpsPercents);
                const ledCounts = @json($unitLedCounts);
                const lkpsCounts = @json($unitLkpsCounts);
                const summary = @json($summary);

                new Chart(document.getElementById('dashPertiBar'), {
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
                                    afterLabel: (ctx) => {
                                        const i = ctx.dataIndex;
                                        return ctx.datasetIndex === 0 ? ledCounts[i] : lkpsCounts[i];
                                    },
                                },
                            },
                        },
                        scales: {
                            y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                            x: { ticks: { maxRotation: 45, minRotation: 0 } },
                        },
                    },
                });

                new Chart(document.getElementById('dashPertiStatusDoughnut'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Lengkap', 'Berjalan', 'Belum mulai'],
                        datasets: [{
                            data: [summary.complete_count, summary.in_progress_count, summary.empty_count],
                            backgroundColor: ['#10b981', '#B34728', '#D5CCBC'],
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
    @else
        @php
            $uploadedTotal = $stats['uploadedCount'] ?? ($stats['totalRequirements'] - $stats['notUploadedCount']);
            $moduleProgressById = collect($progress['modules'] ?? [])->keyBy('module_id');
            $ledChartModules = collect($progress['modules'] ?? [])->filter(fn ($m) => ($m['led_total'] ?? 0) > 0)->values();
            $lkpsChartModules = collect($progress['modules'] ?? [])->filter(fn ($m) => ($m['lkps_total'] ?? 0) > 0)->values();
            $unitLedLabels = $ledChartModules->pluck('short_label')->values()->all();
            $unitLedPercents = $ledChartModules->map(fn ($m) => ($m['led_total'] ?? 0) > 0 ? round((($m['led_uploaded'] ?? 0) / $m['led_total']) * 100) : 0)->values()->all();
            $unitLedCounts = $ledChartModules->map(fn ($m) => ($m['led_uploaded'] ?? 0) . '/' . ($m['led_total'] ?? 0) . ' Dokumen LED')->values()->all();
            $unitLkpsLabels = $lkpsChartModules->pluck('short_label')->values()->all();
            $unitLkpsPercents = $lkpsChartModules->map(fn ($m) => ($m['lkps_total'] ?? 0) > 0 ? round((($m['lkps_uploaded'] ?? 0) / $m['lkps_total']) * 100) : 0)->values()->all();
            $unitLkpsCounts = $lkpsChartModules->map(fn ($m) => ($m['lkps_uploaded'] ?? 0) . '/' . ($m['lkps_total'] ?? 0) . ' Tabel LKPS')->values()->all();
        @endphp

        {{-- Welcome Banner Prodi --}}
        <div class="mb-6 relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#141E28] via-[#1C2A38] to-[#223142] p-5 sm:p-7 shadow-lg shadow-[#141E28]/15 text-white">
            <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[#F59E0B] text-xs font-bold uppercase tracking-widest">Program Studi · SILADATA</p>
                    <h2 class="mt-1 text-xl font-extrabold sm:text-2xl text-white">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="mt-1 text-sm text-[#D5CCBC]">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('unit.search') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Cari Dokumen &amp; LKPS
                    </a>
                    <a href="{{ route('unit.archives.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                        Arsip Tambahan
                    </a>
                    @if (auth()->user()->effective_package !== 'Starter')
                        <a href="{{ route('unit.reports.pdf') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#B34728] px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#96371B]">
                            Laporan PDF →
                        </a>
                    @endif
                </div>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-[#F59E0B]/10 blur-2xl"></div>
        </div>

        <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Progress Keseluruhan -->
            <div class="ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $stats['revisionCount'] > 0 ? 'ring-2 ring-amber-500/40 bg-amber-50/40' : '' }}">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider {{ $stats['revisionCount'] > 0 ? 'text-amber-800' : 'text-slate-500' }}">Progress Keseluruhan</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $stats['revisionCount'] > 0 ? 'bg-amber-100 text-amber-700 font-black' : 'bg-emerald-50 text-emerald-600 font-extrabold' }} text-xs">
                        {{ $stats['revisionCount'] > 0 ? '!' : '%' }}
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold tracking-tight {{ $stats['revisionCount'] > 0 ? 'text-amber-900' : 'text-slate-900' }}">{{ $stats['progressPercent'] }}%</p>
                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full transition-all duration-500 {{ $stats['revisionCount'] > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}" style="width: {{ $stats['progressPercent'] }}%"></div>
                </div>
                @if ($stats['revisionCount'] > 0)
                    <p class="mt-2 text-xs font-bold text-amber-800 flex items-center gap-1">
                        <svg class="h-3.5 w-3.5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                        </svg>
                        <span>{{ $uploadedTotal }} dari {{ $stats['totalRequirements'] }} ({{ $stats['revisionCount'] }} perlu revisi)</span>
                    </p>
                @else
                    <p class="mt-2 text-xs font-medium text-slate-500">{{ $uploadedTotal }} dari {{ $stats['totalRequirements'] }} persyaratan</p>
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
                <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">{{ $uploadedTotal }}</p>
                <p class="mt-4 text-xs font-medium text-slate-500">LED: <strong class="text-slate-700">{{ $stats['ledUploaded'] ?? 0 }}/{{ $stats['ledTotal'] ?? 0 }}</strong> &middot; LKPS: <strong class="text-slate-700">{{ $stats['lkpsUploaded'] ?? 0 }}/{{ $stats['lkpsTotal'] ?? 0 }}</strong></p>
            </div>

            <!-- Perlu Revisi (Klik untuk gulir ke Kriteria akreditasi) -->
            <a
                href="#kriteria-akreditasi"
                onclick="event.preventDefault(); document.getElementById('kriteria-akreditasi')?.scrollIntoView({ behavior: 'smooth', block: 'start' });"
                class="block ui-card relative overflow-hidden p-5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg cursor-pointer {{ $stats['revisionCount'] > 0 ? 'ring-2 ring-rose-500/20 bg-rose-50/30' : '' }}"
                title="Klik untuk melihat kriteria yang perlu revisi di bawah"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider {{ $stats['revisionCount'] > 0 ? 'text-rose-600' : 'text-slate-500' }}">Perlu Revisi</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $stats['revisionCount'] > 0 ? 'bg-rose-100 text-rose-600' : 'bg-slate-100 text-slate-400' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold tracking-tight {{ $stats['revisionCount'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $stats['revisionCount'] }}</p>
                <p class="mt-4 text-xs {{ $stats['revisionCount'] > 0 ? 'font-semibold text-rose-600' : 'font-medium text-slate-500' }}">
                    {{ $stats['revisionCount'] > 0 ? 'LED / Tabel LKPS perlu perbaikan ↓' : 'Tidak ada catatan revisi' }}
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
                <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">{{ $stats['notUploadedCount'] }}</p>
                <p class="mt-4 text-xs font-medium text-slate-500">Dari {{ $stats['totalRequirements'] }} syarat (LED &amp; LKPS)</p>
            </div>
        </div>

        <div class="mb-8 grid gap-6 lg:grid-cols-2">
            <x-chart-card title="Progress Dokumen LED per kriteria" subtitle="Persentase kelengkapan Dokumen Evaluasi Diri (LED)" canvas-id="dashUnitLedBar" height="260px" />
            <x-chart-card title="Progress Tabel LKPS per kriteria" subtitle="Persentase pengisian Tabel Kinerja LKPS" canvas-id="dashUnitLkpsBar" height="260px" />
        </div>

        @php
            $ledUnitModules = collect($stats['modules'])->filter(fn ($mod) => ((int) ($moduleProgressById->get($mod->id, [])['led_total'] ?? 0)) > 0)->values();
            $lkpsUnitModules = collect($stats['modules'])->filter(fn ($mod) => ((int) ($moduleProgressById->get($mod->id, [])['lkps_total'] ?? 0)) > 0)->values();
        @endphp

        <div id="kriteria-akreditasi" class="mb-4 flex items-end justify-between gap-4 scroll-mt-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Kriteria akreditasi</h2>
                <p class="mt-1 text-sm text-slate-600">Dikelompokkan berdasarkan Dokumen LED dan Tabel Kinerja LKPS agar mudah dikelola.</p>
            </div>
            @if (auth()->user()->effective_package !== 'Starter')
                <a href="{{ route('unit.reports.pdf') }}" class="ui-btn-secondary shrink-0 text-sm">Laporan PDF</a>
            @endif
        </div>

        {{-- Bagian 1: Kriteria Akreditasi - Dokumen LED --}}
        <div class="mb-8">
            <div class="mb-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="rounded-md bg-[#1B2632] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LED</span>
                    <h3 class="text-sm font-bold text-[#141E28]">Dokumen Evaluasi Diri (LED)</h3>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $stats['ledUploaded'] ?? 0 }}/{{ $stats['ledTotal'] ?? 0 }} terunggah</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($ledUnitModules as $module)
                    @php
                        $mStat = $moduleProgressById->get($module->id, []);
                        $ledUp = (int) ($mStat['led_uploaded'] ?? 0);
                        $ledTot = (int) ($mStat['led_total'] ?? 0);
                        $ledRev = (int) ($mStat['led_revision'] ?? 0);
                        $ledApp = (int) ($mStat['led_approved'] ?? 0);
                        $ledPend = (int) ($mStat['led_pending_validation'] ?? 0);
                        $ledPct = $ledTot > 0 ? (int) round(($ledUp / $ledTot) * 100) : 0;
                        $hasLedRev = $ledRev > 0;
                        $isAllLedApp = $ledApp === $ledTot && $ledTot > 0;
                    @endphp
                    <a href="{{ route('unit.submissions.module', ['module' => $module, 'tab' => 'led']) }}" class="ui-card group overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-md {{ $hasLedRev ? 'ring-2 ring-rose-500/30 border-rose-200 bg-rose-50/15 hover:shadow-rose-500/10' : 'hover:border-[#1B2632]/40' }}">
                        <div class="border-b px-5 py-4 {{ $hasLedRev ? 'border-rose-100 bg-gradient-to-r from-rose-50 via-rose-50/60 to-white' : 'border-slate-200/70 bg-gradient-to-r from-slate-50 to-white' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded bg-[#1B2632] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LED</span>
                                @if ($hasLedRev)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                        {{ $ledRev }} Perlu Revisi
                                    </span>
                                @elseif ($isAllLedApp)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                        ✓ Sesuai
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2 line-clamp-2 text-base font-bold text-[#141E28] {{ $hasLedRev ? 'group-hover:text-rose-700' : 'group-hover:text-[#1B2632]' }}">{{ $module->ledLabel() }}</h3>
                        </div>
                        <div class="px-5 py-4">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-semibold text-[#223142]">{{ $ledUp }}/{{ $ledTot }} dokumen</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $hasLedRev ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-[#141E28]' }}">{{ $ledPct }}%</span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full transition-all duration-500 {{ $hasLedRev ? 'bg-rose-500' : ($isAllLedApp ? 'bg-emerald-500' : 'bg-[#1B2632]') }}" style="width: {{ $ledPct }}%"></div>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                                @if ($ledPend > 0)
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-800">{{ $ledPend }} menunggu validasi</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600">{{ $module->shortLabel() }}</span>
                                @endif
                            </div>
                            @if ($hasLedRev)
                                <div class="mt-4 flex items-center justify-between text-xs font-bold text-rose-600 group-hover:text-rose-700">
                                    <span>Perbaiki revisi LED →</span>
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 font-extrabold text-rose-700">{{ $ledRev }} revisi</span>
                                </div>
                            @else
                                <p class="mt-4 text-sm font-semibold text-[#1B2632] group-hover:text-[#A35139]">Kelola Dokumen LED →</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Bagian 2: Kriteria Akreditasi - Tabel Kinerja LKPS --}}
        <div class="mb-8">
            <div class="mb-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="rounded-md bg-[#A35139] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LKPS</span>
                    <h3 class="text-sm font-bold text-[#141E28]">Tabel Kinerja LKPS</h3>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $stats['lkpsUploaded'] ?? 0 }}/{{ $stats['lkpsTotal'] ?? 0 }} terisi</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($lkpsUnitModules as $module)
                    @php
                        $mStat = $moduleProgressById->get($module->id, []);
                        $lkpsUp = (int) ($mStat['lkps_uploaded'] ?? 0);
                        $lkpsTot = (int) ($mStat['lkps_total'] ?? 0);
                        $lkpsRev = (int) ($mStat['lkps_revision'] ?? 0);
                        $lkpsApp = (int) ($mStat['lkps_approved'] ?? 0);
                        $lkpsPend = (int) ($mStat['lkps_pending_validation'] ?? 0);
                        $lkpsPct = $lkpsTot > 0 ? (int) round(($lkpsUp / $lkpsTot) * 100) : 0;
                        $hasLkpsRev = $lkpsRev > 0;
                        $isAllLkpsApp = $lkpsApp === $lkpsTot && $lkpsTot > 0;
                    @endphp
                    <a href="{{ route('unit.submissions.module', ['module' => $module, 'tab' => 'lkps']) }}" class="ui-card group overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-md {{ $hasLkpsRev ? 'ring-2 ring-rose-500/30 border-rose-200 bg-rose-50/15 hover:shadow-rose-500/10' : 'hover:border-[#B34728]/40' }}">
                        <div class="border-b px-5 py-4 {{ $hasLkpsRev ? 'border-rose-100 bg-gradient-to-r from-rose-50 via-rose-50/60 to-white' : 'border-[#B8AE9C]/40 bg-gradient-to-r from-[#FBF9F4] to-white' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded bg-[#A35139] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LKPS</span>
                                @if ($hasLkpsRev)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                        {{ $lkpsRev }} Perlu Revisi
                                    </span>
                                @elseif ($isAllLkpsApp)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                        ✓ Sesuai
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2 line-clamp-2 text-base font-bold text-[#141E28] {{ $hasLkpsRev ? 'group-hover:text-rose-700' : 'group-hover:text-[#B34728]' }}">{{ $module->name }}</h3>
                        </div>
                        <div class="px-5 py-4">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-semibold text-[#223142]">{{ $lkpsUp }}/{{ $lkpsTot }} tabel</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $hasLkpsRev ? 'bg-rose-100 text-rose-800' : 'bg-[#F7F4EC] text-[#141E28]' }}">{{ $lkpsPct }}%</span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-[#F7F4EC]">
                                <div class="h-full rounded-full transition-all duration-500 {{ $hasLkpsRev ? 'bg-rose-500' : ($isAllLkpsApp ? 'bg-emerald-500' : 'bg-[#B34728]') }}" style="width: {{ $lkpsPct }}%"></div>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                                @if ($lkpsPend > 0)
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-800">{{ $lkpsPend }} menunggu validasi</span>
                                @else
                                    <span class="rounded-full bg-[#F7F4EC] px-2.5 py-0.5 font-medium text-[#A35139]">{{ $module->shortLabel() }}</span>
                                @endif
                            </div>
                            @if ($hasLkpsRev)
                                <div class="mt-4 flex items-center justify-between text-xs font-bold text-rose-600 group-hover:text-rose-700">
                                    <span>Perbaiki revisi LKPS →</span>
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 font-extrabold text-rose-700">{{ $lkpsRev }} revisi</span>
                                </div>
                            @else
                                <p class="mt-4 text-sm font-semibold text-[#B34728] group-hover:text-[#96371B]">Isi Tabel LKPS →</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const ledCounts = @json($unitLedCounts);
                const lkpsCounts = @json($unitLkpsCounts);

                new Chart(document.getElementById('dashUnitLedBar'), {
                    type: 'bar',
                    data: {
                        labels: @json($unitLedLabels),
                        datasets: [{
                            label: 'Dokumen LED (%)',
                            data: @json($unitLedPercents),
                            backgroundColor: '#1B2632',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    afterLabel: (ctx) => ledCounts[ctx.dataIndex] || '',
                                },
                            },
                        },
                        scales: {
                            y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                        },
                    },
                });

                new Chart(document.getElementById('dashUnitLkpsBar'), {
                    type: 'bar',
                    data: {
                        labels: @json($unitLkpsLabels),
                        datasets: [{
                            label: 'Tabel LKPS (%)',
                            data: @json($unitLkpsPercents),
                            backgroundColor: '#A35139',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    afterLabel: (ctx) => lkpsCounts[ctx.dataIndex] || '',
                                },
                            },
                        },
                        scales: {
                            y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                        },
                    },
                });
            });
        </script>
    @endif
</x-app-layout>
