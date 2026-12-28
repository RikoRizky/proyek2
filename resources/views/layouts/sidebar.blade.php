@php
    use App\Enums\UserRole;
    use App\Models\Module;
    $role = auth()->user()->role;

    $navLink = function (bool $active) {
        return $active
            ? 'bg-[#B34728] text-white shadow-md shadow-[#B34728]/30 font-semibold'
            : 'text-[#D5CCBC] hover:bg-[#223142] hover:text-white';
    };

    $subNavLink = function (bool $active) {
        return $active
            ? 'bg-[#B34728] text-white ring-1 ring-[#F59E0B]/40 font-semibold'
            : 'text-[#D5CCBC]/85 hover:bg-[#223142] hover:text-white';
    };

    $hasAccreditationWorkspace = in_array($role, [UserRole::Prodi, UserRole::Perti], true);

    $ledModules = $hasAccreditationWorkspace
        ? Module::query()
            ->whereHas('requirements', fn ($query) => $query->whereNotIn('input_type', ['table', 'matrix', 'hybrid']))
            ->with(['requirements' => fn ($query) => $query
                ->whereNotIn('input_type', ['table', 'matrix', 'hybrid'])
                ->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
        : collect();

    $lkpsModules = $hasAccreditationWorkspace
        ? Module::query()
            ->whereHas('requirements', fn ($query) => $query->whereIn('input_type', ['table', 'matrix', 'hybrid']))
            ->orderBy('sort_order')
            ->get()
        : collect();

    $submissionModuleActive = request()->routeIs('unit.submissions.module');
    $ledMenuActive = $submissionModuleActive && request()->query('tab') !== 'lkps';
    $lkpsMenuActive = ($submissionModuleActive && request()->query('tab') === 'lkps') || request()->routeIs('unit.lkps.bulk_import');
    $currentLedModule = $submissionModuleActive ? request()->route('module') : null;
    $introModules = $ledModules->filter(fn ($module) => in_array($module->name, ['I. Pendahuluan', 'BAB I: Pendahuluan'], true));
    $reportModules = $ledModules->reject(fn ($module) => $introModules->contains('id', $module->id));
    $criterionModules = $reportModules->filter(fn ($module) => $module->ledCriterionPrefix() !== null);
    $otherReportModules = $reportModules->reject(fn ($module) => $criterionModules->contains('id', $module->id));
    $firstCriterionOrder = $criterionModules->min('sort_order') ?? PHP_INT_MAX;
    $leadingReportModules = $otherReportModules->filter(fn ($module) => $module->sort_order < $firstCriterionOrder);
    $trailingReportModules = $otherReportModules->reject(fn ($module) => $module->sort_order < $firstCriterionOrder);

    $pertiProdis = $role === UserRole::Perti
        ? \App\Models\Prodi::query()
            ->where('perti_id', auth()->user()->pertiProfile?->id)
            ->with('user')
            ->orderBy('id')
            ->get()
        : collect();

    $pertiProgressActive = request()->routeIs('perti.prodis.progress') || request()->routeIs('perti.prodis.modul');
    $activeProdiId = request()->route('prodi');
    $currentPertiModule = $pertiProgressActive && request()->routeIs('perti.prodis.modul')
        ? request()->route('module')
        : null;
    $currentPertiModuleId = $currentPertiModule instanceof Module
        ? $currentPertiModule->id
        : $currentPertiModule;
    $pertiLedMenuActive = $currentPertiModule && request()->query('tab') !== 'lkps';
    $pertiLkpsMenuActive = $currentPertiModule && request()->query('tab') === 'lkps';
    $pertiIntroModules = $ledModules->filter(fn ($module) => in_array($module->name, ['I. Pendahuluan', 'BAB I: Pendahuluan'], true));
    $pertiReportModules = $ledModules->reject(fn ($module) => $pertiIntroModules->contains('id', $module->id));
    $pertiCriterionModules = $pertiReportModules->filter(fn ($module) => $module->ledCriterionPrefix() !== null);
    $pertiOtherReportModules = $pertiReportModules->reject(fn ($module) => $pertiCriterionModules->contains('id', $module->id));
    $pertiFirstCriterionOrder = $pertiCriterionModules->min('sort_order') ?? PHP_INT_MAX;
    $pertiLeadingReportModules = $pertiOtherReportModules->filter(fn ($module) => $module->sort_order < $pertiFirstCriterionOrder);
    $pertiTrailingReportModules = $pertiOtherReportModules->reject(fn ($module) => $module->sort_order < $pertiFirstCriterionOrder);
@endphp

{{-- Mobile top bar (in document flow) --}}
<header class="sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/90 px-4 shadow-sm backdrop-blur-md lg:hidden">
    <button type="button" @click="sidebarOpen = true" class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm" aria-label="Buka menu">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
    </button>
    <span class="truncate text-sm font-semibold text-slate-800">{{ config('app.name', 'SILADATA') }}</span>
    <a href="{{ route('profile.edit') }}">
        <img src="{{ auth()->user()->profile_photo_url }}" alt="Profile" class="h-9 w-9 shrink-0 rounded-xl shadow-md ring-2 ring-white object-cover bg-slate-200">
    </a>
</header>

{{-- Mobile backdrop --}}
<div
    x-show="sidebarOpen"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
    style="display: none;"
    @click="sidebarOpen = false"
></div>

{{-- Sidebar: fixed on all breakpoints; main area uses lg:pl-64 --}}
<style>
@media (min-width: 1024px) {
    #siladata-sidebar {
        width: 16rem;
        transform: translateX(0) !important;
    }
    #siladata-sidebar.sidebar-mini {
        width: 4.5rem !important;
        transform: translateX(0) !important;
    }
    #siladata-gutter {
        width: 16rem;
    }
    #siladata-gutter.sidebar-gutter-mini {
        width: 4.5rem !important;
    }
    #siladata-sidebar.sidebar-mini nav p.uppercase,
    #siladata-sidebar.sidebar-mini nav [x-show],
    #siladata-sidebar.sidebar-mini nav svg[class*="rotate-180"],
    #siladata-sidebar.sidebar-mini .sidebar-hide-mini {
        display: none !important;
    }
    #siladata-sidebar.sidebar-mini nav a,
    #siladata-sidebar.sidebar-mini nav button {
        font-size: 0 !important;
        line-height: 0 !important;
        gap: 0 !important;
        justify-content: center !important;
        padding-left: 0.5rem !important;
        padding-right: 0.5rem !important;
    }
    #siladata-sidebar.sidebar-mini .sidebar-profile-card {
        justify-content: center !important;
        padding: 0.375rem !important;
    }
    #siladata-sidebar.sidebar-mini .sidebar-profile-link {
        justify-content: center !important;
        padding: 0 !important;
    }
}
</style>
<aside
    id="siladata-sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-[min(18rem,88vw)] flex-col border-r border-[#223142] bg-gradient-to-b from-[#141E28] via-[#1B2836] to-[#141E28] text-slate-100 shadow-2xl transition-all duration-300 ease-out lg:z-40 lg:w-64 lg:max-w-none lg:translate-x-0 lg:shadow-xl"
    :class="(sidebarOpen ? 'translate-x-0 ' : '-translate-x-full ') + (sidebarCollapsed ? 'sidebar-mini' : '')"
