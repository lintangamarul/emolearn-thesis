<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'EmoLearn — Platform Refleksi Pembelajaran Digital' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                },
            },
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
@php
    $user = auth()->user();
    $role = $user?->role ?? 'murid';
    $currentTab = request()->query('tab', '');
    $roleBadgeClass = match ($role) {
        'admin' => 'bg-slate-900 text-white',
        'guru' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
        default => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
    };
@endphp
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen overflow-x-hidden"
      x-data="{
          sidebarOpen: true,
          mobileDrawer: false,
          profileOpen: false
      }"
      @keydown.escape.window="mobileDrawer = false; profileOpen = false">

    <!-- Mobile Backdrop -->
    <div x-show="mobileDrawer" x-cloak
         x-transition.opacity
         @click="mobileDrawer = false"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

    <!-- Collapsible Left Sidebar (260px desktop, slide-over drawer mobile) -->
    <aside class="fixed inset-y-0 left-0 z-50 w-[260px] bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-out"
           :class="{
               'translate-x-0': mobileDrawer,
               '-translate-x-full': !mobileDrawer,
               'lg:translate-x-0': sidebarOpen,
               'lg:-translate-x-full': !sidebarOpen
           }">
        <!-- Sidebar Brand Header -->
        <div class="h-16 px-4 border-b border-slate-200 flex items-center justify-between shrink-0">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-600 text-white text-sm font-extrabold shadow-sm shadow-indigo-600/25">
                    EL
                </span>
                <div class="min-w-0">
                    <div class="font-extrabold text-base text-slate-900 leading-tight whitespace-nowrap">EmoLearn</div>
                    @if($role === 'murid')
                        <div class="text-[11px] font-medium text-emerald-700 whitespace-nowrap truncate leading-tight mt-0.5">
                            Ruang Belajar Siswa
                        </div>
                    @else
                        <div class="inline-flex items-center font-mono text-[10px] font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200/80 px-1.5 py-0.5 rounded whitespace-nowrap mt-0.5">
                            {{ $sidebarModelBadge ?? 'v1.0.0 · MTL-XAI' }}
                        </div>
                    @endif
                </div>
            </a>
            <button type="button" @click="mobileDrawer = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
                    aria-label="Tutup menu navigasi">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Role-Based Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-sm">
            @if($role === 'murid')
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">
                        Refleksi Belajar
                    </div>
                    <div class="space-y-1">
                        @php
                            $isMuridHome = (request()->routeIs('murid.dashboard') && $currentTab !== 'riwayat') || request()->routeIs('murid.form');
                            $isMuridHistory = request()->routeIs('murid.dashboard') && $currentTab === 'riwayat';
                        @endphp
                        <a href="{{ route('murid.dashboard', ['tab' => 'perlu-diisi']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isMuridHome ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span>Beranda Refleksi</span>
                        </a>
                        <a href="{{ route('murid.dashboard', ['tab' => 'riwayat']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isMuridHistory ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Riwayat Refleksiku</span>
                        </a>
                    </div>
                </div>
            @endif

            @if($role === 'guru')
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">
                        Analitik & Pembelajaran
                    </div>
                    <div class="space-y-1">
                        @php
                            $isGuruOverview = request()->routeIs('guru.dashboard') && in_array($currentTab, ['', 'ringkasan', 'peta-masalah'], true);
                            $isGuruSesi = (request()->routeIs('guru.dashboard') && $currentTab === 'sesi') || request()->routeIs('guru.sesi.show');
                            $isGuruImport = request()->routeIs('guru.import.*');
                            $isGuruXai = request()->routeIs('guru.dashboard') && $currentTab === 'bukti-xai';
                        @endphp
                        <a href="{{ route('guru.dashboard', ['tab' => 'ringkasan']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isGuruOverview ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 16a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zM14 13a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z" />
                            </svg>
                            <span>Dashboard Analitik</span>
                        </a>
                        <a href="{{ route('guru.dashboard', ['tab' => 'sesi']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isGuruSesi ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Sesi Refleksi</span>
                        </a>
                        <a href="{{ route('guru.import.form') }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isGuruImport ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>Impor CSV Google Forms</span>
                        </a>
                        <a href="{{ route('guru.dashboard', ['tab' => 'bukti-xai']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isGuruXai ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Daftar Respons & Bukti XAI</span>
                        </a>
                    </div>
                </div>
            @endif

            @if($role === 'admin')
                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">
                        Tata Kelola Riset
                    </div>
                    <div class="space-y-1">
                        @php
                            $isAdminOverview = request()->routeIs('admin.dashboard') && in_array($currentTab, ['', 'ringkasan'], true);
                            $isAdminQueue = request()->routeIs('admin.dashboard') && $currentTab === 'antrian';
                            $isAdminConfig = request()->routeIs('admin.dashboard') && $currentTab === 'konfigurasi';
                            $isAdminMaster = request()->routeIs('admin.dashboard') && $currentTab === 'master';
                        @endphp
                        <a href="{{ route('admin.dashboard', ['tab' => 'ringkasan']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isAdminOverview ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                            <span>Panel Admin & Model MTL</span>
                        </a>
                        <a href="{{ route('admin.dashboard', ['tab' => 'antrian']) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isAdminQueue ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                <span class="truncate">Antrian Review / Anotasi</span>
                            </span>
                            @if(($sidebarReviewCount ?? 0) > 0)
                                <span class="shrink-0 font-mono text-[11px] font-bold px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-800">
                                    {{ $sidebarReviewCount }}
                                </span>
                            @endif
                        </a>
                        <a href="{{ route('admin.dashboard', ['tab' => 'konfigurasi']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isAdminConfig ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                            <span>Konfigurasi & Media</span>
                        </a>
                        <a href="{{ route('admin.dashboard', ['tab' => 'master']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ $isAdminMaster ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                            </svg>
                            <span>Data Master & Audit Log</span>
                        </a>
                    </div>
                </div>

                <div>
                    <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">
                        Pemantauan
                    </div>
                    <div class="space-y-1">
                        <a href="{{ route('guru.dashboard') }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ request()->routeIs('guru.dashboard') || request()->routeIs('guru.sesi.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>Dashboard Analitik Guru</span>
                        </a>
                        <a href="{{ route('guru.import.form') }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium whitespace-nowrap transition {{ request()->routeIs('guru.import.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>Impor CSV</span>
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        <!-- Sidebar Footer -->
        <div class="p-3 border-t border-slate-200 bg-slate-50/70 shrink-0">
            <div class="rounded-xl bg-white border border-slate-200 p-2.5 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $user?->initials ?? 'EL' }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate">{{ $user?->clean_name }}</div>
                    <div class="text-[11px] text-slate-500 truncate">{{ $user?->role_label }}</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Workspace Wrapper -->
    <div class="min-h-screen flex flex-col transition-all duration-200 ease-out"
         :class="sidebarOpen ? 'lg:pl-[260px]' : 'lg:pl-0'">

        <!-- Sticky Topbar (64px) -->
        <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-3">
            <!-- Kiri: Toggle Sidebar + Judul / Breadcrumb -->
            <div class="flex items-center gap-3 min-w-0">
                <button type="button"
                        @click="window.innerWidth >= 1024 ? sidebarOpen = !sidebarOpen : mobileDrawer = !mobileDrawer"
                        class="p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition shrink-0"
                        aria-label="Toggle menu navigasi">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="min-w-0">
                    @hasSection('breadcrumb')
                        <div class="text-[11px] text-slate-500 flex items-center gap-1.5 truncate">
                            @yield('breadcrumb')
                        </div>
                    @endif
                    <div class="text-sm sm:text-base font-bold text-slate-900 truncate leading-tight">
                        @yield('page_title', 'EmoLearn')
                    </div>
                </div>
            </div>

            <!-- Kanan: Compact Demo Role Switcher + User Profile Dropdown -->
            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                <!-- Compact Demo Role Switcher -->
                <div class="hidden md:flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200/80 text-xs">
                    <span class="text-[11px] font-semibold text-slate-500 px-2 whitespace-nowrap">Mode Demo:</span>
                    <form action="{{ route('login.demo') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="email" value="murid1@emolearn.id">
                        <button type="submit"
                                class="px-2.5 py-1 rounded-lg whitespace-nowrap transition {{ $role === 'murid' ? 'bg-white text-emerald-700 font-bold shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:text-slate-900' }}">
                            Murid
                        </button>
                    </form>
                    <form action="{{ route('login.demo') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="email" value="guru@emolearn.id">
                        <button type="submit"
                                class="px-2.5 py-1 rounded-lg whitespace-nowrap transition {{ $role === 'guru' ? 'bg-white text-indigo-700 font-bold shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:text-slate-900' }}">
                            Guru
                        </button>
                    </form>
                    <form action="{{ route('login.demo') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="email" value="admin@emolearn.id">
                        <button type="submit"
                                class="px-2.5 py-1 rounded-lg whitespace-nowrap transition {{ $role === 'admin' ? 'bg-white text-slate-900 font-bold shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:text-slate-900' }}">
                            Admin
                        </button>
                    </form>
                </div>

                <!-- User Profile Dropdown -->
                <div class="relative" @click.outside="profileOpen = false">
                    <button type="button" @click="profileOpen = !profileOpen"
                            class="flex items-center gap-2.5 py-1.5 pl-1.5 pr-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition">
                        <span class="w-8 h-8 rounded-lg bg-indigo-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $user?->initials ?? 'EL' }}
                        </span>
                        <div class="hidden sm:block text-left leading-tight">
                            <div class="text-xs font-bold text-slate-900 whitespace-nowrap">{{ $user?->clean_name }}</div>
                            <span class="inline-block mt-0.5 text-[10px] font-semibold px-1.5 py-0.2 rounded {{ $roleBadgeClass }} whitespace-nowrap">
                                {{ $user?->role_label }}
                            </span>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Dropdown Panel -->
                    <div x-show="profileOpen" x-cloak
                         x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-60 rounded-xl bg-white border border-slate-200 shadow-lg shadow-slate-900/10 py-2 z-50">
                        <div class="px-3.5 py-2 border-b border-slate-100">
                            <div class="text-xs font-bold text-slate-900">{{ $user?->clean_name }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $user?->email }}</div>
                            <span class="inline-block mt-1.5 text-[10px] font-semibold px-2 py-0.5 rounded-md {{ $roleBadgeClass }}">
                                {{ $user?->role_label }}
                            </span>
                        </div>

                        <!-- Mobile Demo Role Switcher -->
                        <div class="md:hidden px-3.5 py-2.5 border-b border-slate-100">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Mode Demo</div>
                            <div class="grid grid-cols-3 gap-1 text-xs">
                                <form action="{{ route('login.demo') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="email" value="murid1@emolearn.id">
                                    <button type="submit" class="w-full py-1 rounded-lg border {{ $role === 'murid' ? 'bg-emerald-50 border-emerald-300 text-emerald-800 font-bold' : 'border-slate-200 text-slate-600' }}">Murid</button>
                                </form>
                                <form action="{{ route('login.demo') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="email" value="guru@emolearn.id">
                                    <button type="submit" class="w-full py-1 rounded-lg border {{ $role === 'guru' ? 'bg-indigo-50 border-indigo-300 text-indigo-800 font-bold' : 'border-slate-200 text-slate-600' }}">Guru</button>
                                </form>
                                <form action="{{ route('login.demo') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="email" value="admin@emolearn.id">
                                    <button type="submit" class="w-full py-1 rounded-lg border {{ $role === 'admin' ? 'bg-slate-800 border-slate-800 text-white font-bold' : 'border-slate-200 text-slate-600' }}">Admin</button>
                                </form>
                            </div>
                        </div>

                        <div class="px-2 pt-1.5">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-semibold text-rose-700 hover:bg-rose-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @if(session('status'))
                <div x-data="{ show: true }" x-show="show"
                     class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs sm:text-sm text-emerald-900 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px] font-bold">✓</span>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 font-bold text-xs px-1">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm text-rose-900">
                    <div class="font-bold mb-1">Periksa kembali isian berikut:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Subtle Footer -->
        <footer class="border-t border-slate-200 bg-white px-6 py-3.5 text-center text-[11px] text-slate-500">
            @if($role === 'murid')
                <strong>EmoLearn</strong> · Ruang Refleksi Pembelajaran Digital Siswa
            @else
                <strong>EmoLearn</strong> · Purwarupa Tesis S2 FTII UNISBANK Semarang (2026) — Analitik Sentimen & Emosi Pembelajaran Digital
            @endif
        </footer>
    </div>
</body>
</html>
