@extends('layouts.worker')

@section('title', 'Riwayat Kehadiran')

@section('content')
    <section class="bg-[#0B1736] rounded-b-[28px] px-5 pt-5 pb-7 text-white">
        <h1 class="text-base font-extrabold tracking-tight">Riwayat Kehadiran</h1>
        <p class="text-[11px] text-blue-200/80 mt-0.5">Rekap absensi masuk, pulang, dan logbook harian</p>
    </section>

    <div class="px-4 -mt-3 space-y-3.5">
        <!-- Filter Month / Year -->
        <form method="GET" action="{{ route('worker.attendances.index') }}" data-realtime-filter class="bg-white rounded-2xl border border-slate-200/70 p-3 shadow-xs flex items-center gap-2 text-xs">
            <select name="month" class="flex-1 rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 font-semibold text-slate-700">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($month === $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <input type="number" name="year" value="{{ $year }}" class="w-20 rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 font-semibold text-slate-700 text-center">
            <a href="{{ route('worker.attendances.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-2 transition">
                Reset
            </a>
        </form>

        <!-- 4 Mini Summary Pills -->
        <div class="grid grid-cols-4 gap-2 text-center">
            <div class="bg-white rounded-2xl p-2.5 border border-slate-200/70">
                <div class="text-[10px] text-slate-400 font-semibold">Hadir</div>
                <div class="text-sm font-extrabold text-slate-900 font-mono mt-0.5">{{ $summary['present'] }}</div>
            </div>
            <div class="bg-white rounded-2xl p-2.5 border border-emerald-200/70">
                <div class="text-[10px] text-emerald-600 font-semibold">Tepat</div>
                <div class="text-sm font-extrabold text-emerald-700 font-mono mt-0.5">{{ $summary['on_time'] }}</div>
            </div>
            <div class="bg-white rounded-2xl p-2.5 border border-blue-200/70">
                <div class="text-[10px] text-blue-700 font-semibold">Toleransi</div>
                <div class="text-sm font-extrabold text-blue-800 font-mono mt-0.5">{{ $summary['grace'] }}</div>
            </div>
            <div class="bg-white rounded-2xl p-2.5 border border-amber-200/70">
                <div class="text-[10px] text-amber-600 font-semibold">Telat</div>
                <div class="text-sm font-extrabold text-amber-700 font-mono mt-0.5">{{ $summary['late'] }}</div>
            </div>
        </div>

        <!-- Mobile Attendance List -->
        <div class="space-y-2.5">
            @forelse ($attendances as $att)
                @php
                    $dur = $att->work_duration_minutes !== null ? min((int) $att->work_duration_minutes, 540) : null;
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-slate-900">{{ $att->date->translatedFormat('D, d M Y') }}</span>
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $att->check_in_status === 'on_time' ? 'bg-emerald-50 text-emerald-700' : ($att->check_in_status === 'late' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-800') }}">
                                {{ $att->check_in_status === 'on_time' ? 'Tepat' : ($att->check_in_status === 'late' ? 'Telat '.$att->late_minutes.'m' : 'Toleransi') }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $att->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($att->approval_status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                                {{ $att->approval_status }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-600 bg-slate-50 rounded-xl px-3 py-2">
                        <div>
                            Masuk: <strong class="font-mono text-slate-900">{{ $att->check_in_at?->format('H:i') ?? '-' }}</strong>
                        </div>
                        <div>
                            Pulang: <strong class="font-mono text-slate-900">{{ $att->check_out_at?->format('H:i') ?? '-' }}</strong>
                        </div>
                        <div>
                            Durasi: <strong class="font-mono text-slate-900">{{ $dur !== null ? intdiv($dur, 60).'j '.($dur % 60).'m' : '-' }}</strong>
                        </div>
                    </div>

                    @if ($att->logbook_note)
                        <p class="text-[11px] text-slate-500 leading-relaxed">{{ $att->logbook_note }}</p>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200/70 p-8 text-center text-xs text-slate-400">
                    Belum ada data kehadiran untuk bulan ini.
                </div>
            @endforelse
        </div>
    </div>
@endsection
