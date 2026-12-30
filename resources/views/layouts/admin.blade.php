<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — Preasence</title>
    <link rel="icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans text-slate-900 selection:bg-blue-100 selection:text-blue-900 relative overflow-x-hidden">
    @php
        $seasonalTheme = \App\Services\SeasonalThemeService::activeTheme();
        $seasonalMeta = \App\Services\SeasonalThemeService::meta($seasonalTheme);
    @endphp
    @if ($seasonalTheme && session('just_logged_in'))
        @include('partials.seasonal-particles', ['activeTheme' => $seasonalTheme, 'durationMs' => 3000])
    @endif
    @if ($seasonalTheme)
        <!-- Global Corner Seasonal Accents across all Admin pages -->
        <div class="pointer-events-none fixed bottom-3 right-5 z-30 hidden sm:flex items-end gap-1.5 opacity-85" aria-hidden="true">
            <span class="-rotate-6">@include('partials.seasonal-icon', ['name' => $seasonalMeta['corner_icons'][0], 'class' => 'w-10 h-10 drop-shadow-sm'])</span>
            <span class="rotate-12">@include('partials.seasonal-icon', ['name' => $seasonalMeta['corner_icons'][1], 'class' => 'w-7 h-7 drop-shadow-sm'])</span>
        </div>
    @endif
    <!-- Opposite-Corner Deep Blue Atmospheric Glows -->
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" style="z-index: -10;">
        <div class="absolute -top-36 -left-36 w-[38rem] h-[38rem] rounded-full bg-blue-800/30 blur-3xl"></div>
        <div class="absolute top-1/3 right-1/4 w-[30rem] h-[30rem] rounded-full bg-indigo-900/20 blur-3xl"></div>
        <div class="absolute -bottom-36 -right-36 w-[40rem] h-[40rem] rounded-full bg-blue-950/30 blur-3xl"></div>
    </div>
    <!-- Floating Slim Icon Sidebar (w-84px, top-4 bottom-4 left-4) -->
    <aside class="hidden lg:flex flex-col items-center justify-between fixed top-4 bottom-4 left-4 w-[84px] glass-panel rounded-2xl border py-5 z-40" style="z-index: 40;">
        <!-- Brand Mark -->
        <a href="{{ route('admin.dashboard') }}" class="group relative flex flex-col items-center">
            <div class="relative w-11 h-11 rounded-xl bg-white border border-slate-200/80 p-1.5 flex items-center justify-center shadow-sm group-hover:scale-105 transition">
                <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Edrea Global Group" class="w-full h-full object-contain">
                @if ($seasonalTheme)
                    <span class="pointer-events-none absolute -top-2.5 -right-2 rotate-[18deg]">
                        @include('partials.seasonal-icon', ['name' => $seasonalMeta['logo_hat'], 'class' => 'w-6 h-6 drop-shadow-sm'])
                    </span>
                @endif
            </div>
            <span class="text-[9px] font-extrabold tracking-[0.04em] text-slate-600 uppercase mt-1.5 whitespace-nowrap">
                P<span class="text-blue-700">REA</span>SENCE
            </span>
        </a>

        <!-- Navigation Icons with Right Hover Bubble -->
        <nav class="flex flex-col items-center gap-2 my-auto">
            @php
                $sidebarItems = [
                    [
                        'route' => 'admin.dashboard',
                        'pattern' => 'admin.dashboard',
                        'label' => 'Dashboard',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />',
                    ],
                    [
                        'route' => 'admin.attendances.index',
                        'pattern' => 'admin.attendances.*',
                        'label' => 'Data Kehadiran & Logbook',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />',
                    ],
                    [
                        'route' => 'admin.approvals.index',
                        'pattern' => 'admin.approvals.*',
                        'label' => 'Pusat Persetujuan ('.($navPendingCount ?? 0).')',
                        'dot' => ($navPendingCount ?? 0) > 0,
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
                    ],
                    [
                        'route' => 'admin.users.index',
                        'pattern' => 'admin.users.*',
                        'label' => 'Data Peserta (PKL, Magang Hub, Freelancer)',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />',
                    ],
                    [
                        'route' => 'admin.reports.index',
                        'pattern' => 'admin.reports.*',
                        'label' => 'Laporan & Export Bulanan',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />',
                    ],
                    [
                        'route' => 'admin.calendar.index',
                        'pattern' => 'admin.calendar.*',
                        'label' => 'Kalender Kerja & Hari Libur',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
                    ],
                    [
                        'route' => 'admin.notifications.index',
                        'pattern' => 'admin.notifications.*',
                        'label' => 'Kirim Notifikasi Push',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />',
                    ],
                    [
                        'route' => 'admin.settings.index',
                        'pattern' => 'admin.settings.*',
                        'label' => 'Pengaturan Kantor & Kebijakan',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
                    ],
                ];
            @endphp

            @foreach ($sidebarItems as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="group relative w-11 h-11 rounded-2xl flex items-center justify-center transition {{ $active ? 'bg-[#0a132c] text-white shadow-xs' : 'text-slate-400 hover:text-[#0a1636] hover:bg-blue-50/80' }}"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        {!! $item['icon'] !!}
                    </svg>

                    @if (!empty($item['dot']))
                        <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-blue-500 ring-2 ring-white"></span>
                    @endif

                    <!-- Right Hover Bubble Tooltip -->
                    <span class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 transition-all duration-150 absolute left-[74px] z-50 flex items-center">
                        <span class="w-2 h-2 bg-[#0a132c] rotate-45 -mr-1 rounded-[1px]"></span>
                        <span class="whitespace-nowrap bg-[#0a132c] text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-lg">
                            {{ $item['label'] }}
                        </span>
                    </span>
                </a>
            @endforeach
        </nav>

        <!-- Bottom Logout Button with Hover Bubble -->
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="group relative w-11 h-11 rounded-2xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <span class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 transition-all duration-150 absolute left-[74px] z-50 flex items-center">
                    <span class="w-2 h-2 bg-[#0a132c] rotate-45 -mr-1 rounded-[1px]"></span>
                    <span class="whitespace-nowrap bg-[#0a132c] text-white text-xs font-semibold px-3 py-1.5 rounded-xl shadow-lg">
                        Keluar (Logout)
                    </span>
                </span>
            </button>
        </form>
    </aside>

    <!-- Main Right Wrapper (16px left + 84px sidebar + 12px gap = 112px) -->
    <div class="relative z-10 lg:pl-[112px] lg:pr-4 min-h-screen lg:h-screen lg:overflow-hidden flex flex-col">
        <!-- Mobile Top Bar -->
        <div class="lg:hidden sticky top-0 z-30 bg-white border-b border-slate-200/70 px-4 py-3 space-y-2.5">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 font-extrabold text-sm">
                    <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 p-1 flex items-center justify-center">
                        <img src="{{ asset('images/company-logo.png') }}" alt="Logo" class="w-full h-full object-contain">
                    </span>
                    <span>P<span class="text-blue-800">REA</span>SENCE</span>
                </a>
                <form action="{{ route('admin.attendances.index') }}" method="GET" class="flex-1 max-w-[200px]">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari peserta..." class="w-full rounded-xl bg-slate-100 px-3 py-1.5 text-xs focus:outline-none">
                </form>
            </div>
            <div class="flex items-center gap-1.5 overflow-x-auto text-xs font-semibold">
                <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.dashboard') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Dashboard</a>
                <a href="{{ route('admin.attendances.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.attendances.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Kehadiran</a>
                <a href="{{ route('admin.approvals.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.approvals.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Persetujuan</a>
                <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.users.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Peserta</a>
                <a href="{{ route('admin.reports.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.reports.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Laporan</a>
                <a href="{{ route('admin.calendar.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.calendar.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Kalender</a>
                <a href="{{ route('admin.notifications.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.notifications.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Notifikasi</a>
                <a href="{{ route('admin.settings.index') }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.settings.*') ? 'bg-[#0a132c] text-white' : 'text-slate-500' }}">Pengaturan</a>
            </div>
        </div>

        <div class="w-full px-4 lg:px-0 pt-4 pb-4 flex-1 min-h-0 flex flex-col gap-4">
            <!-- Floating Navbar (Fixed above scroll container) -->
            <header class="relative z-30 hidden lg:flex shrink-0 w-full h-[56px] glass-panel rounded-2xl border px-5 items-center justify-between gap-4">
                <!-- Left Breadcrumb -->
                <div class="flex items-center gap-2 text-xs shrink-0">
                    <span class="text-slate-400 font-medium">Preasence</span>
                    <span class="text-slate-300">/</span>
                    <span class="font-bold uppercase tracking-wide text-slate-900">@yield('title', 'Dashboard')</span>
                    @if ($seasonalTheme)
                        <span class="ml-1.5 flex items-center gap-1">
                            <span>@include('partials.seasonal-icon', ['name' => $seasonalMeta['navbar_icons'][0], 'class' => 'w-5 h-5'])</span>
                            <span class="-rotate-12">@include('partials.seasonal-icon', ['name' => $seasonalMeta['navbar_icons'][1], 'class' => 'w-5 h-5'])</span>
                        </span>
                    @endif
                </div>

                <!-- Right: Search + Live Clock Pill + Profile Pill -->
                <div class="flex items-center gap-2.5">
                    <!-- Search Bar in Navbar -->
                    <form action="{{ route('admin.attendances.index') }}" method="GET" class="w-52 xl:w-60">
                        <div class="flex items-center gap-2 rounded-full bg-slate-50 border border-slate-200/75 px-3 py-1.5 focus-within:bg-white focus-within:border-blue-800/40 transition">
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                            </svg>
                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari peserta..."
                                class="w-full bg-transparent text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none"
                            >
                        </div>
                    </form>

                    <!-- Live Clock Pill -->
                    <div class="flex items-center gap-2 rounded-full bg-slate-50 border border-slate-200/70 px-3.5 py-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <div class="leading-tight">
                            <div id="liveClockTime" class="text-[11px] font-bold font-mono text-slate-800">
                                {{ now()->format('H:i:s') }} WIB
                            </div>
                            <div class="text-[9px] text-slate-400">
                                {{ now()->translatedFormat('l, d M Y') }}
                            </div>
                        </div>
                    </div>

                    <!-- Admin Profile Pill -->
                    <div class="relative">
                        <button
                            type="button"
                            onclick="toggleDropdown('profileMenu')"
                            class="flex items-center gap-2 rounded-full bg-slate-50 border border-slate-200/70 pl-1 pr-3 py-1 hover:bg-blue-50/50 transition cursor-pointer"
                        >
                            <div class="w-7 h-7 rounded-full bg-[#0a1636] text-white text-[11px] font-bold flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                            </div>
                            <div class="text-left leading-tight">
                                <div class="text-[11px] font-bold text-slate-800 max-w-[130px] truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[9px] text-slate-400 capitalize">{{ auth()->user()->role }}</div>
                            </div>
                        </button>

                        <div id="profileMenu" class="hidden absolute right-0 mt-2.5 w-52 bg-white rounded-2xl border border-slate-200/80 p-2 shadow-xl z-50">
                            <div class="px-3 py-1.5 text-[11px] text-slate-400 truncate">{{ auth()->user()->email }}</div>
                            <a href="{{ route('admin.settings.index') }}" class="block rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Pengaturan Kantor
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                    Keluar (Logout)
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Scrollable Workspace Area (Strictly below Navbar) -->
            <div class="relative z-10 flex-1 min-h-0 lg:overflow-y-auto clean-scroll flex flex-col gap-5">
                <!-- Flash Messages -->
                @if (session('success'))
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200/70 text-emerald-800 px-5 py-3 text-xs font-semibold shrink-0">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-2xl bg-rose-50 border border-rose-200/70 text-rose-700 px-5 py-3 text-xs font-semibold shrink-0">
                        {{ $errors->first() }}
                    </div>
                @endif

                <!-- Main Content -->
                <main class="flex-1 flex flex-col gap-5">
                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    <!-- Global Modern Confirmation Modal -->
    <div id="globalConfirmModal" class="hidden fixed inset-0 bg-slate-900/45 backdrop-blur-sm z-[80] flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 max-w-sm w-full p-6 shadow-2xl text-center">
            <div id="globalConfirmIconWrap" class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center mx-auto mb-4">
                <svg id="globalConfirmIcon" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 id="globalConfirmTitle" class="text-base font-bold text-slate-900">Konfirmasi Aksi</h3>
            <p id="globalConfirmMessage" class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Apakah Anda yakin ingin melanjutkan aksi ini?
            </p>

            <div class="mt-6 flex items-center justify-center gap-2.5">
                <button type="button" onclick="closeGlobalConfirm()" class="flex-1 rounded-xl px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="globalConfirmSubmitBtn" class="flex-1 rounded-xl px-4 py-2.5 bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold transition cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        function toggleDropdown(id) {
            document.getElementById(id)?.classList.toggle('hidden');
        }

        document.addEventListener('click', (e) => {
            if (!e.target.closest('[onclick="toggleDropdown(\'profileMenu\')"]') && !e.target.closest('#profileMenu')) {
                document.getElementById('profileMenu')?.classList.add('hidden');
            }
            if (!e.target.closest('[onclick="toggleDropdown(\'printMenu\')"]') && !e.target.closest('#printMenu')) {
                document.getElementById('printMenu')?.classList.add('hidden');
            }
        });

        // Global Modern Confirmation Modal Handler
        let _confirmPendingForm = null;
        let _confirmPendingButton = null;

        function openGlobalConfirm({ title, message, label, tone, form, button }) {
            _confirmPendingForm = form;
            _confirmPendingButton = button || null;

            document.getElementById('globalConfirmTitle').textContent = title || 'Konfirmasi Aksi';
            document.getElementById('globalConfirmMessage').textContent = message || 'Apakah Anda yakin ingin melanjutkan aksi ini?';

            const submitBtn = document.getElementById('globalConfirmSubmitBtn');
            const iconWrap = document.getElementById('globalConfirmIconWrap');
            const icon = document.getElementById('globalConfirmIcon');

            submitBtn.textContent = label || 'Ya, Lanjutkan';

            if (tone === 'danger') {
                iconWrap.className = 'w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />';
                submitBtn.className = 'flex-1 rounded-xl px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer';
            } else if (tone === 'warning') {
                iconWrap.className = 'w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />';
                submitBtn.className = 'flex-1 rounded-xl px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition cursor-pointer';
            } else {
                iconWrap.className = 'w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center mx-auto mb-4';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />';
                submitBtn.className = 'flex-1 rounded-xl px-4 py-2.5 bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold transition cursor-pointer';
            }

            document.getElementById('globalConfirmModal').classList.remove('hidden');
        }

        function closeGlobalConfirm() {
            document.getElementById('globalConfirmModal')?.classList.add('hidden');
            _confirmPendingForm = null;
            _confirmPendingButton = null;
        }

        document.getElementById('globalConfirmSubmitBtn')?.addEventListener('click', () => {
            if (!_confirmPendingForm) return;
            const form = _confirmPendingForm;
            const button = _confirmPendingButton;
            form.dataset.confirmed = 'true';
            closeGlobalConfirm();

            if (button && typeof form.requestSubmit === 'function') {
                form.requestSubmit(button);
            } else {
                form.submit();
            }
        });

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('button[data-confirm-title]');
            if (!btn || !btn.form) return;
            if (btn.form.dataset.confirmed === 'true') {
                delete btn.form.dataset.confirmed;
                return;
            }
            if (!btn.form.reportValidity()) return;

            e.preventDefault();
            openGlobalConfirm({
                title: btn.dataset.confirmTitle,
                message: btn.dataset.confirmMessage,
                label: btn.dataset.confirmLabel,
                tone: btn.dataset.confirmTone || 'primary',
                form: btn.form,
                button: btn,
            });
        });

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form.dataset.confirmTitle) return;
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }

            e.preventDefault();
            openGlobalConfirm({
                title: form.dataset.confirmTitle,
                message: form.dataset.confirmMessage,
                label: form.dataset.confirmLabel,
                tone: form.dataset.confirmTone || 'danger',
                form: form,
                button: null,
            });
        });

        // Prevent accidental double-submit on non-GET forms
        document.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const form = e.target;
            if (!form || (form.method || 'GET').toUpperCase() === 'GET') return;
            if (form.dataset.confirmTitle && form.dataset.confirmed !== 'true') return;
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            setTimeout(() => {
                form.querySelectorAll('button[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                    btn.classList.add('opacity-70');
                });
            }, 0);
            setTimeout(() => {
                delete form.dataset.submitting;
                form.querySelectorAll('button[type="submit"]').forEach((btn) => {
                    btn.disabled = false;
                    btn.classList.remove('opacity-70');
                });
            }, 5000);
        });

        // Live WIB Clock updater
        setInterval(() => {
            const el = document.getElementById('liveClockTime');
            if (!el) return;
            const wib = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).format(new Date());
            el.textContent = `${wib} WIB`;
        }, 1000);

        // Real-time Filter Auto-Submit for select/date/number (text search submits on Enter)
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('form[data-realtime-filter]').forEach((form) => {
                form.querySelectorAll('select, input[type="date"], input[type="number"]').forEach((el) => {
                    el.addEventListener('change', () => form.submit());
                });
            });
        });

        @if (request()->routeIs('admin.dashboard', 'admin.attendances.index', 'admin.approvals.index', 'admin.reports.index'))
        // Smart Real-Time Auto-Sync (Polls lightweight fingerprint every 10s, updates without interrupting forms/modals)
        (function () {
            const syncUrl = @json(route('admin.live-sync'));
            let currentVersion = null;
            let pendingUpdate = false;
            let syncing = false;

            function isAdminBusy() {
                const modalOpen = ['globalConfirmModal', 'editAttendanceTimesModal', 'calendarModal', 'deleteUserModal', 'overtimeInspectModal', 'manualAttendanceModal']
                    .some((id) => {
                        const el = document.getElementById(id);
                        return el && !el.classList.contains('hidden');
                    });
                if (modalOpen) return true;

                const activeTag = document.activeElement?.tagName;
                if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return true;
                if (document.querySelector('.bulk-item-checkbox:checked')) return true;
                return false;
            }

            async function applySeamlessUpdate() {
                if (isAdminBusy()) {
                    pendingUpdate = true;
                    return;
                }
                pendingUpdate = false;
                try {
                    if (document.getElementById('disciplineChart')) {
                        window.location.reload();
                        return;
                    }
                    const res = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextMain = doc.querySelector('main');
                    const curMain = document.querySelector('main');
                    if (nextMain && curMain) {
                        curMain.innerHTML = nextMain.innerHTML;
                    }
                } catch (_) {}
            }

            async function checkSync() {
                if (syncing || document.visibilityState !== 'visible') return;
                syncing = true;
                try {
                    const res = await fetch(syncUrl, { credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data?.version) return;
                    if (currentVersion === null) {
                        currentVersion = data.version;
                        return;
                    }
                    if (data.version !== currentVersion) {
                        currentVersion = data.version;
                        await applySeamlessUpdate();
                    } else if (pendingUpdate && !isAdminBusy()) {
                        await applySeamlessUpdate();
                    }
                } catch (_) {
                } finally {
                    syncing = false;
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                checkSync();
                setInterval(checkSync, 10000);
            });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') checkSync();
            });
        })();
        @endif
    </script>
    @stack('modals')
    @stack('scripts')
</body>
</html>
