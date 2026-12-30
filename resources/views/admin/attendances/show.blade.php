@extends('layouts.admin')

@section('title', 'Periksa Check-in — '.$attendance->user->name)

@section('content')
    @php
        $radiusMeters = $office?->radius_meters ?? 100;
        $isWithinRadius = $checkInDistanceMeters !== null && $checkInDistanceMeters <= $radiusMeters;
    @endphp

    <!-- Top Participant & Approval Header Card -->
    <section class="bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#0a1636] text-white text-lg font-extrabold flex items-center justify-center shrink-0">
                {{ strtoupper(substr($attendance->user->name, 0, 2)) }}
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-slate-900">{{ $attendance->user->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[10px] font-bold uppercase">
                        {{ $attendance->user->role === 'magang' ? 'Magang Hub' : $attendance->user->role }}
                    </span>
                    @if ($attendance->check_in_status === 'late')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Telat {{ $attendance->late_minutes }} menit
                        </span>
                    @elseif ($attendance->check_in_status === 'grace')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            Toleransi (2x/Mgg)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Tepat Waktu
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $attendance->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($attendance->approval_status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $attendance->approval_status === 'approved' ? 'bg-emerald-500' : ($attendance->approval_status === 'rejected' ? 'bg-rose-500' : 'bg-amber-500') }}"></span>
                        {{ $attendance->approval_status === 'approved' ? 'Disetujui' : ($attendance->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                    </span>
                </div>

                <div class="text-xs text-slate-500 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span>Tanggal: <strong class="text-slate-700">{{ $attendance->date->translatedFormat('l, d F Y') }}</strong></span>
                    <span>&bull;</span>
                    <span>{{ $attendance->user->institution_or_division ?? '-' }}</span>
                    <span>&bull;</span>
                    <span>{{ $attendance->user->email }}</span>
                </div>

                @if ($attendance->approver)
                    <div class="text-[11px] text-slate-400 mt-1">
                        Diverifikasi oleh <strong class="text-slate-600">{{ $attendance->approver->name }}</strong> pada {{ $attendance->approved_at?->translatedFormat('d M Y, H:i') }} WIB
                        @if ($attendance->approval_note)
                            &mdash; "{{ $attendance->approval_note }}"
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.attendances.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 transition">
                ← Kembali
            </a>
            <a href="{{ route('admin.users.show', $attendance->user) }}" class="rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2.5 transition">
                Profil Peserta
            </a>
        </div>
    </section>

    <!-- Main Inspection Grid: Photo & Check-in Data (Left) + Interactive GPS Map & Check-out/Approval (Right) -->
    <section class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Left (5 cols): Foto Selfie Check-in & Data Lengkap -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-5">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900">Bukti Foto &amp; Data Check-in</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">
                        Mode {{ $attendance->work_mode }}
                    </span>
                </div>

                <!-- Check-in Selfie Preview -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200/70 overflow-hidden aspect-[4/3] flex items-center justify-center mb-5 relative">
                    @if ($attendance->check_in_photo)
                        <a href="{{ asset('storage/'.$attendance->check_in_photo) }}" target="_blank" class="w-full h-full block group" title="Klik untuk memperbesar foto">
                            <img src="{{ asset('storage/'.$attendance->check_in_photo) }}" alt="Foto Check-in {{ $attendance->user->name }}" class="w-full h-full object-cover group-hover:scale-[1.02] transition">
                        </a>
                    @else
                        <div class="text-center px-6 py-8">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                                </svg>
                            </div>
                            <div class="text-xs font-semibold text-slate-600">Belum ada foto selfie terunggah</div>
                            <div class="text-[11px] text-slate-400 mt-1">Foto selfie dari aplikasi mobile akan tampil otomatis di sini.</div>
                        </div>
                    @endif
                </div>

                <!-- Structured Check-in Metadata -->
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-400">Jam Check-in</span>
                        <div class="inline-flex items-center gap-1.5">
                            <span class="font-bold font-mono text-slate-900">{{ $attendance->check_in_at?->format('H:i:s') ?? '-' }} WIB</span>
                            @if ($attendance->check_in_edited_at)
                                <span title="Jam masuk telah diedit admin ({{ $attendance->check_in_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-amber-100 text-amber-700 text-[10px] font-extrabold leading-none">!</span>
                            @endif
                            <button
                                type="button"
                                title="Edit Jam Masuk"
                                onclick="openEditTimesModal({
                                    action: '{{ route('admin.attendances.update-times', $attendance) }}',
                                    name: @js($attendance->user->name),
                                    date: @js($attendance->date->translatedFormat('d M Y')),
                                    checkIn: '{{ $attendance->check_in_at?->format('H:i') ?? '' }}',
                                    checkOut: '{{ $attendance->check_out_at?->format('H:i') ?? '' }}',
                                    focusField: 'in'
                                })"
                                class="w-5 h-5 rounded-md text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                            >
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-400">Lokasi Kantor Target</span>
                        <span class="font-semibold text-slate-800 text-right">{{ $office?->name ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-400">Koordinat GPS Check-in</span>
                        @if ($attendance->check_in_lat !== null && $attendance->check_in_lng !== null)
                            <a
                                href="https://www.google.com/maps?q={{ $attendance->check_in_lat }},{{ $attendance->check_in_lng }}"
                                target="_blank"
                                class="font-mono font-semibold text-blue-700 hover:underline"
                            >
                                {{ number_format($attendance->check_in_lat, 6) }}, {{ number_format($attendance->check_in_lng, 6) }} ↗
                            </a>
                        @else
                            <span class="text-slate-400">Tidak ada koordinat</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-400">Jarak ke Titik Kantor</span>
                        @if ($checkInDistanceMeters !== null)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold text-[11px] {{ $isWithinRadius ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600' }}">
                                {{ $checkInDistanceMeters }} m ({{ $isWithinRadius ? 'Dalam Radius '.$radiusMeters.'m' : 'Di Luar Radius '.$radiusMeters.'m' }})
                            </span>
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-slate-400">Kuota Toleransi 15m</span>
                        <span class="font-semibold {{ $attendance->used_grace_tolerance ? 'text-blue-700' : 'text-slate-600' }}">
                            {{ $attendance->used_grace_tolerance ? 'Menggunakan 1 kuota minggu ini' : 'Tidak memakai kuota' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Action Approval Form / Locked Verification Summary -->
            @if ($attendance->approval_status === 'pending')
                <form method="POST" action="{{ route('admin.approvals.checkins.review', $attendance) }}" class="pt-4 border-t border-slate-100 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Catatan Verifikasi (Opsional)</label>
                        <input
                            type="text"
                            name="approval_note"
                            value="{{ old('approval_note', $attendance->approval_note) }}"
                            placeholder="Misal: Foto wajah jelas & berada di kantor"
                            class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-blue-800"
                        >
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button
                            type="submit"
                            name="decision"
                            value="approved"
                            class="flex-1 rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold py-2.5 transition cursor-pointer"
                        >
                            Approve Check-in
                        </button>
                        <button
                            type="submit"
                            name="decision"
                            value="rejected"
                            data-confirm-title="Tolak Check-in?"
                            data-confirm-message="Tolak check-in {{ $attendance->user->name }}? Peserta dapat mengirimkan check-in ulang."
                            data-confirm-label="Ya, Tolak"
                            data-confirm-tone="danger"
                            class="rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold px-4 py-2.5 transition cursor-pointer"
                        >
                            Tolak
                        </button>
                    </div>
                </form>
            @else
                <div class="pt-4 border-t border-slate-100">
                    <div class="rounded-2xl p-4 border {{ $attendance->approval_status === 'approved' ? 'bg-emerald-50/70 border-emerald-200/70' : 'bg-rose-50/70 border-rose-200/70' }}">
                        <div class="text-xs font-bold {{ $attendance->approval_status === 'approved' ? 'text-emerald-800' : 'text-rose-800' }}">
                            {{ $attendance->approval_status === 'approved' ? 'Check-in Telah Disetujui' : 'Check-in Ditolak' }}
                        </div>
                        <p class="text-[11px] mt-1.5 {{ $attendance->approval_status === 'approved' ? 'text-emerald-700' : 'text-rose-700' }}">
                            @if ($attendance->approval_status === 'approved')
                                Status verifikasi sudah final dan tidak dapat diubah lagi.
                            @else
                                Check-in ditolak dan dikunci. Peserta dapat mengirimkan check-in ulang dari dashboard mereka.
                            @endif
                        </p>
                        @if ($attendance->approval_note)
                            <div class="mt-2.5 rounded-xl bg-white/80 border border-slate-200/60 px-3 py-2 text-[11px] text-slate-700">
                                <span class="font-semibold text-slate-500">Catatan:</span> {{ $attendance->approval_note }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Right (7 cols): Interactive GPS Map + Check-out & Logbook Card -->
        <div class="lg:col-span-7 flex flex-col gap-5">
            <!-- GPS Map Card -->
            <div class="bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Peta Lokasi GPS Presensi</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Titik lokasi peserta dibandingkan dengan radius kantor ({{ $radiusMeters }} meter)</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-500">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Kantor</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Check-in</span>
                        @if ($attendance->check_out_lat)
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Check-out</span>
                        @endif
                    </div>
                </div>

                @if ($attendance->check_in_lat !== null || $office)
                    <div id="attendanceMap" class="w-full h-72 rounded-2xl bg-slate-100 border border-slate-200/70 z-10"></div>
                @else
                    <div class="w-full h-72 rounded-2xl bg-slate-50 flex items-center justify-center text-xs text-slate-400">
                        Data koordinat GPS belum tersedia.
                    </div>
                @endif
            </div>

            <!-- Check-out & Logbook Card -->
            @php
                $isCheckOutWithinRadius = $checkOutDistanceMeters !== null && $checkOutDistanceMeters <= $radiusMeters;
            @endphp
            <div class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Data Check-out &amp; Logbook Harian</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Bukti foto pulang, durasi kerja, lokasi GPS, dan catatan pekerjaan</p>
                    </div>
                    <div class="inline-flex items-center gap-1.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-mono text-[11px] font-bold {{ $attendance->check_out_at ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $attendance->check_out_at ? 'bg-emerald-500' : 'bg-blue-600' }}"></span>
                            {{ $attendance->check_out_at ? 'Pulang '.$attendance->check_out_at->format('H:i:s').' WIB' : 'Belum Check-out' }}
                            @if ($attendance->check_out_edited_at)
                                <span title="Jam keluar telah diedit admin ({{ $attendance->check_out_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-amber-200 text-amber-800 text-[9px] font-extrabold leading-none">!</span>
                            @endif
                        </span>
                        <button
                            type="button"
                            title="Edit Jam Keluar"
                            onclick="openEditTimesModal({
                                action: '{{ route('admin.attendances.update-times', $attendance) }}',
                                name: @js($attendance->user->name),
                                date: @js($attendance->date->translatedFormat('d M Y')),
                                checkIn: '{{ $attendance->check_in_at?->format('H:i') ?? '' }}',
                                checkOut: '{{ $attendance->check_out_at?->format('H:i') ?? '' }}',
                                focusField: 'out'
                            })"
                            class="w-6 h-6 rounded-lg text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-stretch">
                    <!-- Check-out Photo -->
                    <div class="sm:col-span-5 rounded-2xl bg-slate-50 border border-slate-200/70 overflow-hidden aspect-[4/3] sm:aspect-auto sm:min-h-[168px] flex items-center justify-center relative">
                        @if ($attendance->check_out_photo)
                            <a href="{{ asset('storage/'.$attendance->check_out_photo) }}" target="_blank" class="w-full h-full block group" title="Klik untuk memperbesar foto check-out">
                                <img src="{{ asset('storage/'.$attendance->check_out_photo) }}" alt="Foto Check-out" class="w-full h-full object-cover group-hover:scale-[1.02] transition">
                            </a>
                            <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/70 text-white text-[10px] font-semibold backdrop-blur-xs">
                                Foto Pulang
                            </span>
                        @else
                            <div class="text-center px-4 py-6">
                                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                    </svg>
                                </div>
                                <span class="text-[11px] font-medium text-slate-400">Belum ada foto check-out</span>
                            </div>
                        @endif
                    </div>

                    <!-- 4 Check-out Metrics -->
                    <div class="sm:col-span-7 grid grid-cols-2 gap-2.5">
                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3 flex flex-col justify-between">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Jam Pulang</span>
                            <div class="mt-1.5 text-sm font-bold font-mono text-slate-900">
                                {{ $attendance->check_out_at ? $attendance->check_out_at->format('H:i:s').' WIB' : '-' }}
                            </div>
                            <span class="text-[10px] text-slate-400 mt-0.5">
                                {{ $attendance->check_out_at ? $attendance->check_out_at->translatedFormat('d M Y') : 'Menunggu check-out' }}
                            </span>
                        </div>

                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3 flex flex-col justify-between">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Durasi Kerja</span>
                            <div class="mt-1.5 text-sm font-bold font-mono text-slate-900">
                                {{ $attendance->work_duration_minutes !== null ? floor($attendance->work_duration_minutes / 60).'j '.($attendance->work_duration_minutes % 60).'m' : '-' }}
                            </div>
                            <span class="text-[10px] text-slate-400 mt-0.5">
                                {{ $attendance->work_duration_minutes !== null ? $attendance->work_duration_minutes.' menit total' : 'Dihitung saat pulang' }}
                            </span>
                        </div>

                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3 flex flex-col justify-between">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Jarak GPS Pulang</span>
                            <div class="mt-1.5 flex items-center gap-1.5">
                                <span class="text-sm font-bold font-mono {{ $checkOutDistanceMeters === null ? 'text-slate-400' : ($isCheckOutWithinRadius ? 'text-emerald-700' : 'text-rose-600') }}">
                                    {{ $checkOutDistanceMeters !== null ? $checkOutDistanceMeters.'m' : '-' }}
                                </span>
                                @if ($checkOutDistanceMeters !== null)
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase {{ $isCheckOutWithinRadius ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $isCheckOutWithinRadius ? 'Aman' : 'Luar' }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-[10px] text-slate-400 mt-0.5">Batas radius {{ $radiusMeters }}m</span>
                        </div>

                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3 flex flex-col justify-between">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Koordinat Pulang</span>
                            <div class="mt-1.5 text-[11px] font-bold font-mono text-slate-800 break-all">
                                @if ($attendance->check_out_lat !== null)
                                    {{ number_format($attendance->check_out_lat, 5) }}, {{ number_format($attendance->check_out_lng, 5) }}
                                @else
                                    -
                                @endif
                            </div>
                            <span class="text-[10px] text-slate-400 mt-0.5">GPS Real-time</span>
                        </div>
                    </div>
                </div>

                <!-- Full-width Daily Logbook -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200/60 p-4">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Catatan Logbook Harian</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $attendance->logbook_note ? 'bg-blue-50 text-blue-700' : 'bg-slate-200/70 text-slate-500' }}">
                            {{ $attendance->logbook_note ? 'Sudah Diisi' : 'Belum Diisi' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $attendance->logbook_note ?: 'Peserta belum mengisi catatan logbook harian saat check-out.' }}
                    </p>
                </div>

                @if ($attendance->check_out_at)
                    @php
                        $coApprovalStatus = $attendance->checkout_approval_status ?? 'pending';
                    @endphp
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Approval Check-out</span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $coApprovalStatus === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($coApprovalStatus === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $coApprovalStatus === 'approved' ? 'Disetujui' : ($coApprovalStatus === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                            </span>
                        </div>
                        @if ($coApprovalStatus === 'pending')
                            <form method="POST" action="{{ route('admin.approvals.checkouts.review', $attendance) }}" class="flex flex-wrap items-center gap-2.5">
                                @csrf
                                <input type="text" name="approval_note" placeholder="Catatan verifikasi check-out (opsional)" class="flex-1 min-w-[180px] rounded-xl bg-white border border-slate-200/80 px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-blue-800">
                                <button type="submit" name="decision" value="approved" class="rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold px-4 py-2 transition cursor-pointer">
                                    Approve Check-out
                                </button>
                                <button type="submit" name="decision" value="rejected" data-confirm-title="Tolak Check-out?" data-confirm-message="Tolak check-out {{ $attendance->user->name }}?" data-confirm-label="Ya, Tolak" data-confirm-tone="danger" class="rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold px-3.5 py-2 transition cursor-pointer">
                                    Tolak
                                </button>
                            </form>
                        @elseif ($attendance->checkoutApprover)
                            <div class="text-[11px] text-slate-500">
                                Diverifikasi oleh <strong class="text-slate-700">{{ $attendance->checkoutApprover->name }}</strong> pada {{ $attendance->checkout_approved_at?->translatedFormat('d M Y, H:i') }} WIB
                                @if ($attendance->checkout_approval_note)
                                    &mdash; "{{ $attendance->checkout_approval_note }}"
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                @if ($attendance->overtimeRequest)
                    @php $ot = $attendance->overtimeRequest; @endphp
                    <div class="rounded-2xl bg-indigo-50/70 border border-indigo-200/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-800">
                                Pengajuan Lembur ({{ substr($ot->start_time, 0, 5) }} &ndash; {{ substr($ot->end_time, 0, 5) }} WIB &bull; {{ intdiv($ot->overtime_minutes, 60) }} jam {{ $ot->overtime_minutes % 60 }} menit)
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $ot->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($ot->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $ot->status }}
                            </span>
                        </div>
                        <p class="text-xs text-indigo-950 leading-relaxed">{{ $ot->reason }}</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
    @include('admin.attendances._edit_times_modal')
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const mapEl = document.getElementById('attendanceMap');
        if (!mapEl || typeof window.L === 'undefined') return;

        const L = window.L;
        const officeLat = {{ $office?->latitude ?? $attendance->check_in_lat ?? -6.2 }};
        const officeLng = {{ $office?->longitude ?? $attendance->check_in_lng ?? 106.8166 }};
        const radiusMeters = {{ $radiusMeters }};
        const checkInLat = {{ $attendance->check_in_lat !== null ? $attendance->check_in_lat : 'null' }};
        const checkInLng = {{ $attendance->check_in_lng !== null ? $attendance->check_in_lng : 'null' }};
        const checkOutLat = {{ $attendance->check_out_lat !== null ? $attendance->check_out_lat : 'null' }};
        const checkOutLng = {{ $attendance->check_out_lng !== null ? $attendance->check_out_lng : 'null' }};

        const centerLat = checkInLat ?? officeLat;
        const centerLng = checkInLng ?? officeLng;

        const map = L.map('attendanceMap').setView([centerLat, centerLng], 17);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        // Office Marker & Radius Circle
        L.circle([officeLat, officeLng], {
            color: '#2563eb',
            fillColor: '#3b82f6',
            fillOpacity: 0.14,
            weight: 1.5,
            radius: radiusMeters
        }).addTo(map);

        L.circleMarker([officeLat, officeLng], {
            radius: 7,
            color: '#1e3a8a',
            fillColor: '#2563eb',
            fillOpacity: 1,
            weight: 2
        }).addTo(map).bindPopup(document.createTextNode(@json($office?->name ?? 'Kantor Pusat')));

        // Check-in Marker
        if (checkInLat !== null && checkInLng !== null) {
            L.circleMarker([checkInLat, checkInLng], {
                radius: 8,
                color: '#ffffff',
                fillColor: @json($isWithinRadius ? '#10b981' : '#ef4444'),
                fillOpacity: 1,
                weight: 2.5
            }).addTo(map).bindPopup(document.createTextNode(@json('Check-in: '.$attendance->user->name.' ('.($attendance->check_in_at?->format('H:i') ?? '-').')'))).openPopup();
        }

        // Check-out Marker
        if (checkOutLat !== null && checkOutLng !== null) {
            L.circleMarker([checkOutLat, checkOutLng], {
                radius: 7,
                color: '#ffffff',
                fillColor: '#f59e0b',
                fillOpacity: 1,
                weight: 2
            }).addTo(map).bindPopup(@json('Check-out: '.($attendance->check_out_at?->format('H:i') ?? '-')));
        }

        setTimeout(() => map.invalidateSize(), 150);
    });
</script>
@endpush
