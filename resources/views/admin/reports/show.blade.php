@extends('layouts.admin')

@section('title', 'Rincian Kehadiran — '.$user->name)

@section('content')
    <!-- Top Participant Summary Header -->
    <section class="bg-white rounded-2xl border border-blue-100/80 p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <div class="w-13 h-13 rounded-2xl bg-[#0a1636] text-white text-base font-extrabold flex items-center justify-center shrink-0">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-slate-900">{{ $user->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[10px] font-bold uppercase">
                        {{ $user->role === 'magang' ? 'Magang Hub' : $user->role }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">
                        @if ($isCustomRange ?? false)
                            {{ $periodRange }}
                        @else
                            {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }} ({{ $periodRange }})
                        @endif
                    </span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ $user->institution_or_division ?? '-' }} &bull; {{ $user->email }}
                </div>
            </div>
        </div>

        @php
            $showBackParams = array_filter([
                'month' => $month,
                'year' => $year,
                'start_date' => ($isCustomRange ?? false) ? ($startDate ?? null) : null,
                'end_date' => ($isCustomRange ?? false) ? ($endDate ?? null) : null,
            ], fn ($v) => $v !== null && $v !== '');
        @endphp
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.reports.index', $showBackParams) }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 transition">
                &larr; Kembali ke Rekap
            </a>
            <a href="{{ route('admin.reports.print', array_merge($showBackParams, ['search' => $user->email])) }}" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-4 py-2.5 transition">
                Cetak PDF Peserta
            </a>
        </div>
    </section>

    @if ($summaryRow)
        <section class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 text-xs">
            <div class="bg-white rounded-2xl border border-amber-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Terlambat</div>
                <div class="mt-1.5 text-lg font-extrabold font-mono text-amber-600">{{ $summaryRow['late_minutes'] }} menit</div>
            </div>
            <div class="bg-white rounded-2xl border border-blue-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Hari Kerja</div>
                <div class="mt-1.5 text-lg font-extrabold font-mono text-blue-700">{{ $summaryRow['present'] }} hr</div>
            </div>
            <div class="bg-white rounded-2xl border border-blue-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Jam Kerja</div>
                <div class="mt-1.5 text-sm font-extrabold font-mono text-slate-900">{{ intdiv($summaryRow['work_minutes'], 60) }} jam {{ $summaryRow['work_minutes'] % 60 }} menit</div>
            </div>
            <div class="bg-white rounded-2xl border border-indigo-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Jam Lembur</div>
                <div class="mt-1.5 text-sm font-extrabold font-mono text-indigo-700">{{ intdiv($summaryRow['overtime_minutes'], 60) }} jam {{ $summaryRow['overtime_minutes'] % 60 }} menit</div>
            </div>
            <div class="bg-white rounded-2xl border border-sky-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Sakit</div>
                <div class="mt-1.5 text-lg font-extrabold font-mono text-sky-700">{{ $summaryRow['sick_days'] }} hr</div>
            </div>
            <div class="bg-white rounded-2xl border border-indigo-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Izin</div>
                <div class="mt-1.5 text-lg font-extrabold font-mono text-indigo-600">{{ $summaryRow['permit_days'] }} hr</div>
            </div>
            <div class="bg-white rounded-2xl border border-rose-100/80 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">Alpa</div>
                <div class="mt-1.5 text-lg font-extrabold font-mono text-rose-600">{{ $summaryRow['alpha'] }} hr</div>
            </div>
        </section>
    @endif

    <!-- Day-by-Day Audit Table -->
    <div class="flex-1 bg-white rounded-2xl border border-blue-100/80 p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Rincian Kehadiran Harian</h3>
        </div>

        <table class="w-full text-left text-xs border-separate border-spacing-0 min-w-[880px]">
            <thead>
                <tr class="bg-blue-50/75 text-blue-950/70 font-bold uppercase tracking-wider text-[10px]">
                    <th class="py-3 pl-4 pr-3 rounded-l-xl">Tanggal</th>
                    <th class="py-3 px-3">Status Hari</th>
                    <th class="py-3 px-3">Masuk &ndash; Pulang</th>
                    <th class="py-3 px-3 text-center">Durasi</th>
                    <th class="py-3 px-3 text-center">Kedisiplinan</th>
                    <th class="py-3 px-3">Catatan / Logbook</th>
                    <th class="py-3 pl-3 pr-4 rounded-r-xl text-right">Periksa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($dailyLogs as $log)
                    @php
                        $att = $log['attendance'];
                        $badge = match ($log['dayState']) {
                            'approved' => ['Hadir (Disetujui)', 'bg-emerald-50 text-emerald-700'],
                            'pending' => ['Menunggu Verifikasi', 'bg-amber-50 text-amber-700'],
                            'rejected' => ['Ditolak', 'bg-rose-50 text-rose-600'],
                            'sick' => ['Sakit', 'bg-sky-50 text-sky-700'],
                            'permit' => ['Izin', 'bg-indigo-50 text-indigo-700'],
                            'alpha' => ['Alpa', 'bg-rose-100 text-rose-700'],
                            'holiday' => ['Libur: '.($log['override']?->name ?? 'Nasional'), 'bg-rose-50/70 text-rose-500'],
                            'weekend' => ['Libur Akhir Pekan', 'bg-slate-100 text-slate-400'],
                            default => ['Belum Berjalan', 'bg-slate-50 text-slate-400'],
                        };
                    @endphp
                    <tr class="{{ in_array($log['dayState'], ['holiday', 'weekend']) ? 'bg-slate-50/40' : 'hover:bg-blue-50/25' }} transition">
                        <td class="py-3 pl-4 pr-3 font-mono text-[11px] font-semibold {{ in_array($log['dayState'], ['holiday', 'weekend']) ? 'text-rose-500' : 'text-slate-800' }}">
                            {{ $log['date']->translatedFormat('D, d M Y') }}
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $badge[1] }}">
                                {{ $badge[0] }}
                            </span>
                        </td>
                        <td class="py-3 px-3 font-mono text-[11px] text-slate-700">
                            @if ($att)
                                <div class="inline-flex items-center gap-1">
                                    <span>{{ $att->check_in_at?->format('H:i') ?? '-' }}</span>
                                    @if ($att->check_in_edited_at)
                                        <span title="Jam masuk telah diedit admin ({{ $att->check_in_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-amber-100 text-amber-700 text-[9px] font-extrabold leading-none">!</span>
                                    @endif
                                    <button
                                        type="button"
                                        title="Edit Jam Masuk"
                                        onclick="openEditTimesModal({
                                            action: '{{ route('admin.attendances.update-times', $att) }}',
                                            name: @js($user->name),
                                            date: @js($log['date']->translatedFormat('d M Y')),
                                            checkIn: '{{ $att->check_in_at?->format('H:i') ?? '' }}',
                                            checkOut: '{{ $att->check_out_at?->format('H:i') ?? '' }}',
                                            focusField: 'in'
                                        })"
                                        class="w-4 h-4 rounded text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                    <span class="text-slate-400">&rarr;</span>
                                    <span>{{ $att->check_out_at?->format('H:i') ?? 'Belum pulang' }}</span>
                                    @if ($att->check_out_edited_at)
                                        <span title="Jam keluar telah diedit admin ({{ $att->check_out_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-amber-100 text-amber-700 text-[9px] font-extrabold leading-none">!</span>
                                    @endif
                                    <button
                                        type="button"
                                        title="Edit Jam Keluar"
                                        onclick="openEditTimesModal({
                                            action: '{{ route('admin.attendances.update-times', $att) }}',
                                            name: @js($user->name),
                                            date: @js($log['date']->translatedFormat('d M Y')),
                                            checkIn: '{{ $att->check_in_at?->format('H:i') ?? '' }}',
                                            checkOut: '{{ $att->check_out_at?->format('H:i') ?? '' }}',
                                            focusField: 'out'
                                        })"
                                        class="w-4 h-4 rounded text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                </div>
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-[11px]">
                            {{ $att?->work_duration_minutes !== null ? floor($att->work_duration_minutes / 60).'j '.($att->work_duration_minutes % 60).'m' : '-' }}
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if ($att)
                                @if ($att->check_in_status === 'late')
                                    <span class="text-[11px] font-semibold text-amber-600">Telat {{ $att->late_minutes }} mnt</span>
                                @elseif ($att->check_in_status === 'grace')
                                    <span class="text-[11px] font-semibold text-sky-700">Toleransi</span>
                                @else
                                    <span class="text-[11px] font-semibold text-emerald-600">Tepat Waktu</span>
                                @endif
                            @else
                                <span class="text-slate-300">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-[11px] text-slate-600 max-w-xs truncate">
                            {{ $att?->logbook_note ?? $log['leave']?->reason ?? '-' }}
                        </td>
                        <td class="py-3 pl-3 pr-4 text-right">
                            @if ($att)
                                <a href="{{ route('admin.attendances.show', $att) }}" class="text-blue-700 hover:underline font-semibold text-[11px]">
                                    Foto &amp; GPS
                                </a>
                            @else
                                <span class="text-slate-300">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('admin.attendances._edit_times_modal')
@endsection
