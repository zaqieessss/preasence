@extends('layouts.worker')

@section('title', 'Izin & Koreksi Absen')

@section('content')
    <section class="bg-[#0B1736] rounded-b-[28px] px-5 pt-5 pb-7 text-white">
        <h1 class="text-base font-extrabold tracking-tight">Pengajuan &amp; Koreksi</h1>
        <p class="text-[11px] text-blue-200/80 mt-0.5">Ajukan izin, sakit, atau koreksi lupa absen</p>
    </section>

    <div class="px-4 -mt-3 space-y-4">
        <!-- Pill Tabs -->
        <div class="bg-white p-1.5 rounded-2xl border border-slate-200/70 shadow-xs grid {{ ($canOvertime ?? false) ? 'grid-cols-3' : 'grid-cols-2' }} gap-1.5">
            <a href="{{ route('worker.requests.index', ['tab' => 'leaves']) }}" class="py-2 rounded-xl text-xs font-bold text-center transition {{ $tab === 'leaves' ? 'bg-[#0B1736] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">
                Izin / Sakit
            </a>
            <a href="{{ route('worker.requests.index', ['tab' => 'corrections']) }}" class="py-2 rounded-xl text-xs font-bold text-center transition {{ $tab === 'corrections' ? 'bg-[#0B1736] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">
                Koreksi Absen
            </a>
            @if ($canOvertime ?? false)
                <a href="{{ route('worker.requests.index', ['tab' => 'overtimes']) }}" class="py-2 rounded-xl text-xs font-bold text-center transition {{ $tab === 'overtimes' ? 'bg-[#0B1736] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">
                    Lembur
                </a>
            @endif
        </div>

        @if ($tab === 'leaves')
            <!-- Form Pengajuan Izin / Sakit -->
            <form method="POST" action="{{ route('worker.requests.leaves.store') }}" enctype="multipart/form-data" class="bg-white rounded-[24px] border border-slate-200/70 p-5 shadow-xs space-y-3.5 text-xs">
                @csrf
                <h2 class="text-sm font-bold text-slate-900">Buat Pengajuan Izin / Sakit</h2>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Jenis Pengajuan</label>
                    <select id="leaveTypeSelect" name="type" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 focus:bg-white focus:outline-none">
                        <option value="permit" @selected(old('type', 'permit') === 'permit')>Izin Pribadi / Keperluan Sekolah</option>
                        <option value="sick" @selected(old('type') === 'sick')>Sakit</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Durasi Izin</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="is_half_day" value="0" class="peer sr-only" @checked(! old('is_half_day'))>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-center font-semibold text-slate-600 peer-checked:bg-[#0B1736] peer-checked:text-white peer-checked:border-[#0B1736] transition">
                                Seharian / &gt;1 Hari
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="is_half_day" value="1" class="peer sr-only" @checked(old('is_half_day'))>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-center font-semibold text-slate-600 peer-checked:bg-[#0B1736] peer-checked:text-white peer-checked:border-[#0B1736] transition">
                                Setengah Hari
                            </div>
                        </label>
                    </div>
                </div>

                <div id="leaveDateGrid" class="grid grid-cols-2 gap-2.5">
                    <div id="startDateWrapper">
                        <label id="startDateLabel" class="block text-[11px] font-semibold text-slate-500 mb-1">Tanggal Mulai</label>
                        <input id="leaveStartDate" type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                    <div id="endDateWrapper">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tanggal Selesai</label>
                        <input id="leaveEndDate" type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div id="halfDayTimeGrid" class="hidden grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Jam</label>
                        <input id="leaveStartTime" type="time" name="start_time" value="{{ old('start_time', '08:00') }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Jam</label>
                        <input id="leaveEndTime" type="time" name="end_time" value="{{ old('end_time', '12:00') }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Alasan</label>
                    <textarea name="reason" rows="2" required placeholder="Jelaskan alasan izin atau sakit..." class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 focus:bg-white focus:outline-none">{{ old('reason') }}</textarea>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Lampiran Surat / Bukti (Opsional)</label>
                    <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-600 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-blue-50 file:text-blue-800 file:font-semibold">
                    <div id="sickAttachmentNote" class="hidden mt-2 rounded-xl bg-amber-50 border border-amber-200/70 px-3 py-2 text-[11px] text-amber-800 leading-relaxed">
                        Surat dokter belum ada? Pengajuan sakit tetap bisa dikirim sekarang dan surat sakit dapat diunggah menyusul lewat <strong>Riwayat Pengajuan</strong>.
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-[#0B1736] hover:bg-blue-950 text-white font-bold py-3 transition cursor-pointer">
                    Kirim Pengajuan
                </button>
            </form>

            <!-- Daftar Riwayat Pengajuan -->
            <div class="space-y-2.5 text-xs">
                <h2 class="text-xs font-bold text-slate-800 px-1">Riwayat Pengajuan Saya</h2>
                @forelse ($leaveRequests as $leave)
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-blue-50 text-blue-800">
                                        {{ $leave->type === 'sick' ? 'Sakit' : 'Izin' }}
                                    </span>
                                    @if ($leave->is_half_day)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-50 text-indigo-700">
                                            Setengah Hari
                                        </span>
                                    @endif
                                </div>
                                <div class="font-bold text-slate-900 mt-1">
                                    @if ($leave->is_half_day)
                                        {{ $leave->start_date->format('d M Y') }} ({{ $leave->formattedTimeRange() }})
                                    @else
                                        {{ $leave->start_date->format('d M Y') }} &ndash; {{ $leave->end_date->format('d M Y') }}
                                    @endif
                                </div>
                                <p class="text-slate-600 mt-1">{{ $leave->reason }}</p>
                                @if ($leave->review_note)
                                    <p class="text-[11px] text-slate-400 mt-1">Catatan Admin: "{{ $leave->review_note }}"</p>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $leave->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($leave->status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                                {{ $leave->status }}
                            </span>
                        </div>

                        <div class="pt-2 border-t border-slate-100">
                            @if ($leave->attachment_path)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700">
                                        Surat / Bukti Terlampir
                                    </span>
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($leave->attachment_path) }}" target="_blank" class="text-[11px] font-semibold text-blue-800 hover:underline">
                                        Lihat Lampiran &rarr;
                                    </a>
                                </div>
                            @elseif ($leave->status !== 'rejected')
                                <div class="space-y-2">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $leave->type === 'sick' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $leave->type === 'sick' ? 'Surat Sakit Menyusul' : 'Belum ada lampiran' }}
                                    </span>
                                    <form method="POST" action="{{ route('worker.requests.leaves.attachment', $leave) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                                        @csrf
                                        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" required class="flex-1 min-w-0 text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-800 file:font-semibold cursor-pointer">
                                        <button type="submit" class="rounded-lg bg-[#0B1736] text-white text-[11px] font-semibold px-3 py-1.5 transition cursor-pointer shrink-0">
                                            Upload
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-8 text-center text-slate-400">
                        Belum ada riwayat pengajuan izin atau sakit.
                    </div>
                @endforelse

                <div>{{ $leaveRequests->links() }}</div>
            </div>

            <script>
                (function () {
                    function syncLeaveForm() {
                        const typeSelect = document.getElementById('leaveTypeSelect');
                        const sickNote = document.getElementById('sickAttachmentNote');
                        const leaveDateGrid = document.getElementById('leaveDateGrid');
                        const startDateLabel = document.getElementById('startDateLabel');
                        const endDateWrapper = document.getElementById('endDateWrapper');
                        const leaveStartDate = document.getElementById('leaveStartDate');
                        const leaveEndDate = document.getElementById('leaveEndDate');
                        const halfDayTimeGrid = document.getElementById('halfDayTimeGrid');
                        const leaveStartTime = document.getElementById('leaveStartTime');
                        const leaveEndTime = document.getElementById('leaveEndTime');

                        if (!leaveDateGrid || !leaveStartDate || !leaveEndDate) return;

                        const isSick = typeSelect && typeSelect.value === 'sick';
                        if (sickNote) {
                            sickNote.classList.toggle('hidden', !isSick);
                        }

                        const selected = document.querySelector('input[name="is_half_day"]:checked');
                        const isHalfDay = selected && selected.value === '1';

                        if (isHalfDay) {
                            leaveDateGrid.classList.remove('grid-cols-2');
                            leaveDateGrid.classList.add('grid-cols-1');
                            if (startDateLabel) startDateLabel.textContent = 'Tanggal Izin';
                            endDateWrapper?.classList.add('hidden');
                            leaveEndDate.required = false;
                            leaveEndDate.value = leaveStartDate.value;
                            halfDayTimeGrid?.classList.remove('hidden');
                            if (leaveStartTime) leaveStartTime.required = true;
                            if (leaveEndTime) leaveEndTime.required = true;
                        } else {
                            leaveDateGrid.classList.remove('grid-cols-1');
                            leaveDateGrid.classList.add('grid-cols-2');
                            if (startDateLabel) startDateLabel.textContent = 'Tanggal Mulai';
                            endDateWrapper?.classList.remove('hidden');
                            leaveEndDate.required = true;
                            halfDayTimeGrid?.classList.add('hidden');
                            if (leaveStartTime) leaveStartTime.required = false;
                            if (leaveEndTime) leaveEndTime.required = false;
                        }
                    }

                    document.addEventListener('change', function (e) {
                        if (e.target.id === 'leaveTypeSelect' || e.target.name === 'is_half_day') {
                            syncLeaveForm();
                        } else if (e.target.id === 'leaveStartDate') {
                            const selected = document.querySelector('input[name="is_half_day"]:checked');
                            const leaveEndDate = document.getElementById('leaveEndDate');
                            if (selected && selected.value === '1' && leaveEndDate) {
                                leaveEndDate.value = e.target.value;
                            }
                        }
                    });

                    document.addEventListener('DOMContentLoaded', syncLeaveForm);
                })();
            </script>
        @elseif ($tab === 'corrections')
            <!-- Form Koreksi Absen -->
            <form method="POST" action="{{ route('worker.requests.corrections.store') }}" class="bg-white rounded-[24px] border border-slate-200/70 p-5 shadow-xs space-y-3.5 text-xs">
                @csrf
                <h2 class="text-sm font-bold text-slate-900">Ajukan Koreksi Lupa Absen</h2>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tanggal Absensi</label>
                    <input type="date" name="date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 focus:bg-white focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Jam Masuk (Opsional)</label>
                        <input type="time" name="requested_check_in" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Jam Pulang (Opsional)</label>
                        <input type="time" name="requested_check_out" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Alasan Koreksi</label>
                    <textarea name="reason" rows="2" required placeholder="Misal: Lupa menekan tombol check-out saat pulang jam 17:00" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 focus:bg-white focus:outline-none"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 transition cursor-pointer">
                    Kirim Pengajuan Koreksi
                </button>
            </form>

            <!-- Daftar Riwayat Koreksi -->
            <div class="space-y-2.5 text-xs">
                <h2 class="text-xs font-bold text-slate-800 px-1">Riwayat Koreksi Absen Saya</h2>
                @forelse ($corrections as $corr)
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-xs flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900">{{ $corr->date->translatedFormat('d M Y') }}</div>
                            <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                                Masuk: {{ $corr->requested_check_in_at?->format('H:i') ?? '-' }} &middot;
                                Pulang: {{ $corr->requested_check_out_at?->format('H:i') ?? '-' }}
                            </div>
                            <p class="text-slate-600 mt-1">{{ $corr->reason }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $corr->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($corr->status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                            {{ $corr->status }}
                        </span>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-8 text-center text-slate-400">
                        Belum ada pengajuan koreksi absen.
                    </div>
                @endforelse

                <div>{{ $corrections->links() }}</div>
            </div>
        @elseif ($tab === 'overtimes' && ($canOvertime ?? false))
            <!-- Form Pengajuan Lembur Terencana (5 Item) -->
            <form method="POST" action="{{ route('worker.requests.overtimes.store') }}" enctype="multipart/form-data" class="bg-white rounded-[24px] border border-slate-200/70 p-5 shadow-xs space-y-3.5 text-xs">
                @csrf
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Ajukan Lembur Terencana</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Bisa diajukan lebih awal atau beda tanggal. Foto &amp; GPS mulai lembur dilakukan di Beranda setelah check-out kerja.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tanggal Lembur</label>
                        <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Estimasi Jam Selesai</label>
                        <input type="time" name="end_time" value="{{ old('end_time', '19:00') }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2.5 font-mono font-bold focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Nama Atasan</label>
                    <input type="text" name="supervisor_name" value="{{ old('supervisor_name') }}" maxlength="120" required placeholder="Ketik nama atasan langsung..." class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Alasan Lembur</label>
                    <textarea name="reason" rows="3" required placeholder="Jelaskan pekerjaan yang perlu dilemburkan..." class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 focus:bg-white focus:outline-none">{{ old('reason') }}</textarea>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Bukti Screenshot Chat WA Atasan (Opsional, maks. 3 hari)</label>
                    <input type="file" name="proof_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-[11px] text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-blue-50 file:text-blue-800 file:font-semibold">
                </div>

                <button type="submit" class="w-full rounded-2xl bg-[#0B1736] hover:bg-[#050b1c] text-white text-xs font-bold py-3.5 shadow-sm transition cursor-pointer">
                    Kirim Pengajuan Lembur
                </button>
            </form>

            <!-- Daftar Riwayat Lembur -->
            <div class="space-y-2.5 text-xs">
                <h2 class="text-xs font-bold text-slate-800 px-1">Riwayat Lembur Saya</h2>
                @forelse ($overtimes as $ot)
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-xs space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900">
                                    {{ $ot->date->translatedFormat('d M Y') }}
                                    <span class="text-[11px] font-normal text-slate-500">&bull; Atasan: {{ $ot->supervisor_name ?: '-' }}</span>
                                </div>
                                <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                                    Estimasi selesai: {{ $ot->end_time ? substr($ot->end_time, 0, 5) : '-' }} WIB
                                    @if ($ot->check_in_at)
                                        &middot; Aktual: {{ $ot->check_in_at->format('H:i') }} &rarr; {{ $ot->check_out_at?->format('H:i') ?? 'Berjalan' }}
                                    @endif
                                    @if ($ot->overtime_minutes > 0)
                                        ({{ intdiv($ot->overtime_minutes, 60) }}j {{ $ot->overtime_minutes % 60 }}m)
                                    @endif
                                </div>
                                <p class="text-slate-600 mt-1">{{ $ot->reason }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $ot->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($ot->status === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-700') }}">
                                {{ $ot->status }}
                            </span>
                        </div>

                        @if ($ot->proof_attachment)
                            <div class="text-[11px]">
                                <a href="{{ asset('storage/'.$ot->proof_attachment) }}" target="_blank" class="font-semibold text-blue-700 hover:underline">
                                    Lihat Bukti Chat WA
                                </a>
                            </div>
                        @elseif ($ot->status === 'pending')
                            @if ($ot->isProofExpired())
                                <div class="text-[11px] font-semibold text-rose-600">
                                    Batas upload bukti WA (3 hari) sudah terlewati.
                                </div>
                            @else
                                <form method="POST" action="{{ route('worker.requests.overtimes.proof', $ot) }}" enctype="multipart/form-data" class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="file" name="proof_attachment" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="flex-1 min-w-[180px] text-[11px] text-slate-500 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-800 file:font-semibold">
                                    <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold px-3 py-1.5 cursor-pointer">
                                        Upload Bukti WA (sisa {{ $ot->proofDaysRemaining() ?? 3 }} hr)
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-8 text-center text-slate-400">
                        Belum ada pengajuan lembur.
                    </div>
                @endforelse

                <div>{{ $overtimes->links() }}</div>
            </div>
        @endif
    </div>
@endsection
