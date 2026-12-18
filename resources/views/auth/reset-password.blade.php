<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Password Baru — Preasence | PT Edrea Global Group</title>
    <link rel="icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7fb] flex items-center justify-center p-4 sm:p-6 font-sans text-slate-900 relative overflow-x-hidden">
    <div class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-blue-200/35 blur-3xl"></div>
        <div class="absolute -bottom-32 -right-24 w-[28rem] h-[28rem] rounded-full bg-sky-200/40 blur-3xl"></div>
    </div>

    <main class="relative z-10 w-full max-w-4xl">
        <div class="bg-white rounded-3xl border border-slate-200/75 shadow-[0_20px_50px_rgba(10,22,54,0.09)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Panel -->
            <section class="lg:col-span-5 bg-gradient-to-br from-[#0a1636] via-[#0e204e] to-[#16367d] text-white p-8 sm:p-9 flex flex-col justify-between relative overflow-hidden">
                <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full border border-white/10 bg-white/[0.03]"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-16 w-64 h-64 rounded-full border border-sky-300/10 bg-sky-400/[0.05]"></div>

                <div class="relative z-10">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-white p-2 shadow-md flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Edrea Global Group" class="w-full h-full object-contain">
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
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/10 text-[10px] font-semibold uppercase tracking-wider text-emerald-300">
                            Email Terverifikasi
                        </span>
                        <h1 class="text-2xl font-extrabold tracking-tight leading-snug mt-4">
                            Buat Password Baru yang Kuat.
                        </h1>
                        <p class="text-xs text-blue-100/80 leading-relaxed mt-3">
                            Gunakan minimal 8 karakter untuk menjaga keamanan akun presensi Anda di PT Edrea Global Group.
                        </p>
                    </div>
                </div>

                <div class="relative z-10 mt-8 pt-6 border-t border-white/10 text-[11px] text-blue-100/80">
                    Setelah disimpan, Anda dapat langsung login menggunakan password baru.
                </div>
            </section>

            <!-- Right Panel -->
            <section class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
                <div class="mb-6">
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Reset Password</h2>
                    <p class="text-xs text-slate-500 mt-1">Lengkapi email dan password baru Anda di bawah ini.</p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200/80 px-4 py-3 text-xs text-rose-700 font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf

                    <div class="rounded-xl bg-emerald-50 border border-emerald-200/80 px-4 py-2.5 text-xs text-emerald-800 font-medium">
                        Email terverifikasi: <strong>{{ $email }}</strong>
                    </div>

                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Password Baru (Min. 8 Karakter)</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autofocus
                            placeholder="Masukkan password baru"
                            class="w-full rounded-xl bg-slate-50/90 border border-slate-200/85 px-4 py-2.5 text-sm text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800 focus:ring-3 focus:ring-blue-800/10 transition"
                        >
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Konfirmasi Password Baru</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            placeholder="Ulangi password baru"
                            class="w-full rounded-xl bg-slate-50/90 border border-slate-200/85 px-4 py-2.5 text-sm text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800 focus:ring-3 focus:ring-blue-800/10 transition"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold py-3 text-xs shadow-[0_6px_16px_rgba(10,22,54,0.18)] transition cursor-pointer"
                    >
                        Simpan Password Baru
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
