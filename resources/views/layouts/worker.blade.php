<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#0B1736">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Preasence">
    <link rel="apple-touch-icon" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <title>@yield('title', 'Beranda') — Preasence</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100/80 font-sans text-slate-900 selection:bg-blue-100 selection:text-blue-900 flex justify-center">
    @php
        $workerUser = auth()->user();
        $seasonalTheme = \App\Services\SeasonalThemeService::activeTheme();
        $todayAttNav = $workerUser
            ? \App\Models\Attendance::where('user_id', $workerUser->id)->whereDate('date', \Carbon\Carbon::today())->first()
            : null;
        $centerIsCheckout = $todayAttNav && ! $todayAttNav->check_out_at;
        $centerDone = $todayAttNav && $todayAttNav->check_out_at;
    @endphp
    @if ($seasonalTheme && session('just_logged_in'))
        @include('partials.seasonal-particles', ['activeTheme' => $seasonalTheme, 'durationMs' => 3000])
    @endif

    <!-- Mobile App Viewport Shell (430px centered on Desktop, Full-Screen on Phone) -->
    <div class="w-full max-w-[430px] min-h-screen bg-[#f4f6fa] relative shadow-[0_0_50px_rgba(15,23,42,0.09)] flex flex-col overflow-x-hidden">
        <!-- Main Scrollable Content -->
        <main class="flex-1 pb-28">
            @yield('content')
        </main>

        @if (session('success') || session('status') || $errors->any())
            <!-- Floating Non-Intrusive Toast Notification (Zero Layout Shift) -->
            <div id="workerToastContainer" class="fixed bottom-24 left-1/2 -translate-x-1/2 w-[calc(100%-2rem)] max-w-[398px] z-[80] space-y-2 pointer-events-none">
                @if (session('success'))
                    <div data-worker-toast class="pointer-events-auto rounded-2xl bg-white/95 backdrop-blur-md border border-emerald-200/90 px-4 py-3.5 text-xs text-slate-800 shadow-[0_14px_34px_rgba(11,23,54,0.18)] flex items-start gap-3 transition-all duration-300">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0 pt-0.5">
                            <div class="font-bold text-emerald-700 text-[11px] uppercase tracking-wide">Berhasil</div>
                            <div class="text-xs font-medium text-slate-700 mt-0.5 leading-relaxed">{{ session('success') }}</div>
                        </div>
                        <button type="button" onclick="dismissWorkerToast(this)" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @if (session('status'))
                    <div data-worker-toast class="pointer-events-auto rounded-2xl bg-white/95 backdrop-blur-md border border-blue-200/90 px-4 py-3.5 text-xs text-slate-800 shadow-[0_14px_34px_rgba(11,23,54,0.18)] flex items-start gap-3 transition-all duration-300">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0 pt-0.5">
                            <div class="font-bold text-blue-700 text-[11px] uppercase tracking-wide">Info</div>
                            <div class="text-xs font-medium text-slate-700 mt-0.5 leading-relaxed">{{ session('status') }}</div>
                        </div>
                        <button type="button" onclick="dismissWorkerToast(this)" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div data-worker-toast data-toast-error="1" class="pointer-events-auto rounded-2xl bg-white/95 backdrop-blur-md border border-rose-200/90 px-4 py-3.5 text-xs text-slate-800 shadow-[0_14px_34px_rgba(11,23,54,0.18)] flex items-start gap-3 transition-all duration-300">
                        <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0 pt-0.5">
                            <div class="font-bold text-rose-600 text-[11px] uppercase tracking-wide">Perhatian</div>
                            <div class="text-xs font-medium text-slate-700 mt-0.5 leading-relaxed">{{ $errors->first() }}</div>
                        </div>
                        <button type="button" onclick="dismissWorkerToast(this)" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        <!-- Airy, Minimalist Floating iPhone-style Bottom Navbar (Matching Flutter APK) -->
        <nav class="fixed bottom-4 left-1/2 -translate-x-1/2 w-[calc(100%-44px)] max-w-[386px] z-40">
            <div class="relative h-[70px] flex items-end">
                <div class="w-full h-[60px] bg-white rounded-[30px] border border-slate-200/90 shadow-[0_8px_24px_rgba(11,23,54,0.12)] px-2.5 flex items-center">
                    <a href="{{ route('worker.dashboard') }}" title="Beranda" class="flex-1 h-[60px] flex flex-col items-center justify-center gap-1 transition {{ request()->routeIs('worker.dashboard') ? 'text-[#1D4ED8]' : 'text-slate-400 hover:text-slate-600' }}">
                        <svg class="w-6 h-6" fill="{{ request()->routeIs('worker.dashboard') ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span class="h-[3.5px] rounded-full transition-all {{ request()->routeIs('worker.dashboard') ? 'w-4 bg-[#1D4ED8]' : 'w-0 bg-transparent' }}"></span>
                    </a>

                    <a href="{{ route('worker.attendances.index') }}" title="Riwayat" class="flex-1 h-[60px] flex flex-col items-center justify-center gap-1 transition {{ request()->routeIs('worker.attendances.*') ? 'text-[#0284C7]' : 'text-slate-400 hover:text-slate-600' }}">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                        <span class="h-[3.5px] rounded-full transition-all {{ request()->routeIs('worker.attendances.*') ? 'w-4 bg-[#0284C7]' : 'w-0 bg-transparent' }}"></span>
                    </a>

                    <div class="w-[68px] shrink-0"></div>

                    <a href="{{ route('worker.requests.index') }}" title="Izin &amp; Koreksi" class="flex-1 h-[60px] flex flex-col items-center justify-center gap-1 transition {{ request()->routeIs('worker.requests.*') ? 'text-[#D97706]' : 'text-slate-400 hover:text-slate-600' }}">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        <span class="h-[3.5px] rounded-full transition-all {{ request()->routeIs('worker.requests.*') ? 'w-4 bg-[#D97706]' : 'w-0 bg-transparent' }}"></span>
                    </a>

                    <a href="{{ route('worker.profile.show') }}" title="Profil" class="flex-1 h-[60px] flex flex-col items-center justify-center gap-1 transition {{ request()->routeIs('worker.profile.*') ? 'text-[#059669]' : 'text-slate-400 hover:text-slate-600' }}">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                        <span class="h-[3.5px] rounded-full transition-all {{ request()->routeIs('worker.profile.*') ? 'w-4 bg-[#059669]' : 'w-0 bg-transparent' }}"></span>
                    </a>
                </div>

                <!-- Centered Circular Action Button -->
                <a
                    href="{{ route('worker.dashboard') }}#attendance-action"
                    title="{{ $centerDone ? 'Selesai Hari Ini' : ($centerIsCheckout ? 'Check-out' : 'Check-in') }}"
                    class="absolute -top-0.5 left-1/2 -translate-x-1/2 w-[54px] h-[54px] rounded-full border-[3px] border-white flex items-center justify-center text-white shadow-lg transition active:scale-95 {{ $centerDone ? 'bg-slate-500 shadow-slate-500/30' : ($centerIsCheckout ? 'bg-emerald-600 shadow-emerald-600/35' : 'bg-[#2563EB] shadow-blue-600/35') }}"
                >
                    @if ($centerDone)
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    @elseif ($centerIsCheckout)
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                    @else
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                        </svg>
                    @endif
                </a>
            </div>
        </nav>
    </div>

    @stack('scripts')
    <script>
        // Auto-submit GET filter forms immediately when dropdown/search changes
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('form[data-realtime-filter]').forEach((form) => {
                let debounceTimer = null;
                form.querySelectorAll('select, input[type="date"], input[type="number"]').forEach((el) => {
                    el.addEventListener('change', () => form.submit());
                });
                form.querySelectorAll('input[type="text"], input[type="search"]').forEach((el) => {
                    el.addEventListener('input', () => {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(() => form.submit(), 350);
                    });
                });
            });
        });

        document.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const form = e.target;
            if (!form || (form.method || 'GET').toUpperCase() === 'GET') return;
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;

            form.dataset.submitting = 'true';
            setTimeout(() => {
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                    btn.classList.add('opacity-70', 'cursor-wait');
                });
            }, 0);
            setTimeout(() => {
                delete form.dataset.submitting;
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                    btn.disabled = false;
                    btn.classList.remove('opacity-70', 'cursor-wait');
                });
            }, 5000);
        });

        function dismissWorkerToast(btn) {
            const card = btn.closest('[data-worker-toast]');
            if (!card) return;
            card.style.opacity = '0';
            card.style.transform = 'translateY(10px)';
            setTimeout(() => card.remove(), 260);
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-worker-toast]').forEach((toast) => {
                const delay = toast.dataset.toastError ? 6000 : 4200;
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(10px)';
                    setTimeout(() => toast.remove(), 260);
                }, delay);
            });
        });

        @if (request()->routeIs('worker.dashboard', 'worker.attendances.index', 'worker.requests.index'))
        // Smart Real-Time Auto-Sync for PWA / Worker Mobile
        (function () {
            const syncUrl = @json(route('worker.live-sync'));
            let currentVersion = null;
            let pendingUpdate = false;
            let syncing = false;

            function isWorkerBusy() {
                const activeTag = document.activeElement?.tagName;
                if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return true;
                if (document.getElementById('checkInPhotoData')?.value) return true;
                const hasFile = Array.from(document.querySelectorAll('input[type="file"]'))
                    .some((inp) => inp.files && inp.files.length > 0);
                return hasFile;
            }

            async function applyWorkerUpdate() {
                if (isWorkerBusy()) {
                    pendingUpdate = true;
                    return;
                }
                pendingUpdate = false;
                try {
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
                        if (typeof refreshGps === 'function') refreshGps();
                        if (typeof initCamera === 'function' && document.getElementById('cameraVideo')) initCamera();
                    }
                } catch (_) {}
            }

            async function checkWorkerSync() {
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
                        await applyWorkerUpdate();
                    } else if (pendingUpdate && !isWorkerBusy()) {
                        await applyWorkerUpdate();
                    }
                } catch (_) {
                } finally {
                    syncing = false;
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                checkWorkerSync();
                setInterval(checkWorkerSync, 10000);
            });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') checkWorkerSync();
            });
        })();
        @endif
    </script>
</body>
</html>
