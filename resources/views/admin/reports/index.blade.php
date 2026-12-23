@extends('layouts.admin')

@section('title', 'Rekap Kehadiran Bulanan')

@section('content')
    <!-- Filter & Print Toolbar -->
    <div class="relative z-20 bg-white rounded-2xl border border-blue-100/80 p-4 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-wrap items-center justify-between gap-3 text-xs">
        <form method="GET" action="{{ route('admin.reports.index') }}" data-realtime-filter class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-1.5 rounded-xl bg-slate-50 border border-slate-200/70 px-2.5 py-1">
                <span class="text-[11px] font-semibold text-slate-400">Dari</span>
                <input type="date" name="start_date" value="{{ $startDate }}" class="bg-transparent py-1 font-medium text-slate-700 focus:outline-none">
                <span class="text-[11px] font-semibold text-slate-400">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="bg-transparent py-1 font-medium text-slate-700 focus:outline-none">
            </div>
            <select name="role" class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 font-medium text-slate-700">
                <option value="">Semua Role</option>
                <option value="pkl" @selected($role === 'pkl')>PKL</option>
                <option value="magang" @selected($role === 'magang')>Magang Hub</option>
                <option value="freelancer" @selected($role === 'freelancer')>Freelancer</option>
            </select>
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama / divisi..."
                class="w-48 rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-slate-700 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-blue-700"
            >
            <a href="{{ route('admin.reports.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-2 transition">
                Reset
            </a>
        </form>

        <div class="relative shrink-0">
            <button
                type="button"
                onclick="toggleDropdown('printMenu')"
                class="inline-flex items-center gap-2 bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-5 py-2.5 rounded-xl shadow-sm transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                </svg>
                <span>Cetak PDF</span>
                <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            @php
                $basePrintParams = array_filter([
                    'month' => $month,
                    'year' => $year,
                    'search' => $search,
                    'start_date' => $isCustomRange ? $startDate : null,
                    'end_date' => $isCustomRange ? $endDate : null,
                ], fn ($v) => $v !== null && $v !== '');
            @endphp
            <div id="printMenu" class="hidden absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-slate-200/80 p-2 shadow-xl z-50">
                <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pilih Kategori Cetak</div>
                <a href="{{ route('admin.reports.print', $basePrintParams) }}" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-blue-50 hover:text-blue-800 transition">
                    <span>Cetak Semua</span>
                    <span class="text-[10px] text-slate-400">Per Kelompok</span>
                </a>
                <a href="{{ route('admin.reports.print', array_merge($basePrintParams, ['role' => 'pkl'])) }}" class="block rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-800 transition">
                    Cetak Siswa PKL
                </a>
                <a href="{{ route('admin.reports.print', array_merge($basePrintParams, ['role' => 'magang'])) }}" class="block rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-800 transition">
                    Cetak Magang Hub
                </a>
                <a href="{{ route('admin.reports.print', array_merge($basePrintParams, ['role' => 'freelancer'])) }}" class="block rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-800 transition">
                    Cetak Freelancer
                </a>
            </div>
        </div>
    </div>

    @php
        $onTimeRatePct = $totals['present'] > 0 ? round(($totals['on_time'] / $totals['present']) * 100, 1) : 0.0;
        $expectedTotalDays = max(1, $totals['participants'] * $totals['effective_work_days']);
        $overallAttendancePct = $totals['participants'] > 0 && $totals['effective_work_days'] > 0
            ? round(($totals['present'] / $expectedTotalDays) * 100, 1)
            : 0.0;
    @endphp
    <!-- Colorful Executive KPI Strip -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-blue-100/80 border-t-2 border-t-blue-600 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Hari Kerja &amp; Peserta</span>
                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold">
                    {{ $periodRange }}
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold font-mono text-slate-900">{{ $totals['effective_work_days'] }}</span>
                <span class="text-xs text-slate-400">hari kerja</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                Total peserta aktif: <strong class="text-blue-800">{{ $totals['participants'] }} orang</strong>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-emerald-100/80 border-t-2 border-t-emerald-500 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Total Kehadiran</span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                    Approved
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold font-mono text-emerald-700">{{ $totals['present'] }}</span>
                <span class="text-xs text-slate-400">hari hadir</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                Disetujui: <strong class="text-emerald-700">{{ $totals['approved_present'] }} hari</strong>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-indigo-100/80 border-t-2 border-t-indigo-500 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Kedisiplinan Masuk</span>
                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                    Ketepatan
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold font-mono text-indigo-700">{{ $onTimeRatePct }}%</span>
                <span class="text-xs text-slate-500 font-semibold">tepat waktu</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                Tepat waktu: <strong class="text-emerald-600">{{ $totals['on_time'] }} hr</strong> · Terlambat: <strong class="text-amber-600">{{ $totals['late'] }} hr</strong>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-amber-100/80 border-t-2 border-t-amber-500 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Tingkat Kehadiran</span>
                <span class="px-2 py-0.5 rounded-full {{ $totals['pending_present'] > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} text-[10px] font-bold">
                    {{ $totals['pending_present'] > 0 ? $totals['pending_present'].' Pending' : 'Siap Rekap' }}
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold font-mono text-slate-900">{{ $overallAttendancePct }}%</span>
                <span class="text-xs text-slate-400">rata-rata hadir</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                Belum check-out: <strong class="text-amber-700">{{ $totals['missing_checkout'] }}</strong> &middot; Pending: <strong class="text-slate-800">{{ $totals['pending_present'] }}</strong>
            </div>
        </div>
    </section>

    <!-- Recap Table -->
    <div class="flex-1 flex flex-col justify-between bg-white rounded-2xl border border-blue-100/80 p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
        <table class="w-full text-left text-xs border-separate border-spacing-0 min-w-[920px]">
            <thead>
                <tr class="bg-blue-50/75 text-blue-950/70 font-bold uppercase tracking-wider text-[10px]">
                    <th class="py-3.5 pl-4 pr-3 rounded-l-xl">Peserta</th>
                    <th class="py-3.5 px-3 text-center">Terlambat</th>
                    <th class="py-3.5 px-3 text-center">Jam Kerja</th>
                    <th class="py-3.5 px-3 text-center">Jam Lembur</th>
                    <th class="py-3.5 px-3 text-center">Sakit</th>
                    <th class="py-3.5 px-3 text-center">Izin</th>
                    <th class="py-3.5 px-3 text-center">Alpa</th>
                    <th class="py-3.5 px-3 text-center">Hari Kerja</th>
                    <th class="py-3.5 pl-3 pr-4 rounded-r-xl text-right">Rincian</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($summary as $row)
                    <tr class="hover:bg-blue-50/40 transition">
                        <td class="py-3.5 pl-4 pr-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-100 to-sky-100 text-blue-900 text-[11px] font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($row['user']->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $row['user']->name }}</div>
                                    <div class="text-[10px] text-slate-400 uppercase">
                                        <span class="font-semibold text-blue-700">{{ $row['user']->role === 'magang' ? 'Magang Hub' : $row['user']->role }}</span>
                                        &middot; {{ $row['user']->institution_or_division ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono font-semibold {{ $row['late_minutes'] > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                            {{ $row['late_minutes'] }} menit
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono font-bold text-slate-900 whitespace-nowrap">
                            {{ intdiv($row['work_minutes'], 60) }} jam {{ $row['work_minutes'] % 60 }} menit
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono font-semibold whitespace-nowrap {{ $row['overtime_minutes'] > 0 ? 'text-indigo-700' : 'text-slate-400' }}">
                            {{ intdiv($row['overtime_minutes'], 60) }} jam {{ $row['overtime_minutes'] % 60 }} menit
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono font-semibold text-sky-700">
                            {{ $row['sick_days'] }}
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono font-semibold text-indigo-600">
                            {{ $row['permit_days'] }}
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            <span class="inline-flex items-center justify-center min-w-[26px] px-2 py-0.5 rounded-full font-mono font-bold {{ $row['alpha'] > 0 ? 'bg-rose-50 text-rose-600' : 'text-slate-400' }}">
                                {{ $row['alpha'] }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            <span class="inline-flex items-center justify-center min-w-[28px] px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 font-mono font-bold">
                                {{ $row['present'] }} hr
                            </span>
                        </td>
                        <td class="py-3.5 pl-3 pr-4 text-right">
                            <a
                                href="{{ route('admin.reports.show', array_filter(['user' => $row['user'], 'month' => $month, 'year' => $year, 'start_date' => $isCustomRange ? $startDate : null, 'end_date' => $isCustomRange ? $endDate : null], fn ($v) => $v !== null)) }}"
                                class="inline-flex items-center rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-[11px] font-semibold px-3 py-1.5 transition"
                            >
                                Rincian
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-slate-400">
                            Tidak ada data peserta untuk filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $summary->links('components.modern-pagination') }}
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[onclick="toggleDropdown(\'printMenu\')"]') && !e.target.closest('#printMenu')) {
            document.getElementById('printMenu')?.classList.add('hidden');
        }
    });
</script>
@endpush
