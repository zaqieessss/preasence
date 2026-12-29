@extends('layouts.admin')

@section('title', 'Detail User — '.$user->name)

@section('content')
    <!-- Top Profile Summary Card -->
    <section class="bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-[#0a1636] text-white text-xl font-extrabold flex items-center justify-center shrink-0">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl font-bold text-slate-900">{{ $user->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[11px] font-bold uppercase">
                        {{ $user->role === 'magang' ? 'Magang Hub' : $user->role }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="text-xs text-slate-500 mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span>{{ $user->email }}</span>
                    <span>&bull;</span>
                    <span class="font-mono">{{ $user->phone ?: 'No. HP belum diisi' }}</span>
                    <span>&bull;</span>
                    <span>{{ $user->institution_or_division ?: 'Asal / Divisi belum diisi' }}</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">
                    Kebijakan: <strong class="text-slate-600">{{ $user->workPolicy?->name ?? 'Default / Admin' }}</strong>
                    &middot; Lokasi: <strong class="text-slate-600">{{ $user->officeLocation?->name ?? 'Semua Lokasi Aktif' }}</strong>
                    &middot; Atasan: <strong class="text-slate-600">{{ $user->supervisor_name ?: ($user->supervisor?->name ?? 'Belum diisi') }}</strong>
                    &middot; Bergabung: <strong class="text-slate-600">{{ $user->created_at?->translatedFormat('d M Y') }}</strong>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 transition">
                ← Kembali
            </a>
            <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-5 py-2.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                </svg>
                <span>Edit Data User</span>
            </a>
        </div>
    </section>

    <!-- User Attendance Stats Cards -->
    <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <div class="text-[11px] font-semibold text-slate-400">Total Hadir</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1.5 font-mono">{{ $stats['total_present'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <div class="text-[11px] font-semibold text-slate-400">Tepat Waktu</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1.5 font-mono">{{ $stats['on_time'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <div class="text-[11px] font-semibold text-slate-400">Pakai Toleransi</div>
            <div class="text-2xl font-extrabold text-blue-700 mt-1.5 font-mono">{{ $stats['grace'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <div class="text-[11px] font-semibold text-slate-400">Terlambat</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1.5 font-mono">
                {{ $stats['late'] }} <span class="text-xs font-normal text-slate-400">({{ $stats['late_minutes'] }}m)</span>
            </div>
        </div>
        <div class="col-span-2 lg:col-span-1 bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <div class="text-[11px] font-semibold text-slate-400">Total Jam Kerja</div>
            <div class="text-2xl font-extrabold text-[#0a1636] mt-1.5 font-mono">
                {{ round($stats['work_minutes'] / 60, 1) }} <span class="text-xs font-normal text-slate-400">jam</span>
            </div>
        </div>
    </section>

    <!-- Attendance History Table (Stretched to match sidebar height) -->
    <section class="flex-1 flex flex-col justify-between bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] overflow-x-auto">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Kehadiran &amp; Logbook</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Catatan absensi WFO milik {{ $user->name }}</p>
                </div>
            </div>

            <table class="w-full text-left text-xs border-separate border-spacing-0">
                <thead>
                    <tr class="bg-slate-50/90 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 pl-4 pr-4 rounded-l-xl">Tanggal</th>
                        <th class="py-3.5 px-4">Masuk</th>
                        <th class="py-3.5 px-4">Pulang</th>
                        <th class="py-3.5 px-4">Status Masuk</th>
                        <th class="py-3.5 px-4">Approval</th>
                        <th class="py-3.5 px-4">Logbook Harian</th>
                        <th class="py-3.5 pl-4 pr-4 rounded-r-xl text-right">Periksa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentAttendances as $att)
                        <tr class="hover:bg-blue-50/35 transition">
                            <td class="py-4 pl-4 pr-4 font-semibold text-slate-900 whitespace-nowrap">
                                {{ $att->date->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-4 px-4 font-mono tabular-nums text-slate-700 whitespace-nowrap">
                                {{ $att->check_in_at?->format('H:i') ?? '-' }}
                            </td>
                            <td class="py-4 px-4 font-mono tabular-nums text-slate-700 whitespace-nowrap">
                                {{ $att->check_out_at?->format('H:i') ?? 'Belum Check-out' }}
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($att->check_in_status === 'late')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-semibold text-[11px]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Telat {{ $att->late_minutes }} mnt
                                    </span>
                                @elseif ($att->check_in_status === 'grace')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-semibold text-[11px]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                        Toleransi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tepat Waktu
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold capitalize {{ $att->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($att->approval_status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $att->approval_status === 'approved' ? 'Disetujui' : ($att->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-600 max-w-sm">
                                {{ $att->logbook_note ?: '-' }}
                            </td>
                            <td class="py-4 pl-4 pr-4 text-right whitespace-nowrap">
                                <a href="{{ route('admin.attendances.show', $att) }}" title="Periksa Check-in" class="w-8 h-8 rounded-xl bg-blue-50/80 hover:bg-blue-100 text-blue-700 inline-flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Peserta ini belum memiliki catatan kehadiran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $recentAttendances->links() }}
        </div>
    </section>
@endsection
