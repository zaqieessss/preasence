@extends('layouts.worker')

@section('title', 'Profil Saya')

@section('content')
    <!-- Header Banner -->
    <section class="bg-[#0B1736] rounded-b-[32px] px-5 pt-5 pb-16 text-white">
        <h1 class="text-base font-extrabold tracking-tight">Profil Peserta</h1>
        <p class="text-[11px] text-blue-200/80 mt-0.5">Informasi akun dan pengaturan keamanan</p>
    </section>

    <div class="px-4 -mt-10 space-y-4">
        <!-- Profile Card -->
        <div class="bg-white rounded-[24px] border border-slate-100 p-5 shadow-[0_10px_28px_rgba(11,23,54,0.08)]">
            <div class="flex items-center gap-3.5 pb-4 border-b border-slate-100">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-[#0B1736] to-blue-700 text-white text-lg font-extrabold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-base font-extrabold text-slate-900 truncate">{{ $user->name }}</h2>
                    <div class="text-xs text-slate-400 truncate">{{ $user->email }}</div>
                    <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[10px] font-bold uppercase">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
            </div>

            <div class="pt-4 space-y-2.5 text-xs">
                <div class="flex justify-between gap-4">
                    <span class="text-slate-400">Asal / Divisi</span>
                    <span class="font-semibold text-slate-800 text-right">{{ $user->institution_or_division ?: '-' }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-slate-400">Kebijakan Kerja</span>
                    <span class="font-semibold text-slate-800 text-right">{{ $user->workPolicy?->name ?? 'WFO Reguler' }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-slate-400">Jam Kerja</span>
                    <span class="font-mono font-semibold text-slate-800">
                        {{ substr($user->workPolicy?->start_time ?? '08:00:00', 0, 5) }}&ndash;{{ substr($user->workPolicy?->end_time ?? '17:00:00', 0, 5) }} WIB
                    </span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-slate-400">Lokasi Kantor</span>
                    <span class="font-semibold text-slate-800 text-right">{{ $user->officeLocation?->name ?? 'Semua Lokasi Aktif' }}</span>
                </div>
            </div>
        </div>

        <!-- Update Phone & Password -->
        <form method="POST" action="{{ route('worker.profile.update') }}" class="bg-white rounded-[24px] border border-slate-200/70 p-5 shadow-xs space-y-4 text-xs">
            @csrf
            @method('PUT')
            <h2 class="text-sm font-bold text-slate-900">Perbarui Kontak &amp; Password</h2>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">No. HP / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812..." class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-3">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ganti Password (Opsional)</div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" placeholder="Isi jika ingin ganti password" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Password Baru</label>
                    <input type="password" name="new_password" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="new_password_confirmation" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                </div>
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#0B1736] hover:bg-blue-950 text-white font-bold py-3 transition cursor-pointer">
                Simpan Perubahan
            </button>
        </form>

        <!-- Logout Button -->
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full rounded-2xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-xs py-3.5 transition flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <span>Keluar dari Akun</span>
            </button>
        </form>
    </div>
@endsection