>
    <div class="flex h-16 items-center justify-between gap-2 border-b border-white/10" :class="sidebarCollapsed ? 'lg:px-2 lg:justify-center px-4' : 'px-4'">
        <div class="flex min-w-0 items-center gap-3" :class="sidebarCollapsed ? 'lg:hidden' : ''">
            <a href="{{ route('dashboard') }}" class="shrink-0" @click="sidebarOpen = false">
                <img
                    class="h-9 w-9 shrink-0 rounded-xl shadow-lg shadow-black/25 object-cover ring-1 ring-white/15"
                    src="{{ asset('images/logo.jpeg') }}?v={{ file_exists(public_path('images/logo.jpeg')) ? filemtime(public_path('images/logo.jpeg')) : time() }}"
                    alt="SILADATA"
                />
            </a>
            <a href="{{ route('dashboard') }}" class="min-w-0 leading-tight sidebar-hide-mini" @click="sidebarOpen = false">
                <span class="block truncate text-sm font-bold tracking-tight text-white">SILADATA</span>
                <span class="block truncate text-[11px] font-medium text-[#D5CCBC]">Sistem Layanan Dokumen Akreditasi</span>
            </a>
        </div>
        <button type="button"
            @click="toggleDesktopSidebar()"
            class="hidden lg:flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#D5CCBC] hover:bg-white/10 hover:text-white transition"
            :title="sidebarCollapsed ? 'Perbesar Sidebar' : 'Perkecil Sidebar'"
            :aria-label="sidebarCollapsed ? 'Perbesar Sidebar' : 'Perkecil Sidebar'">
            <svg class="h-4 w-4 transition-transform duration-300" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
        </button>
    </div>

    <nav id="siladata-sidebar-nav" @click="if (sidebarCollapsed && $event.target.closest('button')) { toggleDesktopSidebar(); }" class="flex-1 space-y-6 overflow-y-auto px-3 py-5 text-sm">
        
        {{-- SECTION: UTAMA --}}
        <div class="space-y-1">
            <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Utama</p>
            <a href="{{ route('dashboard') }}" @click="sidebarOpen = false"
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('dashboard')) }}">
                <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                Ringkasan
            </a>

            @if ($role === UserRole::Admin)
                <a href="{{ route('admin.home') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.home')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/></svg>
                    Panel admin
                </a>
            @endif
        </div>

        @if ($role === UserRole::Admin)
            {{-- SECTION: MANAJEMEN --}}
            <div class="space-y-1">
                <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Manajemen</p>
                <a href="{{ route('admin.users.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.users.*') || request()->routeIs('admin.pertis.*') || request()->routeIs('admin.prodis.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                    Kelola Akun
                </a>
                <a href="{{ route('admin.modules.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.modules.*') || request()->routeIs('admin.modules.requirements.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.051.2-2.966.55M12 6.042A8.967 8.967 0 0118 3.75c1.052 0 2.051.2 2.966.55M12 6.042v8.458m0 0a8.967 8.967 0 01-6 3.292m6-3.292a8.967 8.967 0 006 3.292"/></svg>
                    Modul &amp; syarat
                </a>
            </div>

            {{-- SECTION: AKTIVITAS --}}
            <div class="space-y-1">
                <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Aktivitas</p>
                <a href="{{ route('admin.submissions.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.submissions.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                    Semua Dokumen &amp; LKPS
                </a>
                <a href="{{ route('admin.transactions.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.transactions.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                    </svg>
                    Riwayat Transaksi
                </a>
                <a href="{{ route('admin.discussions.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.discussions.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/>
                    </svg>
                    Diskusi masuk
                </a>
                <a href="{{ route('admin.broadcast.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.broadcast.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    Kirim Notifikasi
                </a>
            </div>

            {{-- SECTION: ANALITIK & LAPORAN --}}
            <div class="space-y-1">
                <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Analitik &amp; Laporan</p>
                <a href="{{ route('admin.analytics') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.analytics')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                    Grafik progress
                </a>
                <a href="{{ route('admin.reports.pdf') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('admin.reports.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                    Export PDF
                </a>
            </div>
        @endif

        @if ($role === UserRole::Perti)
            {{-- SECTION: MANAJEMEN --}}
            <div class="space-y-1 mt-6">
                <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Manajemen</p>
                <a href="{{ route('perti.prodis.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('perti.prodis.index') || request()->routeIs('perti.prodis.create') || request()->routeIs('perti.prodis.edit')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a6 6 0 0 0-3.44-5.22m0 0A5.5 5.5 0 0 0 10 4.5a5.5 5.5 0 0 0-4.56 9m10.12 0a5.9 5.9 0 0 1-.77-1.74M15 11.25a3.3 3.3 0 1 1-6.59 0 3.3 3.3 0 0 1 6.59 0ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    Kelola program studi
                </a>
            </div>

            {{-- SECTION: DAFTAR PRODI --}}
            <div class="space-y-1 mt-6">
                <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Program Studi</p>
                <a href="{{ route('perti.search') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('perti.search')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    Pencarian Dokumen &amp; LKPS
                </a>
                <a href="{{ route('perti.archives.index') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('perti.archives.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                    </svg>
                    Arsip &amp; Dokumen Tambahan
                </a>
                @foreach ($pertiProdis as $pertiProdi)
                    @php
                        $isThisProdi = ($activeProdiId !== null && (string)$activeProdiId === (string)$pertiProdi->id);
                    @endphp
                    <div x-data="{ prodiOpen: (function(){ const k='sb_perti_prodi_{{ $pertiProdi->id }}'; const init={{ $isThisProdi ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                        <button type="button"
                                @click="prodiOpen = !prodiOpen; try{localStorage.setItem('sb_perti_prodi_{{ $pertiProdi->id }}', prodiOpen ? '1' : '0');}catch(e){}"
                                class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition
                                    {{ $isThisProdi ? 'bg-white/10 text-white shadow-inner ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                            </svg>
                            <span class="flex-1 truncate text-left text-sm">{{ $pertiProdi->name }}</span>
                            <svg class="h-4 w-4 shrink-0 transition-transform" :class="prodiOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>

                        <div x-show="prodiOpen" x-cloak class="mt-1 space-y-0.5 pl-3">
                            {{-- Link overview prodi --}}
                            <a href="{{ route('perti.prodis.progress', $pertiProdi->id) }}" @click="sidebarOpen = false"
                               class="block rounded-lg px-3 py-2 text-[13px] font-semibold transition {{ $subNavLink(request()->routeIs('perti.prodis.progress') && $isThisProdi) }}"
                               title="Semua Kriteria">
                                Overview semua kriteria
                            </a>

                            <div x-data="{ ledOpen: (function(){ const k='sb_perti_led_{{ $pertiProdi->id }}'; const init={{ $isThisProdi && $pertiLedMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                                <button type="button" @click="ledOpen = !ledOpen; try{localStorage.setItem('sb_perti_led_{{ $pertiProdi->id }}', ledOpen ? '1' : '0');}catch(e){}" :aria-expanded="ledOpen.toString()"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-[13px] font-semibold transition {{ $isThisProdi && $pertiLedMenuActive ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                    <span class="flex-1 text-left">LED</span>
                                    <svg class="h-3.5 w-3.5 transition-transform" :class="ledOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </button>

                                <div x-show="ledOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                    <div x-data="{ chapterOpen: (function(){ const k='sb_perti_bab1_{{ $pertiProdi->id }}'; const init={{ $isThisProdi && $pertiIntroModules->contains(fn ($module) => (string) $module->id === (string) $currentPertiModuleId) && $pertiLedMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                                        <button type="button" @click="chapterOpen = !chapterOpen; try{localStorage.setItem('sb_perti_bab1_{{ $pertiProdi->id }}', chapterOpen ? '1' : '0');}catch(e){}" :aria-expanded="chapterOpen.toString()"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-bold text-slate-300 transition hover:bg-white/5 hover:text-white">
                                            <span class="flex-1">BAB I <span class="font-medium text-slate-400">· Pendahuluan</span></span>
                                            <svg class="h-3.5 w-3.5 transition-transform" :class="chapterOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                        </button>
                                        <div x-show="chapterOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                            @foreach ($pertiIntroModules as $uploadModule)
                                                @php $moduleActive = $isThisProdi && (string) $currentPertiModuleId === (string) $uploadModule->id && $pertiLedMenuActive; @endphp
                                                <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                                   class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                                   title="{{ $uploadModule->ledLabel() }}">
                                                    <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                                </a>
                                                @if ($moduleActive)
                                                    <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                                        @foreach ($uploadModule->requirements as $requirement)
                                                            <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}#req-{{ $requirement->id }}" @click="sidebarOpen = false"
                                                               class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                                               title="{{ $requirement->title }}">
                                                                <span class="line-clamp-2">{{ $requirement->title }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>

                                    <div x-data="{ chapterOpen: (function(){ const k='sb_perti_bab2_{{ $pertiProdi->id }}'; const init={{ $isThisProdi && $pertiReportModules->contains(fn ($module) => (string) $module->id === (string) $currentPertiModuleId) && $pertiLedMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                                        <button type="button" @click="chapterOpen = !chapterOpen; try{localStorage.setItem('sb_perti_bab2_{{ $pertiProdi->id }}', chapterOpen ? '1' : '0');}catch(e){}" :aria-expanded="chapterOpen.toString()"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-bold text-slate-300 transition hover:bg-white/5 hover:text-white">
                                            <span class="flex-1">BAB II <span class="font-medium text-slate-400">· Laporan Evaluasi Diri</span></span>
                                            <svg class="h-3.5 w-3.5 transition-transform" :class="chapterOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                        </button>
                                        <div x-show="chapterOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                            @foreach ($pertiLeadingReportModules as $uploadModule)
                                                @php $moduleActive = $isThisProdi && (string) $currentPertiModuleId === (string) $uploadModule->id && $pertiLedMenuActive; @endphp
                                                <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                                   class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                                   title="{{ $uploadModule->ledLabel() }}">
                                                    <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                                </a>
                                                @if ($moduleActive)
                                                    <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                                        @foreach ($uploadModule->requirements as $requirement)
                                                            <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}#req-{{ $requirement->id }}" @click="sidebarOpen = false"
                                                               class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                                               title="{{ $requirement->title }}">
                                                                <span class="line-clamp-2">{{ $requirement->title }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endforeach

                                            <div x-data="{ criteriaOpen: (function(){ const k='sb_perti_kriteria_{{ $pertiProdi->id }}'; const init={{ $isThisProdi && $pertiCriterionModules->contains(fn ($module) => (string) $module->id === (string) $currentPertiModuleId) && $pertiLedMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                                                <button type="button" @click="criteriaOpen = !criteriaOpen; try{localStorage.setItem('sb_perti_kriteria_{{ $pertiProdi->id }}', criteriaOpen ? '1' : '0');}catch(e){}" :aria-expanded="criteriaOpen.toString()"
                                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-[13px] font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">
                                                    <span class="flex-1">C. Kriteria</span>
                                                    <svg class="h-3.5 w-3.5 transition-transform" :class="criteriaOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                                </button>
                                                <div x-show="criteriaOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                                    @foreach ($pertiCriterionModules as $uploadModule)
                                                        @php $moduleActive = $isThisProdi && (string) $currentPertiModuleId === (string) $uploadModule->id && $pertiLedMenuActive; @endphp
                                                        <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                                           class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                                           title="{{ $uploadModule->ledLabel() }}">
                                                            <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                                        </a>
                                                        @if ($moduleActive)
                                                            <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                                                @foreach ($uploadModule->requirements as $requirement)
                                                                    <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}#req-{{ $requirement->id }}" @click="sidebarOpen = false"
                                                                       class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                                                       title="{{ $requirement->title }}">
                                                                        <span class="line-clamp-2">{{ $requirement->title }}</span>
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>

                                            @foreach ($pertiTrailingReportModules as $uploadModule)
                                                @php $moduleActive = $isThisProdi && (string) $currentPertiModuleId === (string) $uploadModule->id && $pertiLedMenuActive; @endphp
                                                <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                                   class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                                   title="{{ $uploadModule->ledLabel() }}">
                                                    <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                                </a>
                                                @if ($moduleActive)
                                                    <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                                        @foreach ($uploadModule->requirements as $requirement)
                                                            <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'led']) }}#req-{{ $requirement->id }}" @click="sidebarOpen = false"
                                                               class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                                               title="{{ $requirement->title }}">
                                                                <span class="line-clamp-2">{{ $requirement->title }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div x-data="{ lkpsOpen: (function(){ const k='sb_perti_lkps_{{ $pertiProdi->id }}'; const init={{ $isThisProdi && $pertiLkpsMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                                <button type="button" @click="lkpsOpen = !lkpsOpen; try{localStorage.setItem('sb_perti_lkps_{{ $pertiProdi->id }}', lkpsOpen ? '1' : '0');}catch(e){}" :aria-expanded="lkpsOpen.toString()"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-[13px] font-semibold transition {{ $isThisProdi && $pertiLkpsMenuActive ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                    <span class="flex-1 text-left">LKPS</span>
                                    <svg class="h-3.5 w-3.5 transition-transform" :class="lkpsOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </button>
                                <div x-show="lkpsOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                    @foreach ($lkpsModules as $uploadModule)
                                        @php
                                            $moduleActive = $isThisProdi
                                                && (string) $currentPertiModuleId === (string) $uploadModule->id
                                                && $pertiLkpsMenuActive;
                                        @endphp
                                        <a href="{{ route('perti.prodis.modul', [$pertiProdi->id, $uploadModule->id, 'tab' => 'lkps']) }}" @click="sidebarOpen = false"
                                           class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                           title="{{ $uploadModule->name }}">
                                            <span class="block truncate">{{ $uploadModule->shortLabel() }}</span>
                                            <span class="mt-0.5 block truncate text-[11px] opacity-70">{{ \Illuminate\Support\Str::after($uploadModule->name, ': ') ?: $uploadModule->name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- SECTION: LAPORAN --}}
            @if (auth()->user()->effective_package !== 'Starter')
                <div class="space-y-1 mt-6">
                    <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Laporan</p>
                    <a href="{{ route('perti.reports.pdf') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                        <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                        Export PDF
                    </a>
                </div>
            @endif
        @endif

        @if ($role === UserRole::Prodi)
            <p class="px-3 pt-5 pb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Unit kerja</p>

            <a href="{{ route('unit.search') }}" @click="sidebarOpen = false"
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('unit.search')) }}">
                <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                Pencarian LED &amp; LKPS
            </a>
            <a href="{{ route('unit.archives.index') }}" @click="sidebarOpen = false"
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('unit.archives.*')) }}">
                <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                </svg>
                Arsip &amp; Dokumen Tambahan
            </a>

            <div x-data="{ ledOpen: (function(){ const k='sb_unit_led'; const init={{ $ledMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                <button type="button"
                        @click="ledOpen = !ledOpen; try{localStorage.setItem('sb_unit_led', ledOpen ? '1' : '0');}catch(e){}"
                        :aria-expanded="ledOpen.toString()"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $ledMenuActive ? 'bg-white/10 text-white shadow-inner ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75v-2.25M7.5 7.5h9M7.5 10.5h5.25M7.5 4.5v9"/></svg>
                    <span class="flex-1 text-left">LED</span>
                    <svg class="h-4 w-4 shrink-0 transition-transform" :class="ledOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                </button>

                <div x-show="ledOpen" x-cloak class="mt-1 space-y-1 pl-2">
                    <div x-data="{ chapterOpen: (function(){ const k='sb_unit_bab1'; const init={{ $introModules->contains(fn ($module) => $currentLedModule?->is($module)) ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                        <button type="button" @click="chapterOpen = !chapterOpen; try{localStorage.setItem('sb_unit_bab1', chapterOpen ? '1' : '0');}catch(e){}" :aria-expanded="chapterOpen.toString()"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-bold text-slate-300 transition hover:bg-white/5 hover:text-white">
                            <span class="flex-1">BAB I <span class="font-medium text-slate-400">· Pendahuluan</span></span>
                            <svg class="h-3.5 w-3.5 transition-transform" :class="chapterOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="chapterOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                            @foreach ($introModules as $uploadModule)
                                @php
                                    $moduleActive = $currentLedModule?->is($uploadModule) && request()->query('tab') !== 'lkps';
                                @endphp
                                <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                   class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                   title="{{ $uploadModule->ledLabel() }}">
                                    <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                </a>
                                @if ($moduleActive)
                                    <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                        @foreach ($uploadModule->requirements as $requirement)
                                            <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}#req-{{ $requirement->id }}"
                                               @click="sidebarOpen = false"
                                               class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                               title="{{ $requirement->title }}">
                                                <span class="line-clamp-2">{{ $requirement->title }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div x-data="{ chapterOpen: (function(){ const k='sb_unit_bab2'; const init={{ $reportModules->contains(fn ($module) => $currentLedModule?->is($module)) ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                        <button type="button" @click="chapterOpen = !chapterOpen; try{localStorage.setItem('sb_unit_bab2', chapterOpen ? '1' : '0');}catch(e){}" :aria-expanded="chapterOpen.toString()"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-bold text-slate-300 transition hover:bg-white/5 hover:text-white">
                            <span class="flex-1">BAB II <span class="font-medium text-slate-400">· Laporan Evaluasi Diri</span></span>
                            <svg class="h-3.5 w-3.5 transition-transform" :class="chapterOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <div x-show="chapterOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                            @foreach ($leadingReportModules as $uploadModule)
                                @php
                                    $moduleActive = $currentLedModule?->is($uploadModule) && request()->query('tab') !== 'lkps';
                                @endphp
                                <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                   class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                   title="{{ $uploadModule->ledLabel() }}">
                                    <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                </a>
                                @if ($moduleActive)
                                    <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                        @foreach ($uploadModule->requirements as $requirement)
                                            <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}#req-{{ $requirement->id }}"
                                               @click="sidebarOpen = false"
                                               class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                               title="{{ $requirement->title }}">
                                                <span class="line-clamp-2">{{ $requirement->title }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach

                            <div x-data="{ criteriaOpen: (function(){ const k='sb_unit_kriteria'; const init={{ $criterionModules->contains(fn ($module) => $currentLedModule?->is($module) && request()->query('tab') !== 'lkps') ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                                <button type="button" @click="criteriaOpen = !criteriaOpen; try{localStorage.setItem('sb_unit_kriteria', criteriaOpen ? '1' : '0');}catch(e){}" :aria-expanded="criteriaOpen.toString()"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-[13px] font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">
                                    <span class="flex-1">C. Kriteria</span>
                                    <svg class="h-3.5 w-3.5 transition-transform" :class="criteriaOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </button>

                                <div x-show="criteriaOpen" x-cloak class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                    @foreach ($criterionModules as $uploadModule)
                                        @php
                                            $moduleActive = $currentLedModule?->is($uploadModule) && request()->query('tab') !== 'lkps';
                                        @endphp
                                        <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                           class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                           title="{{ $uploadModule->ledLabel() }}">
                                            <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                        </a>
                                        @if ($moduleActive)
                                            <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                                @foreach ($uploadModule->requirements as $requirement)
                                                    <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}#req-{{ $requirement->id }}"
                                                       @click="sidebarOpen = false"
                                                       class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                                       title="{{ $requirement->title }}">
                                                        <span class="line-clamp-2">{{ $requirement->title }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            @foreach ($trailingReportModules as $uploadModule)
                                @php
                                    $moduleActive = $currentLedModule?->is($uploadModule) && request()->query('tab') !== 'lkps';
                                @endphp
                                <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}" @click="sidebarOpen = false"
                                   class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                                   title="{{ $uploadModule->ledLabel() }}">
                                    <span class="block truncate">{{ $uploadModule->ledLabel() }}</span>
                                </a>
                                @if ($moduleActive)
                                    <div class="ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                        @foreach ($uploadModule->requirements as $requirement)
                                            <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'led']) }}#req-{{ $requirement->id }}"
                                               @click="sidebarOpen = false"
                                               class="block rounded-md px-2.5 py-1.5 text-[11px] leading-snug text-slate-400 transition hover:bg-white/5 hover:text-white"
                                               title="{{ $requirement->title }}">
                                                <span class="line-clamp-2">{{ $requirement->title }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div x-data="{ lkpsOpen: (function(){ const k='sb_unit_lkps'; const init={{ $lkpsMenuActive ? 'true' : 'false' }}; if(init){ try{localStorage.setItem(k,'1');}catch(e){} return true; } try{return localStorage.getItem(k)==='1';}catch(e){return false;} })() }">
                <button type="button"
                        @click="lkpsOpen = !lkpsOpen; try{localStorage.setItem('sb_unit_lkps', lkpsOpen ? '1' : '0');}catch(e){}"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $lkpsMenuActive ? 'bg-white/10 text-white shadow-inner ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5m.75-9 3-3 2.148 2.148A12.061 12.061 0 0116.5 7.605"/></svg>
                    <span class="flex-1 text-left">LKPS</span>
                    <svg class="h-4 w-4 shrink-0 transition-transform" :class="lkpsOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                </button>

                <div x-show="lkpsOpen" x-cloak class="mt-1 space-y-0.5 pl-3">
                    <a href="{{ route('unit.lkps.bulk_import') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-2 rounded-lg px-3 py-2 text-[13px] font-semibold transition {{ $subNavLink(request()->routeIs('unit.lkps.bulk_import')) }}"
                       title="Import 1 File Excel untuk Semua Tabel LKPS">
                        <svg class="h-3.5 w-3.5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                        <span class="truncate">Import Massal (1 File)</span>
                    </a>
                    @foreach ($lkpsModules as $uploadModule)
                        @php
                            $moduleActive = request()->routeIs('unit.submissions.module')
                                && request()->route('module')?->is($uploadModule)
                                && request()->query('tab') === 'lkps';
                        @endphp
                        <a href="{{ route('unit.submissions.module', ['module' => $uploadModule, 'tab' => 'lkps']) }}" @click="sidebarOpen = false"
                           class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subNavLink($moduleActive) }}"
                           title="{{ $uploadModule->name }}">
                            <span class="block truncate">{{ $uploadModule->shortLabel() }}</span>
                            <span class="mt-0.5 block truncate text-[11px] opacity-70">{{ \Illuminate\Support\Str::after($uploadModule->name, ': ') ?: $uploadModule->name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            @if (auth()->user()->effective_package !== 'Starter')
                <p class="px-3 pt-5 pb-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#B8AE9C]/75">Laporan</p>
                <a href="{{ route('unit.reports.pdf') }}" @click="sidebarOpen = false"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $navLink(request()->routeIs('unit.reports.*')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                    Export PDF
                </a>
            @endif
        @endif
    </nav>

    <div class="mt-auto border-t border-white/10 p-3.5">
        <div class="sidebar-profile-card rounded-xl bg-white/[0.06] p-2.5 ring-1 ring-white/10 flex items-center justify-between gap-2">
            <a href="{{ route('profile.edit') }}" @click="sidebarOpen = false" class="sidebar-profile-link flex items-center gap-3 min-w-0 flex-1 rounded-lg p-0.5 transition hover:bg-white/5" title="{{ auth()->user()->name }}">
                <img src="{{ auth()->user()->profile_photo_url }}" alt="Profile" class="h-9 w-9 rounded-full object-cover shrink-0 bg-slate-800 ring-2 ring-[#F59E0B]/40">
                <div class="min-w-0 flex-1 sidebar-hide-mini">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                    <p class="mt-0.5 truncate text-[11px] font-semibold text-[#F59E0B]">{{ $role->label() }}</p>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0 sidebar-hide-mini">
                @csrf
                <button type="submit" class="flex h-8 w-8 items-center justify-center rounded-lg text-[#D5CCBC] transition-colors hover:bg-rose-500/20 hover:text-rose-200" title="Keluar">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
<script>
    (function () {
        const key = 'siladata_sidebar_scroll';
        const restore = () => {
            const nav = document.getElementById('siladata-sidebar-nav');
            if (!nav) return;
            try {
                const saved = parseInt(sessionStorage.getItem(key) || '0', 10);
                if (saved > 0) nav.scrollTop = saved;
            } catch (e) {}
        };
        document.addEventListener('DOMContentLoaded', () => {
            const nav = document.getElementById('siladata-sidebar-nav');
            if (!nav) return;
            restore();
            requestAnimationFrame(() => {
                restore();
                setTimeout(restore, 60);
            });
            nav.addEventListener('scroll', () => {
                try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (e) {}
            }, { passive: true });
            nav.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => {
                    try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (e) {}
                });
            });
            window.addEventListener('pagehide', () => {
                try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (e) {}
            });
        });
    })();
</script>

