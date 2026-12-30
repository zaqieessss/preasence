@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $seasonalTheme = \App\Services\SeasonalThemeService::activeTheme();
        $seasonalMeta = \App\Services\SeasonalThemeService::meta($seasonalTheme);
    @endphp
    <!-- Row 1: Retained Dark Blue Welcome Banner -->
    <section class="relative overflow-hidden navy-welcome-banner rounded-2xl px-7 py-7 text-white shadow-[0_4px_10px_rgba(10,22,54,0.14)] flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        @if ($seasonalTheme)
            <div class="pointer-events-none absolute top-2.5 right-3 flex items-center gap-2 opacity-90">
                <span class="-rotate-6">@include('partials.seasonal-icon', ['name' => $seasonalMeta['banner_icons'][0], 'class' => 'w-8 h-8'])</span>
                <span class="rotate-[16deg]">@include('partials.seasonal-icon', ['name' => $seasonalMeta['banner_icons'][1], 'class' => 'w-7 h-7'])</span>
                <span class="rotate-12">@include('partials.seasonal-icon', ['name' => $seasonalMeta['banner_icons'][2], 'class' => 'w-5 h-5'])</span>
            </div>
        @endif
        <div class="max-w-2xl">
            <h1 class="text-2xl sm:text-[26px] font-bold tracking-tight">
                Selamat Datang, {{ auth()->user()->name }}
            </h1>
            <p class="text-sm text-blue-100/80 mt-2 leading-relaxed">
                Pusat kendali operasional presensi WFO PT Edrea Global Group. Pantau kehadiran PKL, Magang Hub, Freelancer, kuota toleransi, dan persetujuan check-in secara real-time.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a
                href="{{ route('admin.approvals.index', ['tab' => 'checkins']) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold px-5 py-3 shadow-xs transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Approve Check-in ({{ $pendingCheckinsCount }})</span>
            </a>

            <a
                href="{{ route('admin.users.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/10 text-white text-xs font-semibold px-5 py-3 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
                <span>Data Peserta</span>
            </a>

            <a
                href="{{ route('admin.attendances.index', ['add_manual' => 1]) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/25 text-emerald-100 text-xs font-semibold px-4 py-3 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Input Kehadiran</span>
            </a>
        </div>
    </section>

    <!-- Row 2: 4 Interactive Attendance Pulse Cards with Progress & Quick Links -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Pulse 1: Hadir Hari Ini + Progress -->
        <a href="{{ route('admin.attendances.index') }}" class="group relative overflow-hidden bg-white rounded-2xl border border-blue-100/80 border-t-2 border-t-blue-600 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] hover:shadow-md hover:border-blue-200 transition block">
            @if ($seasonalTheme)
                <div class="pointer-events-none absolute bottom-2 right-2.5 opacity-85 -rotate-6">
                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['kpi_icons'][0], 'class' => 'w-7 h-7'])
                </div>
            @endif
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Hadir WFO Hari Ini</span>
                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-800 font-bold tabular-nums">{{ $attendancePct }}%</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $presentCount }}</span>
                <span class="text-xs font-medium text-slate-400">dari {{ $totalParticipants }} peserta aktif</span>
            </div>
            <div class="mt-3 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full bg-blue-600 transition-all" style="width: {{ min(100, $attendancePct) }}%"></div>
            </div>
            <div class="mt-2.5 text-[11px] text-slate-500 flex items-center justify-between">
                <span>PKL, Magang Hub &amp; Freelancer</span>
                <span class="text-blue-700 font-semibold opacity-0 group-hover:opacity-100 transition">Detail &rarr;</span>
            </div>
        </a>

        <!-- Pulse 2: Masuk Tepat Waktu -->
        <a href="{{ route('admin.attendances.index', ['status' => 'on_time']) }}" class="group relative overflow-hidden bg-white rounded-2xl border border-emerald-100/80 border-t-2 border-t-emerald-500 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] hover:shadow-md hover:border-emerald-200 transition block">
            @if ($seasonalTheme)
                <div class="pointer-events-none absolute bottom-2 right-2.5 opacity-85 rotate-6">
                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['kpi_icons'][1], 'class' => 'w-7 h-7'])
                </div>
            @endif
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Masuk Tepat Waktu</span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold tabular-nums">{{ $onTimePct }}%</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $pureOnTimeToday }}</span>
                <span class="text-xs font-medium text-slate-400">peserta tepat waktu</span>
            </div>
            <div class="mt-3 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ min(100, $onTimePct) }}%"></div>
            </div>
            <div class="mt-2.5 text-[11px] text-slate-500 flex items-center justify-between">
                <span>Check-in &le; {{ substr($defaultPolicy?->start_time ?? '08:00:00', 0, 5) }} WIB</span>
                <span class="text-emerald-700 font-semibold opacity-0 group-hover:opacity-100 transition">Filter &rarr;</span>
            </div>
        </a>

        <!-- Pulse 3: Terlambat & Belum Absen -->
        <a href="{{ route('admin.attendances.index', ['status' => 'late']) }}" class="group relative overflow-hidden bg-white rounded-2xl border border-amber-100/80 border-t-2 border-t-amber-500 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] hover:shadow-md hover:border-amber-200 transition block">
            @if ($seasonalTheme)
                <div class="pointer-events-none absolute bottom-2 right-2.5 opacity-85">
                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['kpi_icons'][2], 'class' => 'w-7 h-7'])
                </div>
            @endif
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Terlambat &amp; Belum Absen</span>
                <span class="px-2 py-0.5 rounded-full {{ ($lateCount + $missingCount) > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} font-bold">
                    {{ $isWorkingDayToday ? 'Hari Kerja' : 'Libur' }}
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-3">
                <div>
                    <span class="text-3xl font-extrabold text-amber-600 tabular-nums">{{ $lateCount }}</span>
                    <span class="text-xs text-slate-400 ml-1">telat</span>
                </div>
                <span class="text-slate-200">/</span>
                <div>
                    <span class="text-3xl font-extrabold text-rose-600 tabular-nums">{{ $missingCount }}</span>
                    <span class="text-xs text-slate-400 ml-1">belum</span>
                </div>
            </div>
            <div class="mt-4 text-[11px] text-slate-500 flex items-center justify-between">
                <span>Rata-rata telat: <strong class="text-slate-800">{{ $avgLateMinutes }} mnt</strong> &middot; Izin: <strong>{{ $leaveCount }}</strong></span>
                <span class="text-amber-700 font-semibold opacity-0 group-hover:opacity-100 transition">Cek &rarr;</span>
            </div>
        </a>

        <!-- Pulse 4: Antrean Persetujuan -->
        <a href="{{ route('admin.approvals.index') }}" class="group relative overflow-hidden bg-white rounded-2xl border border-indigo-100/80 border-t-2 border-t-indigo-500 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] hover:shadow-md hover:border-indigo-200 transition block">
            @if ($seasonalTheme)
                <div class="pointer-events-none absolute bottom-2 right-2.5 opacity-85">
                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['kpi_icons'][3], 'class' => 'w-7 h-7'])
                </div>
            @endif
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>Menunggu Persetujuan</span>
                <span class="text-blue-700 group-hover:underline font-semibold">Kelola →</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-blue-800 tabular-nums">{{ $pendingCheckinsCount + $pendingCheckoutsCount + $pendingLeavesCount + $pendingCorrectionsCount }}</span>
                <span class="text-xs font-medium text-slate-400">permintaan pending</span>
            </div>
            <div class="mt-4 flex items-center gap-2 text-[11px] text-slate-500 truncate">
                <span><strong>{{ $pendingCheckinsCount }}</strong> in</span>
                <span>&middot;</span>
                <span><strong>{{ $pendingCheckoutsCount }}</strong> out</span>
                <span>&middot;</span>
                <span><strong>{{ $pendingLeavesCount }}</strong> izin</span>
                <span>&middot;</span>
                <span><strong>{{ $pendingCorrectionsCount }}</strong> koreksi</span>
            </div>
        </a>
    </section>

    <!-- Row 3: Stacked Discipline Chart + Interactive Quick Approval & Missing List -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Left (7 cols): Stacked Bar Chart Kedisiplinan -->
        <div class="relative overflow-hidden lg:col-span-7 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            @if ($seasonalTheme)
                <div class="pointer-events-none absolute bottom-2.5 right-3 flex items-center gap-1 opacity-75">
                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['corner_icons'][0], 'class' => 'w-5 h-5'])
                    @include('partials.seasonal-icon', ['name' => $seasonalMeta['corner_icons'][1], 'class' => 'w-4 h-4'])
                </div>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-sm font-bold text-slate-900">Grafik Kedisiplinan Harian</h2>

                <div class="inline-flex bg-slate-100 p-1 rounded-xl text-[11px] font-semibold">
                    <a href="{{ route('admin.dashboard', ['range' => '7days']) }}" class="px-3 py-1 rounded-lg transition {{ $range === '7days' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500' }}">7 Hari</a>
                    <a href="{{ route('admin.dashboard', ['range' => '14days']) }}" class="px-3 py-1 rounded-lg transition {{ $range === '14days' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500' }}">14 Hari</a>
                </div>
            </div>

            <div class="h-[276px]">
                <canvas id="disciplineChart"></canvas>
            </div>
        </div>

        <!-- Right (5 cols): Interactive Quick Check-in Approval + Missing Check-ins -->
        <div class="relative overflow-hidden lg:col-span-5 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-5">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-slate-900">Antrean Approve Check-in</h2>
                    <a href="{{ route('admin.approvals.index', ['tab' => 'checkins']) }}" class="text-xs font-semibold text-blue-700 hover:underline">
                        Semua ({{ $pendingCheckinsCount }}) →
                    </a>
                </div>

                <div class="space-y-2.5">
                    @forelse ($pendingCheckinsList as $item)
                        <div class="rounded-xl bg-slate-50/90 border border-slate-100 px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-slate-900 truncate">{{ $item->user->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-blue-50 text-blue-800 shrink-0">
                                        {{ $item->user->role === 'magang' ? 'Magang Hub' : $item->user->role }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Masuk {{ $item->check_in_at?->format('H:i') }} &middot;
                                    @if ($item->check_in_status === 'late')
                                        <span class="text-rose-600 font-semibold">Telat {{ $item->late_minutes }} mnt</span>
                                    @elseif ($item->check_in_status === 'grace')
                                        <span class="text-blue-700 font-semibold">Toleransi</span>
                                    @else
                                        <span class="text-emerald-600 font-semibold">Tepat Waktu</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('admin.attendances.show', $item) }}" title="Periksa Foto & GPS" class="w-7 h-7 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 inline-flex items-center justify-center transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </a>
                                <form method="POST" action="{{ route('admin.approvals.checkins.review', $item) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button
                                        type="submit"
                                        class="rounded-lg bg-[#0a1636] hover:bg-[#050b1c] text-white text-[11px] font-semibold px-3 py-1.5 transition cursor-pointer"
                                    >
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.approvals.checkins.review', $item) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="rejected">
                                    <button
                                        type="submit"
                                        data-confirm-title="Tolak Check-in?"
                                        data-confirm-message="Tolak check-in {{ $item->user->name }}? Peserta harus melakukan check-in ulang."
                                        data-confirm-label="Ya, Tolak"
                                        data-confirm-tone="danger"
                                        class="rounded-lg bg-white border border-slate-200 hover:bg-rose-50 text-rose-600 text-[11px] font-semibold px-2.5 py-1.5 transition cursor-pointer"
                                    >
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl bg-emerald-50/70 border border-emerald-100 p-4 text-center text-xs font-medium text-emerald-700">
                            Semua check-in sudah diverifikasi.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Belum Check-in Section -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-xs font-bold text-slate-800">Belum Check-in Hari Ini</span>
                    <span class="text-[11px] font-semibold {{ $missingCount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $missingCount }} orang
                    </span>
                </div>

                @if ($missingUsers->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($missingUsers as $mUser)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                {{ $mUser->name }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400">
                        {{ $isWorkingDayToday ? 'Semua peserta aktif sudah melakukan check-in hari ini.' : 'Hari ini bukan hari kerja WFO.' }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <!-- Row 4: Today's Logbook & Attendance Feed + Office/Team Summary (Stretched to match sidebar height) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 flex-1">
        <!-- Left (8 cols): Logbook & Kehadiran Hari Ini -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Presensi &amp; Logbook Hari Ini</h2>
                <a href="{{ route('admin.attendances.index') }}" class="text-xs font-semibold text-blue-700 hover:underline">Lihat Lengkap →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-separate border-spacing-0">
                    <thead>
                        <tr class="bg-slate-50/90 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <th class="py-3 pl-4 pr-4 rounded-l-xl">Peserta</th>
                            <th class="py-3 px-4">Masuk / Pulang</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Approval</th>
                            <th class="py-3 px-4">Logbook Harian</th>
                            <th class="py-3 pl-4 pr-4 rounded-r-xl text-right">Periksa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($todayAttendances as $att)
                            <tr class="hover:bg-blue-50/35 transition">
                                <td class="py-3.5 pl-4 pr-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-blue-50 text-[#0a1636] text-[11px] font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($att->user->name, 0, 2)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate">{{ $att->user->name }}</div>
                                            <div class="text-[10px] font-semibold text-blue-700 uppercase">
                                                {{ $att->user->role === 'magang' ? 'Magang Hub' : $att->user->role }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-mono tabular-nums text-slate-700 whitespace-nowrap">
                                    <span class="font-semibold text-slate-900">{{ $att->check_in_at?->format('H:i') ?? '-' }}</span>
                                    <span class="text-slate-300 mx-1">→</span>
                                    <span class="text-slate-500">{{ $att->check_out_at?->format('H:i') ?? 'Aktif' }}</span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if ($att->check_in_status === 'late')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-semibold text-[11px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Telat {{ $att->late_minutes }}m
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
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold capitalize {{ $att->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($att->approval_status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $att->approval_status === 'approved' ? 'bg-emerald-500' : ($att->approval_status === 'rejected' ? 'bg-rose-500' : 'bg-amber-500') }}"></span>
                                        {{ $att->approval_status === 'approved' ? 'Disetujui' : ($att->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                                    {{ $att->logbook_note ?: 'Sedang bekerja / belum check-out' }}
                                </td>
                                <td class="py-3.5 pl-4 pr-4 text-right whitespace-nowrap">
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
                                <td colspan="6" class="py-10 text-center text-slate-400">Belum ada data kehadiran hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right (4 cols): Office Geofencing, Team Roles & Quick Export -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-5">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-slate-900">Info Kantor &amp; Tim</h2>
                    <a href="{{ route('admin.settings.index') }}" class="text-xs font-semibold text-blue-700 hover:underline">Atur →</a>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-100 p-4 mb-4">
                    <div class="text-xs font-bold text-slate-900">{{ $primaryOffice?->name ?? 'Kantor Pusat' }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        Radius GPS: <strong class="text-blue-800">{{ $primaryOffice?->radius_meters ?? 100 }} meter</strong> &middot;
                        WFO {{ substr($defaultPolicy?->start_time ?? '08:00:00', 0, 5) }}–{{ substr($defaultPolicy?->end_time ?? '17:00:00', 0, 5) }}
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Siswa PKL</span>
                        <span class="font-bold text-slate-900">{{ $roleCounts['pkl'] }} peserta</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Magang Hub</span>
                        <span class="font-bold text-slate-900">{{ $roleCounts['magang'] }} peserta</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Freelancer</span>
                        <span class="font-bold text-slate-900">{{ $roleCounts['freelancer'] }} peserta</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="text-slate-500">Jam Kerja Kantor</span>
                        <span class="font-bold text-blue-800">{{ substr($defaultPolicy?->start_time ?? '08:00:00', 0, 5) }}&ndash;{{ substr($defaultPolicy?->end_time ?? '17:00:00', 0, 5) }} WIB</span>
                    </div>
                </div>
            </div>

            <a
                href="{{ route('admin.reports.print') }}"
                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold py-3 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                </svg>
                <span>Cetak Rekap Bulanan (PDF)</span>
            </a>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;

        const ctx = document.getElementById('disciplineChart').getContext('2d');

        const makeArea = (rgb) => {
            const g = ctx.createLinearGradient(0, 0, 0, 240);
            g.addColorStop(0, `rgba(${rgb}, 0.18)`);
            g.addColorStop(1, `rgba(${rgb}, 0.0)`);
            return g;
        };

        new window.Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Tepat Waktu (≤08:00)',
                        data: @json($chartOnTime),
                        borderColor: '#10b981',
                        backgroundColor: makeArea('16, 185, 129'),
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3.5,
                        pointHoverRadius: 5.5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#10b981',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Terlambat',
                        data: @json($chartLate),
                        borderColor: '#f59e0b',
                        backgroundColor: makeArea('245, 158, 11'),
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3.5,
                        pointHoverRadius: 5.5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#f59e0b',
                        pointBorderWidth: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'start',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 7,
                            font: { size: 11 },
                            color: '#64748b'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#ffffff',
                        titleColor: '#0f172a',
                        bodyColor: '#475569',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 10,
                        usePointStyle: true,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#94a3b8', font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: '#94a3b8', font: { size: 11 } },
                        grid: { color: '#f1f5f9' },
                        border: { display: false }
                    }
                }
            }
        });
    });
</script>
@endpush
