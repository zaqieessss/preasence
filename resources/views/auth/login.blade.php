<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Preasence | PT Edrea Global Group</title>
    <link rel="icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white flex items-center justify-center p-4 sm:p-6 font-sans text-slate-900 relative overflow-x-hidden">
    @php
        $seasonalTheme = \App\Services\SeasonalThemeService::activeTheme();
        $seasonalMeta = \App\Services\SeasonalThemeService::meta($seasonalTheme);
    @endphp
    @if ($seasonalTheme)
        @include('partials.seasonal-particles', [
            'activeTheme' => $seasonalTheme,
            'durationMs' => in_array($seasonalTheme, ['valentine', 'eid_fitri'], true) ? 5000 : 0,
        ])
    @endif

    <main class="relative z-10 w-full max-w-4xl">
        @if ($seasonalTheme)
            <!-- Cute Large Seasonal Icon acting like decorative tape/sticker on top-right card corner -->
            <div class="pointer-events-none hidden sm:block absolute -top-9 -right-6 z-20 rotate-[24deg]" aria-hidden="true">
                @include('partials.seasonal-icon', ['name' => $seasonalMeta['login_top_right'], 'class' => 'w-20 h-20 drop-shadow-md'])
            </div>
            <!-- Cute Seasonal Accent on bottom-left corner -->
            <div class="pointer-events-none hidden sm:block absolute -bottom-6 -left-6 z-20 -rotate-12" aria-hidden="true">
                @include('partials.seasonal-icon', ['name' => $seasonalMeta['login_bottom_left'], 'class' => 'w-16 h-16 drop-shadow-md'])
            </div>
        @endif
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-[0_20px_50px_rgba(10,22,54,0.08)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Panel: Corporate Brand Showcase -->
            <section class="lg:col-span-5 bg-gradient-to-br from-[#0a1636] via-[#0e204e] to-[#16367d] text-white p-8 sm:p-9 flex flex-col justify-between relative overflow-hidden">
                <!-- Decorative Rings -->
                <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full border border-white/10 bg-white/[0.03]"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-16 w-64 h-64 rounded-full border border-sky-300/10 bg-sky-400/[0.05]"></div>

                <!-- Brand Header -->
                <div class="relative z-10">
                    <div class="flex items-center gap-3.5">
                        <div class="relative w-12 h-12 rounded-2xl bg-white p-2 shadow-md flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Edrea Global Group" class="w-full h-full object-contain">
                            @if ($seasonalTheme)
                                <span class="pointer-events-none absolute -top-2.5 -right-2 rotate-[18deg]">
                                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['logo_hat'], 'class' => 'w-6 h-6 drop-shadow-sm'])
                                </span>
                            @endif
                        </div>
                        <div>
                            <div class="text-lg font-extrabold tracking-wide uppercase leading-none">
                                P<span class="text-sky-300">REA</span>SENCE
                            </div>
                            <div class="text-[11px] text-blue-100/80 font-medium mt-1">
                                PT Edrea Global Group
                            </div>
                        </div>
                    </div>

                    <div class="mt-9">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/10 text-[10px] font-semibold uppercase tracking-wider text-sky-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            Sistem Presensi Terpadu
                        </span>
                        <h1 class="text-2xl font-extrabold tracking-tight leading-snug mt-4">
                            Presensi Modern, Akurat &amp; Transparan.
                        </h1>
                        <p class="text-xs text-blue-100/80 leading-relaxed mt-3">
                            Platform kehadiran WFO berbasis foto kamera langsung, validasi GPS radius kantor, dan pencatatan logbook harian secara real-time.
                        </p>
                    </div>
                </div>

                <!-- Bottom Policy Highlights -->
                <div class="relative z-10 mt-8 pt-6 border-t border-white/10 space-y-2.5 text-[11px] text-blue-100/85">
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-sky-300 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <span>Senin&ndash;Jumat &bull; 08:00&ndash;17:00 WIB</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-sky-300 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                        </span>
                        <span>Verifikasi Kamera Live &amp; GPS Kantor</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-sky-300 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                            </svg>
                        </span>
                        <span>Admin &bull; PKL &bull; Magang Hub &bull; Freelancer</span>
                    </div>
                </div>
            </section>

            <!-- Right Panel: Login Form -->
            <section class="relative lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
                <div class="mb-6">
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Selamat Datang Kembali</h2>
                    <p class="text-xs text-slate-500 mt-1">Masuk menggunakan email dan password akun Preasence Anda.</p>
                </div>

                @if (session('status'))
                    <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 text-xs text-emerald-800 font-medium">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200/80 px-4 py-3 text-xs text-rose-700 font-medium flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                </svg>
                            </span>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                placeholder="nama@edrea.co.id"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/85 pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-blue-800 focus:ring-3 focus:ring-blue-800/10 transition"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                placeholder="Masukkan password Anda"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/85 pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-blue-800 focus:ring-3 focus:ring-blue-800/10 transition"
                            >
                            <button
                                type="button"
                                onclick="togglePasswordVisibility()"
                                class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-slate-700 transition cursor-pointer"
                                title="Tampilkan / Sembunyikan Password"
                            >
                                <svg id="eyeIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end pt-0.5">
                        <a href="{{ route('password.request') }}" class="text-[11px] font-semibold text-blue-700 hover:text-blue-900 hover:underline transition">
                            Lupa password? Reset via OTP Email
                        </a>
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold py-3 text-xs shadow-[0_6px_16px_rgba(10,22,54,0.18)] hover:shadow-[0_8px_20px_rgba(30,64,175,0.24)] transition flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span>Masuk Dashboard</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </form>
            </section>
        </div>
    </main>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
