@extends('layouts.worker')

@section('title', 'Beranda & Absen')

@section('content')
    @php
        $hour = now()->hour;
        $greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
        $isRejectedToday = $todayAttendance && $todayAttendance->approval_status === 'rejected';
        $canCheckIn = $isWorkingDayToday && (! $todayAttendance || $isRejectedToday);
        $canCheckOut = $isWorkingDayToday && $todayAttendance && ! $todayAttendance->check_out_at && ! $isRejectedToday;
        $isDoneToday = $todayAttendance && $todayAttendance->check_out_at && ! $isRejectedToday;
    @endphp

    <!-- Top Solid Deep-Blue Hanging Banner (Matching Mobile APK) -->
    <section class="bg-[#0B1736] rounded-b-[32px] px-5 pt-5 pb-20 text-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm">
                    <img src="{{ asset('images/company-logo.png') }}" alt="Preasence" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="text-sm font-extrabold tracking-wide uppercase leading-none">
                        P<span class="text-sky-300">REA</span>SENCE
                    </div>
                    <div class="text-[10px] text-blue-200/75 mt-0.5">PT Edrea Global Group</div>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-white/10 border border-white/10 text-[10px] font-semibold text-sky-100">
                {{ $today->translatedFormat('D, d M') }}
            </span>
        </div>
    </section>

    <!-- Overlapping White Welcome Card -->
    <section class="-mt-14 mx-4 bg-white rounded-[24px] p-5 shadow-[0_10px_28px_rgba(11,23,54,0.10)] border border-slate-100">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#0B1736] to-blue-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0 shadow-sm">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-slate-400">{{ $greeting }},</div>
                    <h1 class="text-base font-extrabold text-slate-900 truncate">{{ $user->name }}</h1>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[10px] font-bold uppercase">
                            {{ $user->roleLabel() }}
                        </span>
                        @if ($user->institution_or_division)
                            <span class="text-[10px] text-slate-400 truncate max-w-[140px]">{{ $user->institution_or_division }}</span>
                        @endif
                    </div>
                </div>
            </div>

            @if ($todayAttendance)
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $todayAttendance->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($todayAttendance->approval_status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                    {{ $todayAttendance->approval_status }}
                </span>
            @else
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold shrink-0">
                    Belum Absen
                </span>
            @endif
        </div>

        <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <div class="flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-mono font-semibold text-slate-700">
                    {{ substr($policy?->start_time ?? '08:00:00', 0, 5) }}&ndash;{{ substr($policy?->end_time ?? '17:00:00', 0, 5) }} WIB
                </span>
            </div>
            <div class="flex items-center gap-1 text-right truncate max-w-[170px]">
                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
                <span class="truncate font-medium text-slate-600">{{ $office?->name ?? 'Kantor Pusat' }}</span>
            </div>
        </div>

        @php
            $statusPillClass = ! $isWorkingDayToday
                ? 'bg-sky-50 text-sky-700'
                : ($isRejectedToday
                    ? 'bg-rose-50 text-rose-600'
                    : ($isDoneToday
                        ? 'bg-emerald-50 text-emerald-700'
                        : ($canCheckOut ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700')));
            $statusPillText = ($isOnLeaveToday ?? false)
                ? ('Sedang '.(($approvedLeaveToday?->type === 'sick') ? 'Sakit' : 'Izin').' (Disetujui) • Tidak wajib check-in')
                : (! $isWorkingDayToday
                    ? ($isHolidayToday ? 'Hari Libur: '.($todayHoliday?->name ?? 'Libur Nasional') : 'Akhir Pekan • Tidak wajib check-in')
                    : ($isRejectedToday
                        ? 'Ditolak Admin • Silakan kirim ulang foto check-in'
                        : ($isDoneToday
                            ? 'Selesai • Masuk '.$todayAttendance->check_in_at?->format('H:i').' & Pulang '.$todayAttendance->check_out_at?->format('H:i')
                            : ($canCheckOut
                                ? 'Sudah Check-in pukul '.$todayAttendance->check_in_at?->format('H:i').' WIB'
                                : 'Belum Check-in • Ambil foto & GPS di bawah'))));
        @endphp
        <div class="mt-3 rounded-2xl px-3.5 py-2.5 text-[11px] font-semibold {{ $statusPillClass }}">
            {{ $statusPillText }}
        </div>
    </section>

    <!-- Panel Informasi Bulan Ini (Masuk & Terlambat — Matching Mobile APK) -->
    <section class="mx-4 mt-4 grid grid-cols-2 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/70 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Masuk Bulan Ini</span>
                <span class="w-7 h-7 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold font-mono text-slate-900">{{ $monthStats['present'] }}</span>
                <span class="text-[11px] text-slate-400 font-medium">hari hadir</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/70 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Terlambat</span>
                <span class="w-7 h-7 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold font-mono text-amber-600">{{ $monthStats['late'] }}</span>
                <span class="text-[11px] text-slate-400 font-medium">kali ({{ $monthStats['late_minutes'] }}m)</span>
            </div>
        </div>
    </section>

    <!-- Check-in / Check-out Live Camera + GPS Card -->
    <section id="attendance-action" class="mx-4 mt-4 bg-white rounded-[24px] p-5 border border-slate-200/70 shadow-xs">
        @if (! $isWorkingDayToday)
            <div class="text-center py-6">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                </div>
                @if ($isOnLeaveToday ?? false)
                    <span class="inline-block mb-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold uppercase">
                        {{ $approvedLeaveToday?->type === 'sick' ? 'Sakit (Disetujui)' : 'Izin (Disetujui)' }}
                    </span>
                    <h2 class="text-sm font-bold text-slate-900">
                        Anda Sedang {{ $approvedLeaveToday?->type === 'sick' ? 'Sakit' : 'Izin' }} Hari Ini
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Anda tidak wajib melakukan check-in hari ini.</p>
                @else
                    @if ($isHolidayToday)
                        <span class="inline-block mb-1.5 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[10px] font-bold uppercase">
                            Hari Libur Nasional
                        </span>
                    @endif
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ $isHolidayToday ? ($todayHoliday?->name ?? 'Hari Libur Nasional') : 'Akhir Pekan (Sabtu / Minggu)' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Anda tidak wajib melakukan check-in hari ini. Selamat beristirahat!</p>
                @endif
            </div>
        @elseif ($isDoneToday)
            <div class="text-center py-3">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h2 class="text-sm font-bold text-slate-900">Presensi Hari Ini Selesai</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Masuk <strong class="font-mono text-slate-800">{{ $todayAttendance->check_in_at?->format('H:i') }}</strong> &bull;
                    Pulang <strong class="font-mono text-slate-800">{{ $todayAttendance->check_out_at?->format('H:i') }} WIB</strong>
                </p>
            </div>
        @endif

        @if (($isDoneToday || ! $isWorkingDayToday) && ($canOvertime ?? false))
            <div class="mt-4 pt-4 border-t border-slate-100">
                @if ($todayOvertime && $todayOvertime->check_out_at)
                    <div class="rounded-2xl bg-indigo-50/70 border border-indigo-200/70 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-indigo-950">Lembur Hari Ini Selesai</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $todayOvertime->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $todayOvertime->status }}
                            </span>
                        </div>
                        <div class="text-[11px] font-mono text-indigo-900">
                            Aktual: <strong>{{ $todayOvertime->check_in_at?->format('H:i') }} &rarr; {{ $todayOvertime->check_out_at?->format('H:i') }} WIB</strong>
                            ({{ intdiv($todayOvertime->overtime_minutes, 60) }} jam {{ $todayOvertime->overtime_minutes % 60 }} menit)
                        </div>
                        @if (! $todayOvertime->proof_attachment && $todayOvertime->status === 'pending' && ! $todayOvertime->isProofExpired())
                            <form method="POST" action="{{ route('worker.requests.overtimes.proof', $todayOvertime) }}" enctype="multipart/form-data" class="pt-2 border-t border-indigo-200/60 flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="file" name="proof_attachment" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="flex-1 min-w-[160px] text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:bg-white file:text-indigo-800 file:font-semibold">
                                <button type="submit" class="rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white text-[11px] font-semibold px-3 py-1.5 cursor-pointer">
                                    Upload Bukti WA (sisa {{ $todayOvertime->proofDaysRemaining() ?? 3 }} hr)
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    @php
                        $isFinishingOvertime = $todayOvertime && $todayOvertime->check_in_at && ! $todayOvertime->check_out_at;
                        $hasPlannedOvertime = $todayOvertime && ! $todayOvertime->check_in_at;
                    @endphp

                    @if (! $isFinishingOvertime)
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <div>
                                <h3 class="text-sm font-bold text-indigo-950">
                                    {{ $hasPlannedOvertime ? 'Mulai Lembur Terencana' : 'Lembur Setelah Jam Kerja' }}
                                </h3>
                                <p class="text-[11px] text-slate-400">
                                    {{ $hasPlannedOvertime ? 'Ambil foto selfie & GPS untuk memulai lembur hari ini.' : 'Isi form pengajuan & ambil foto GPS untuk mulai lembur.' }}
                                </p>
                            </div>
                            <button type="button" onclick="document.getElementById('overtimeActionWrap').classList.toggle('hidden')" class="rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3.5 py-2 transition cursor-pointer shrink-0">
                                {{ $hasPlannedOvertime ? 'Mulai Lembur' : '+ Mulai Lembur' }}
                            </button>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <div>
                                <h3 class="text-sm font-bold text-indigo-950">Sedang Lembur (Sejak {{ $todayOvertime->check_in_at->format('H:i') }} WIB)</h3>
                                <p class="text-[11px] text-slate-500">Estimasi selesai: {{ $todayOvertime->end_time ? substr($todayOvertime->end_time, 0, 5) : '-' }} WIB &bull; Atasan: {{ $todayOvertime->supervisor_name }}</p>
                            </div>
                            <span id="gpsStatusBadge" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold shrink-0">
                                Mendeteksi GPS...
                            </span>
                        </div>
                    @endif

                    <div id="overtimeActionWrap" class="{{ $isFinishingOvertime || $hasPlannedOvertime || $errors->any() ? '' : 'hidden' }} space-y-3.5">
                        @if ($isFinishingOvertime && ! $todayOvertime->proof_attachment && ! $todayOvertime->isProofExpired())
                            <form method="POST" action="{{ route('worker.requests.overtimes.proof', $todayOvertime) }}" enctype="multipart/form-data" class="rounded-2xl bg-amber-50/80 border border-amber-200/70 p-3 flex flex-wrap items-center gap-2">
                                @csrf
                                <div class="w-full text-[11px] font-semibold text-amber-800">Bukti Chat WA Atasan belum diunggah (maks. 3 hari, sisa {{ $todayOvertime->proofDaysRemaining() ?? 3 }} hari):</div>
                                <input type="file" name="proof_attachment" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="flex-1 min-w-[160px] text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:bg-white file:text-amber-800 file:font-semibold">
                                <button type="submit" class="rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold px-3 py-1.5 cursor-pointer">
                                    Upload Bukti WA
                                </button>
                            </form>
                        @endif

                        <form
                            method="POST"
                            action="{{ $isFinishingOvertime ? route('worker.overtimes.finish', $todayOvertime) : route('worker.overtimes.start') }}"
                            enctype="multipart/form-data"
                            onsubmit="return validateAttendanceSubmit()"
                            class="space-y-3"
                        >
                            @csrf
                            <input type="hidden" name="latitude" id="checkInLat">
                            <input type="hidden" name="longitude" id="checkInLng">
                            <input type="hidden" name="photo_data" id="checkInPhotoData">

                            @if ($hasPlannedOvertime)
                                <input type="hidden" name="overtime_request_id" value="{{ $todayOvertime->id }}">
                                <div class="rounded-2xl bg-indigo-50/70 border border-indigo-200/70 p-3 text-xs space-y-1">
                                    <div class="font-bold text-indigo-950">Atasan: {{ $todayOvertime->supervisor_name }} &bull; Estimasi selesai: {{ substr((string) $todayOvertime->end_time, 0, 5) }} WIB</div>
                                    <div class="text-slate-600">{{ $todayOvertime->reason }}</div>
                                </div>
                            @elseif (! $isFinishingOvertime)
                                <div class="rounded-2xl bg-indigo-50/70 border border-indigo-200/70 p-3.5 space-y-2.5 text-xs">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-[10px] font-semibold uppercase tracking-wider text-indigo-900/70 mb-1">Tanggal Lembur</label>
                                            <input type="date" value="{{ $today->toDateString() }}" readonly class="w-full rounded-xl bg-slate-100 border border-indigo-200 px-3 py-2 text-xs text-slate-600">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold uppercase tracking-wider text-indigo-900/70 mb-1">Estimasi Jam Selesai</label>
                                            <input type="time" name="end_time" value="{{ old('end_time', '19:00') }}" required class="w-full rounded-xl bg-white border border-indigo-200 px-3 py-2 text-xs font-mono font-bold text-slate-900">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold uppercase tracking-wider text-indigo-900/70 mb-1">Nama Atasan</label>
                                        <input type="text" name="supervisor_name" value="{{ old('supervisor_name') }}" maxlength="120" required placeholder="Ketik nama atasan langsung..." class="w-full rounded-xl bg-white border border-indigo-200 px-3 py-2 text-xs text-slate-800">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold uppercase tracking-wider text-indigo-900/70 mb-1">Alasan Lembur</label>
                                        <textarea name="reason" rows="2" required placeholder="Pekerjaan yang diselesaikan saat lembur..." class="w-full rounded-xl bg-white border border-indigo-200 px-3 py-2 text-xs text-slate-800">{{ old('reason') }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold uppercase tracking-wider text-indigo-900/70 mb-1">Bukti Chat WA Atasan (Opsional, maks. 3 hari)</label>
                                        <input type="file" name="proof_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:bg-white file:text-indigo-800 file:font-semibold">
                                    </div>
                                </div>
                            @endif

                            <div class="relative rounded-2xl overflow-hidden bg-slate-900 aspect-[4/3] flex items-center justify-center">
                                <video id="cameraVideo" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
                                <img id="capturedPreview" src="" alt="Preview Foto" class="hidden w-full h-full object-cover">
                                <canvas id="cameraCanvas" class="hidden"></canvas>
                                <div id="cameraFallback" class="hidden text-center px-5 text-white">
                                    <p class="text-xs font-semibold">Kamera browser tidak aktif / belum diizinkan.</p>
                                </div>
                                <div id="cameraControls" class="absolute bottom-2.5 inset-x-2.5 flex items-center justify-between gap-2">
                                    <span id="gpsCoordsText" class="px-2.5 py-1 rounded-xl bg-slate-950/75 text-white font-mono text-[10px] truncate max-w-[190px]">
                                        GPS: Menunggu...
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" id="captureBtn" onclick="captureSelfie()" class="rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold px-3.5 py-2 shadow-sm transition cursor-pointer">
                                            Ambil Foto
                                        </button>
                                        <button type="button" id="retakeBtn" onclick="retakeSelfie()" class="hidden rounded-xl bg-white/95 text-slate-900 text-xs font-semibold px-3.5 py-2 shadow-sm transition cursor-pointer">
                                            Ulangi
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" onclick="refreshGps()" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3.5 py-2.5 transition cursor-pointer shrink-0">
                                    Refresh GPS
                                </button>
                                <button type="submit" class="flex-1 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold py-2.5 px-4 shadow-sm transition cursor-pointer">
                                    {{ $isFinishingOvertime ? 'Kirim Selesai Lembur' : 'Kirim Mulai Lembur' }}
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        @if ($isWorkingDayToday && ! $isDoneToday)
            @if ($isRejectedToday)
                <div class="mb-3.5 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700">
                    <div class="font-bold">Check-in Sebelumnya Ditolak Admin</div>
                    @if ($todayAttendance->approval_note)
                        <div class="text-[11px] mt-0.5">{{ $todayAttendance->approval_note }}</div>
                    @endif
                </div>
            @endif

            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ $canCheckOut ? 'Check-out & Logbook Harian' : 'Check-in Kamera & GPS' }}
                    </h2>
                    <p class="text-[11px] text-slate-400">
                        {{ $canCheckOut ? 'Ambil foto pulang & isi ringkasan kerja hari ini.' : 'Foto selfie langsung di area kantor.' }}
                    </p>
                </div>
                <span id="gpsStatusBadge" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold shrink-0">
                    Mendeteksi GPS...
                </span>
            </div>

            <form
                method="POST"
                action="{{ $canCheckOut ? route('worker.attendances.check-out') : route('worker.attendances.check-in') }}"
                onsubmit="return validateAttendanceSubmit()"
                class="space-y-3.5"
            >
                @csrf
                <input type="hidden" name="latitude" id="checkInLat">
                <input type="hidden" name="longitude" id="checkInLng">
                <input type="hidden" name="photo_data" id="checkInPhotoData">

                <div class="relative rounded-2xl overflow-hidden bg-slate-900 aspect-[4/3] flex items-center justify-center">
                    <video id="cameraVideo" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
                    <img id="capturedPreview" src="" alt="Preview Foto" class="hidden w-full h-full object-cover">
                    <canvas id="cameraCanvas" class="hidden"></canvas>

                    <div id="cameraFallback" class="hidden text-center px-5 text-white">
                        <p class="text-xs font-semibold">Kamera browser tidak aktif / belum diizinkan.</p>
                        <p class="text-[11px] text-slate-300 mt-1">Izinkan akses kamera pada browser untuk melakukan presensi.</p>
                    </div>

                    <div id="cameraControls" class="absolute bottom-2.5 inset-x-2.5 flex items-center justify-between gap-2">
                        <span id="gpsCoordsText" class="px-2.5 py-1 rounded-xl bg-slate-950/75 text-white font-mono text-[10px] truncate max-w-[190px]">
                            GPS: Menunggu...
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="captureBtn" onclick="captureSelfie()" class="rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold px-3.5 py-2 shadow-sm transition cursor-pointer">
                                Ambil Foto
                            </button>
                            <button type="button" id="retakeBtn" onclick="retakeSelfie()" class="hidden rounded-xl bg-white/95 text-slate-900 text-xs font-semibold px-3.5 py-2 shadow-sm transition cursor-pointer">
                                Ulangi
                            </button>
                        </div>
                    </div>
                </div>

                @if ($canCheckOut)
                    @php $requireLogbook = $policy?->require_logbook ?? true; @endphp
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Logbook Pekerjaan {{ $requireLogbook ? '*' : '(Opsional)' }}
                        </label>
                        <textarea
                            name="logbook_note"
                            rows="2"
                            @if ($requireLogbook) required @endif
                            placeholder="Ringkasan pekerjaan hari ini..."
                            class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"
                        >{{ old('logbook_note') }}</textarea>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <button type="button" onclick="refreshGps()" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3.5 py-2.5 transition cursor-pointer shrink-0">
                        Refresh GPS
                    </button>
                    <button type="submit" class="flex-1 rounded-xl {{ $canCheckOut ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-[#0B1736] hover:bg-blue-950' }} text-white text-xs font-bold py-2.5 px-4 shadow-sm transition cursor-pointer">
                        {{ $canCheckOut ? 'Kirim Check-out' : 'Kirim Check-in' }}
                    </button>
                </div>
            </form>
        @endif
    </section>

    <!-- Recent Attendances Compact Mobile List -->
    <section class="mx-4 mt-4">
        <div class="flex items-center justify-between mb-2.5 px-1">
            <h2 class="text-xs font-bold text-slate-800">Aktivitas Terakhir</h2>
            <a href="{{ route('worker.attendances.index') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">Lihat Semua &rsaquo;</a>
        </div>
        <div class="space-y-2">
            @forelse ($recentAttendances as $att)
                <div class="bg-white rounded-2xl px-4 py-3 border border-slate-200/70 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900">{{ $att->date->translatedFormat('D, d M Y') }}</div>
                        <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                            {{ $att->check_in_at?->format('H:i') ?? '--:--' }} &rarr; {{ $att->check_out_at?->format('H:i') ?? 'Belum pulang' }}
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $att->check_in_status === 'on_time' ? 'bg-emerald-50 text-emerald-700' : ($att->check_in_status === 'late' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-800') }}">
                        {{ $att->check_in_status === 'on_time' ? 'Tepat Waktu' : ($att->check_in_status === 'late' ? 'Telat '.$att->late_minutes.'m' : 'Toleransi') }}
                    </span>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-5 text-center text-xs text-slate-400 border border-slate-200/70">
                    Belum ada riwayat absensi.
                </div>
            @endforelse
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const officeLat = {{ $office?->latitude ?? -6.2 }};
    const officeLng = {{ $office?->longitude ?? 106.8166 }};
    const radiusMeters = {{ $office?->radius_meters ?? 100 }};
    let activeStream = null;

    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function refreshGps() {
        const badge = document.getElementById('gpsStatusBadge');
        const coordsText = document.getElementById('gpsCoordsText');
        const latInput = document.getElementById('checkInLat');
        const lngInput = document.getElementById('checkInLng');

        if (!navigator.geolocation) {
            if (badge) badge.textContent = 'GPS tidak didukung';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (latInput) latInput.value = lat.toFixed(7);
                if (lngInput) lngInput.value = lng.toFixed(7);

                const dist = haversineMeters(officeLat, officeLng, lat, lng);
                const inside = dist <= radiusMeters;

                if (coordsText) {
                    coordsText.textContent = `GPS: ${lat.toFixed(5)}, ${lng.toFixed(5)} (${dist}m)`;
                }
                if (badge) {
                    badge.textContent = inside ? `Dalam Radius (${dist}m)` : `Di Luar Radius (${dist}m)`;
                    badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-semibold shrink-0 ' +
                        (inside ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600');
                }
            },
            () => {
                if (badge) {
                    badge.textContent = 'Izin GPS ditolak';
                    badge.className = 'px-2.5 py-1 rounded-full bg-rose-50 text-rose-600 text-[10px] font-semibold shrink-0';
                }
                if (coordsText) coordsText.textContent = 'Aktifkan izin lokasi di browser.';
            },
            { enableHighAccuracy: true, maximumAge: 0, timeout: 10000 }
        );
    }

    async function initCamera() {
        const video = document.getElementById('cameraVideo');
        const fallback = document.getElementById('cameraFallback');
        const captureBtn = document.getElementById('captureBtn');
        if (!video) return;

        if (activeStream) {
            activeStream.getTracks().forEach((t) => t.stop());
            activeStream = null;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            video.classList.add('hidden');
            fallback?.classList.remove('hidden');
            captureBtn?.classList.add('hidden');
            return;
        }

        try {
            activeStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = activeStream;
        } catch (err) {
            video.classList.add('hidden');
            fallback?.classList.remove('hidden');
            captureBtn?.classList.add('hidden');
        }
    }

    function captureSelfie() {
        const video = document.getElementById('cameraVideo');
        const canvas = document.getElementById('cameraCanvas');
        const preview = document.getElementById('capturedPreview');
        const photoInput = document.getElementById('checkInPhotoData');
        const captureBtn = document.getElementById('captureBtn');
        const retakeBtn = document.getElementById('retakeBtn');

        if (!video || !canvas || !video.videoWidth) return;

        canvas.width = 640;
        canvas.height = Math.round((video.videoHeight / video.videoWidth) * 640);
        const ctx = canvas.getContext('2d');
        ctx.save();
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        ctx.restore();

        const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
        photoInput.value = dataUrl;
        preview.src = dataUrl;
        preview.classList.remove('hidden');
        video.classList.add('hidden');
        captureBtn.classList.add('hidden');
        retakeBtn.classList.remove('hidden');
    }

    function retakeSelfie() {
        const video = document.getElementById('cameraVideo');
        const preview = document.getElementById('capturedPreview');
        const photoInput = document.getElementById('checkInPhotoData');
        const captureBtn = document.getElementById('captureBtn');
        const retakeBtn = document.getElementById('retakeBtn');

        photoInput.value = '';
        preview.classList.add('hidden');
        video.classList.remove('hidden');
        captureBtn.classList.remove('hidden');
        retakeBtn.classList.add('hidden');
    }

    function validateAttendanceSubmit() {
        const lat = document.getElementById('checkInLat')?.value;
        const lng = document.getElementById('checkInLng')?.value;
        const photo = document.getElementById('checkInPhotoData')?.value;

        if (!lat || !lng) {
            alert('Lokasi GPS belum terdeteksi. Pastikan izin lokasi aktif lalu klik Refresh GPS.');
            return false;
        }
        if (!photo) {
            alert('Silakan klik tombol "Ambil Foto" dari kamera terlebih dahulu.');
            return false;
        }
        return true;
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshGps();
        initCamera();
    });
</script>
@endpush
