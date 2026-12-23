@extends('layouts.admin')

@section('title', 'Pusat Persetujuan')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <!-- Tabs -->
        <div class="inline-flex bg-white p-1.5 rounded-2xl border border-slate-200/65 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <a href="{{ route('admin.approvals.index', ['tab' => 'checkins', 'status' => $status]) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'checkins' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Approve Check-in ({{ $pendingCheckinsCount }})
            </a>
            <a href="{{ route('admin.approvals.index', ['tab' => 'leaves', 'status' => $status]) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'leaves' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Izin / Sakit ({{ $pendingLeavesCount }})
            </a>
            <a href="{{ route('admin.approvals.index', ['tab' => 'corrections', 'status' => $status]) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'corrections' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Koreksi Absen ({{ $pendingCorrectionsCount }})
            </a>
            <a href="{{ route('admin.approvals.index', ['tab' => 'overtime', 'status' => $status]) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'overtime' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Lembur ({{ $pendingOvertimesCount }})
            </a>
        </div>

        <!-- Filter Status -->
        <div class="inline-flex bg-white p-1.5 rounded-2xl border border-slate-200/65 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <a href="{{ route('admin.approvals.index', ['tab' => $tab, 'status' => 'pending']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $status === 'pending' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Menunggu
            </a>
            <a href="{{ route('admin.approvals.index', ['tab' => $tab, 'status' => 'all']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $status === 'all' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Semua
            </a>
        </div>
    </div>

    <!-- Hidden Bulk Approval Form -->
    <form id="bulkApprovalForm" method="POST" action="{{ route('admin.approvals.bulk') }}" class="hidden">
        @csrf
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="hidden" name="decision" id="bulkDecisionInput" value="approved">
        <div id="bulkIdsContainer"></div>
    </form>

    @php
        $hasPendingInTab = match ($tab) {
            'checkins' => $checkins->contains('approval_status', 'pending'),
            'leaves' => $leaveRequests->contains('status', 'pending'),
            'overtime' => $overtimeRequests->contains('status', 'pending'),
            default => $corrections->contains('status', 'pending'),
        };
    @endphp

    @if ($hasPendingInTab)
        <div class="bg-white rounded-2xl border border-blue-100/80 px-5 py-3.5 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2.5 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                <input type="checkbox" id="selectAllPending" class="w-4 h-4 rounded border-slate-300 text-[#0a1636] focus:ring-blue-800 cursor-pointer">
                <span>Pilih Semua Pending</span>
                <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[11px] font-bold">
                    <span id="selectedCountBadge">0</span> dipilih
                </span>
            </label>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    id="bulkApproveBtn"
                    onclick="submitBulkApproval('approved')"
                    disabled
                    class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold px-4 py-2 transition cursor-pointer"
                >
                    Approve Terpilih
                </button>
                <button
                    type="button"
                    id="bulkRejectBtn"
                    onclick="submitBulkApproval('rejected')"
                    disabled
                    class="rounded-xl bg-rose-50 hover:bg-rose-100 disabled:opacity-40 disabled:cursor-not-allowed text-rose-600 text-xs font-semibold px-4 py-2 transition cursor-pointer"
                >
                    Tolak Terpilih
                </button>
            </div>
        </div>
    @endif

    @if ($tab === 'checkins')
        <div class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] space-y-4">
            @forelse ($checkins as $checkin)
                <div class="rounded-3xl bg-slate-50/80 border border-slate-200/60 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        @if ($checkin->approval_status === 'pending')
                            <input
                                type="checkbox"
                                value="{{ $checkin->id }}"
                                class="bulk-item-checkbox mt-3.5 w-4 h-4 rounded border-slate-300 text-[#0a1636] focus:ring-blue-800 cursor-pointer shrink-0"
                                aria-label="Pilih {{ $checkin->user->name }}"
                            >
                        @endif
                        <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-900 font-bold text-sm flex items-center justify-center shrink-0 overflow-hidden">
                            @if ($checkin->check_in_photo)
                                <img src="{{ asset('storage/'.$checkin->check_in_photo) }}" alt="Selfie" class="w-full h-full object-cover">
                            @else
                                {{ strtoupper(substr($checkin->user->name, 0, 2)) }}
                            @endif
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-sm text-slate-900">{{ $checkin->user->name }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-blue-100 text-blue-900">
                                    {{ $checkin->user->role === 'magang' ? 'Magang Hub' : $checkin->user->role }}
                                </span>
                                @if ($checkin->check_in_status === 'late')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">
                                        Telat {{ $checkin->late_minutes }} menit
                                    </span>
                                @elseif ($checkin->check_in_status === 'grace')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-900">
                                        Toleransi (2x/Mgg)
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">
                                        Tepat Waktu
                                    </span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $checkin->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($checkin->approval_status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $checkin->approval_status }}
                                </span>
                            </div>

                            <div class="text-xs text-slate-500 mt-1.5">
                                {{ $checkin->date->translatedFormat('d M Y') }} &middot;
                                Jam Check-in: <span class="font-semibold text-slate-800">{{ $checkin->check_in_at?->format('H:i') ?? '-' }} WIB</span>
                                @if ($checkin->officeLocation)
                                    &middot; {{ $checkin->officeLocation->name }}
                                @endif
                            </div>

                            @if ($checkin->check_in_lat)
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    Koordinat GPS: {{ number_format($checkin->check_in_lat, 5) }}, {{ number_format($checkin->check_in_lng, 5) }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('admin.attendances.show', $checkin) }}" class="rounded-full bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2.5 transition">
                            Periksa Foto &amp; GPS
                        </a>
                        @if ($checkin->approval_status === 'pending')
                            <form method="POST" action="{{ route('admin.approvals.checkins.review', $checkin) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button
                                    type="submit"
                                    data-confirm-title="Approve Check-in?"
                                    data-confirm-message="Setujui check-in {{ $checkin->user->name }}? Keputusan ini bersifat final."
                                    data-confirm-label="Ya, Approve"
                                    data-confirm-tone="primary"
                                    class="rounded-full bg-blue-900 hover:bg-blue-950 text-white text-xs font-semibold px-5 py-2.5 shadow-sm transition cursor-pointer"
                                >
                                    Approve Check-in
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.approvals.checkins.review', $checkin) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button
                                    type="submit"
                                    data-confirm-title="Tolak Check-in?"
                                    data-confirm-message="Tolak check-in {{ $checkin->user->name }}? Peserta dapat mengirimkan check-in ulang."
                                    data-confirm-label="Ya, Tolak"
                                    data-confirm-tone="danger"
                                    class="rounded-full bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold px-4 py-2.5 shadow-sm transition cursor-pointer"
                                >
                                    Tolak
                                </button>
                            </form>
                        @elseif ($checkin->approver)
                            <div class="text-[11px] text-slate-400 text-right shrink-0">
                                Oleh {{ $checkin->approver->name }}<br>
                                {{ $checkin->approved_at?->format('d M H:i') }}
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-xs text-slate-400">Tidak ada check-in yang menunggu persetujuan saat ini.</div>
            @endforelse
        </div>
    @elseif ($tab === 'leaves')
        <div class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] space-y-4">
            @forelse ($leaveRequests as $leave)
                <div class="rounded-3xl bg-slate-50/80 border border-slate-200/60 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        @if ($leave->status === 'pending')
                            <input
                                type="checkbox"
                                value="{{ $leave->id }}"
                                class="bulk-item-checkbox mt-1 w-4 h-4 rounded border-slate-300 text-[#0a1636] focus:ring-blue-800 cursor-pointer shrink-0"
                                aria-label="Pilih {{ $leave->user->name }}"
                            >
                        @endif
                        <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-bold text-sm text-slate-900">{{ $leave->user->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-blue-100 text-blue-900">
                                {{ $leave->type === 'sick' ? 'Sakit' : 'Izin' }}
                            </span>
                            @if ($leave->is_half_day)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-indigo-100 text-indigo-700">
                                    Setengah Hari
                                </span>
                            @endif
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase {{ $leave->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($leave->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $leave->status }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            @if ($leave->is_half_day)
                                {{ $leave->start_date->format('d M Y') }} &bull; <span class="font-semibold text-slate-700">{{ $leave->formattedTimeRange() }}</span>
                            @else
                                {{ $leave->start_date->format('d M Y') }} – {{ $leave->end_date->format('d M Y') }}
                            @endif
                        </div>
                        <p class="text-xs text-slate-700 mt-2">{{ $leave->reason }}</p>
                        <div class="mt-2 flex items-center gap-2">
                            @if ($leave->attachment_path)
                                <a href="{{ \Illuminate\Support\Facades\Storage::url($leave->attachment_path) }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-semibold hover:bg-emerald-100 transition">
                                    Lihat Surat / Bukti &rarr;
                                </a>
                            @elseif ($leave->type === 'sick')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-[11px] font-semibold">
                                    Surat Sakit Menyusul
                                </span>
                            @endif
                        </div>
                        </div>
                    </div>

                    @if ($leave->status === 'pending')
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.approvals.leaves.review', $leave) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button
                                    type="submit"
                                    data-confirm-title="Setujui Pengajuan Izin?"
                                    data-confirm-message="Setujui pengajuan {{ $leave->type === 'sick' ? 'Sakit' : 'Izin' }} dari {{ $leave->user->name }}?"
                                    data-confirm-label="Ya, Setujui"
                                    data-confirm-tone="primary"
                                    class="rounded-full bg-blue-900 hover:bg-blue-950 text-white text-xs font-semibold px-4 py-2 shadow-sm transition cursor-pointer"
                                >Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.approvals.leaves.review', $leave) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button
                                    type="submit"
                                    data-confirm-title="Tolak Pengajuan Izin?"
                                    data-confirm-message="Tolak pengajuan {{ $leave->type === 'sick' ? 'Sakit' : 'Izin' }} dari {{ $leave->user->name }}?"
                                    data-confirm-label="Ya, Tolak"
                                    data-confirm-tone="danger"
                                    class="rounded-full bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold px-4 py-2 shadow-sm transition cursor-pointer"
                                >Tolak</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-10 text-center text-xs text-slate-400">Tidak ada pengajuan Izin / Sakit saat ini.</div>
            @endforelse
        </div>
    @elseif ($tab === 'corrections')
        <div class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] space-y-4">
            @forelse ($corrections as $corr)
                <div class="rounded-3xl bg-slate-50/80 border border-slate-200/60 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        @if ($corr->status === 'pending')
                            <input
                                type="checkbox"
                                value="{{ $corr->id }}"
                                class="bulk-item-checkbox mt-1 w-4 h-4 rounded border-slate-300 text-[#0a1636] focus:ring-blue-800 cursor-pointer shrink-0"
                                aria-label="Pilih {{ $corr->user->name }}"
                            >
                        @endif
                        <div>
                        <div class="flex items-center gap-2.5">
                            <span class="font-bold text-sm text-slate-900">{{ $corr->user->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">{{ $corr->date->format('d M Y') }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase {{ $corr->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($corr->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $corr->status }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            Masuk: {{ $corr->requested_check_in_at?->format('H:i') ?? '-' }} &middot; Pulang: {{ $corr->requested_check_out_at?->format('H:i') ?? '-' }}
                        </div>
                        <p class="text-xs text-slate-700 mt-2">{{ $corr->reason }}</p>
                        </div>
                    </div>

                    @if ($corr->status === 'pending')
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.approvals.corrections.review', $corr) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button
                                    type="submit"
                                    data-confirm-title="Setujui Koreksi Absen?"
                                    data-confirm-message="Setujui koreksi absensi {{ $corr->user->name }} tanggal {{ $corr->date->format('d M Y') }}?"
                                    data-confirm-label="Ya, Setujui"
                                    data-confirm-tone="primary"
                                    class="rounded-full bg-blue-900 hover:bg-blue-950 text-white text-xs font-semibold px-4 py-2 shadow-sm transition cursor-pointer"
                                >Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.approvals.corrections.review', $corr) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button
                                    type="submit"
                                    data-confirm-title="Tolak Koreksi Absen?"
                                    data-confirm-message="Tolak pengajuan koreksi absensi {{ $corr->user->name }}?"
                                    data-confirm-label="Ya, Tolak"
                                    data-confirm-tone="danger"
                                    class="rounded-full bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold px-4 py-2 shadow-sm transition cursor-pointer"
                                >Tolak</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-10 text-center text-xs text-slate-400">Tidak ada pengajuan koreksi absen saat ini.</div>
            @endforelse
        </div>
    @else
        <div class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] space-y-4">
            @forelse ($overtimeRequests as $ot)
                <div class="rounded-3xl bg-slate-50/80 border border-slate-200/60 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        @if ($ot->status === 'pending')
                            <input
                                type="checkbox"
                                value="{{ $ot->id }}"
                                class="bulk-item-checkbox mt-3.5 w-4 h-4 rounded border-slate-300 text-[#0a1636] focus:ring-blue-800 cursor-pointer shrink-0"
                                aria-label="Pilih {{ $ot->user->name }}"
                            >
                        @endif
                        <div class="w-12 h-12 rounded-2xl bg-indigo-100 text-indigo-900 font-bold text-sm flex items-center justify-center shrink-0 overflow-hidden">
                            @if ($ot->check_out_photo)
                                <a href="{{ asset('storage/'.$ot->check_out_photo) }}" target="_blank" class="w-full h-full block" title="Lihat Foto Check-out Lembur">
                                    <img src="{{ asset('storage/'.$ot->check_out_photo) }}" alt="Foto Lembur" class="w-full h-full object-cover">
                                </a>
                            @else
                                {{ strtoupper(substr($ot->user->name, 0, 2)) }}
                            @endif
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-sm text-slate-900">{{ $ot->user->name }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-blue-100 text-blue-900">
                                    {{ $ot->user->role === 'magang' ? 'Magang Hub' : $ot->user->role }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-100 text-indigo-800">
                                    {{ intdiv($ot->overtime_minutes, 60) }} jam {{ $ot->overtime_minutes % 60 }} menit
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $ot->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($ot->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $ot->status }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                    Atasan: {{ $ot->supervisor_name ?: ($ot->user->supervisor_name ?: 'Belum diisi') }}
                                </span>
                            </div>

                            <div class="text-xs text-slate-500 mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span>{{ $ot->date->translatedFormat('d M Y') }} &middot;</span>
                                <span class="inline-flex items-center gap-1">
                                    Mulai:
                                    <strong class="font-mono text-slate-800">{{ $ot->check_in_at?->format('H:i') ?? ($ot->start_time ? substr($ot->start_time, 0, 5) : '-') }}</strong>
                                    @if ($ot->start_time_edited_at)
                                        <span title="Jam mulai lembur telah diedit admin ({{ $ot->start_time_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-amber-100 text-amber-700 text-[9px] font-extrabold leading-none">!</span>
                                    @endif
                                    <button
                                        type="button"
                                        title="Edit Jam Mulai Lembur"
                                        onclick="openEditTimesModal({
                                            action: '{{ route('admin.overtimes.update-times', $ot) }}',
                                            name: @js($ot->user->name.' (Lembur)'),
                                            date: @js($ot->date->translatedFormat('d M Y')),
                                            checkIn: '{{ $ot->check_in_at?->format('H:i') ?? ($ot->start_time ? substr($ot->start_time, 0, 5) : '') }}',
                                            checkOut: '{{ $ot->check_out_at?->format('H:i') ?? '' }}',
                                            focusField: 'in'
                                        })"
                                        class="w-4 h-4 rounded text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                </span>
                                <span>&rarr;</span>
                                <span class="inline-flex items-center gap-1">
                                    Selesai:
                                    <strong class="font-mono text-slate-800">{{ $ot->check_out_at?->format('H:i') ?? 'Belum selesai' }}</strong>
                                    @if ($ot->end_time_edited_at)
                                        <span title="Jam selesai lembur telah diedit admin ({{ $ot->end_time_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-amber-100 text-amber-700 text-[9px] font-extrabold leading-none">!</span>
                                    @endif
                                    <button
                                        type="button"
                                        title="Edit Jam Selesai Lembur"
                                        onclick="openEditTimesModal({
                                            action: '{{ route('admin.overtimes.update-times', $ot) }}',
                                            name: @js($ot->user->name.' (Lembur)'),
                                            date: @js($ot->date->translatedFormat('d M Y')),
                                            checkIn: '{{ $ot->check_in_at?->format('H:i') ?? ($ot->start_time ? substr($ot->start_time, 0, 5) : '') }}',
                                            checkOut: '{{ $ot->check_out_at?->format('H:i') ?? '' }}',
                                            focusField: 'out'
                                        })"
                                        class="w-4 h-4 rounded text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                </span>
                                @if ($ot->end_time)
                                    <span class="text-slate-400">(Estimasi: {{ substr($ot->end_time, 0, 5) }} WIB)</span>
                                @endif
                            </div>

                            <p class="text-xs text-slate-700 mt-1.5">{{ $ot->reason }}</p>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] mt-1.5">
                                @if ($ot->check_in_photo)
                                    <a href="{{ asset('storage/'.$ot->check_in_photo) }}" target="_blank" class="font-semibold text-blue-700 hover:underline">Foto Mulai</a>
                                @endif
                                @if ($ot->check_out_photo)
                                    <a href="{{ asset('storage/'.$ot->check_out_photo) }}" target="_blank" class="font-semibold text-blue-700 hover:underline">Foto Selesai</a>
                                @endif
                                @if ($ot->proof_attachment)
                                    <a href="{{ asset('storage/'.$ot->proof_attachment) }}" target="_blank" class="font-semibold text-emerald-700 hover:underline">Bukti Chat WA</a>
                                @elseif ($ot->isProofExpired())
                                    <span class="font-semibold text-rose-600">Bukti WA belum diunggah (lewat 3 hari)</span>
                                @else
                                    <span class="font-semibold text-amber-600">Menunggu Bukti WA (sisa {{ $ot->proofDaysRemaining() ?? 3 }} hr)</span>
                                @endif
                                @if ($ot->check_in_lat)
                                    <span class="text-slate-400">GPS Mulai: {{ number_format($ot->check_in_lat, 5) }}, {{ number_format($ot->check_in_lng, 5) }}</span>
                                @endif
                                @if ($ot->check_out_lat)
                                    <span class="text-slate-400">GPS Selesai: {{ number_format($ot->check_out_lat, 5) }}, {{ number_format($ot->check_out_lng, 5) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($ot->attendance)
                            <a href="{{ route('admin.attendances.show', $ot->attendance) }}" class="rounded-full bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2.5 transition">
                                Periksa Foto &amp; GPS
                            </a>
                        @endif

                        @if ($ot->status === 'pending')
                            @if ($ot->proof_attachment)
                                <form method="POST" action="{{ route('admin.approvals.overtime.review', $ot) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button
                                        type="submit"
                                        data-confirm-title="Approve Lembur?"
                                        data-confirm-message="Setujui lembur {{ $ot->user->name }} ({{ intdiv($ot->overtime_minutes, 60) }} jam {{ $ot->overtime_minutes % 60 }} menit)? Jam lembur akan masuk ke rekap bulanan."
                                        data-confirm-label="Ya, Approve"
                                        data-confirm-tone="primary"
                                        class="rounded-full bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-5 py-2.5 shadow-sm transition cursor-pointer"
                                    >Approve</button>
                                </form>
                            @else
                                <button
                                    type="button"
                                    disabled
                                    title="Menunggu bukti chat WA atasan diunggah oleh peserta"
                                    class="rounded-full bg-slate-200 text-slate-400 text-xs font-semibold px-5 py-2.5 cursor-not-allowed"
                                >Approve</button>
                            @endif
                            <form method="POST" action="{{ route('admin.approvals.overtime.review', $ot) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button
                                    type="submit"
                                    data-confirm-title="Tolak Lembur?"
                                    data-confirm-message="Tolak pengajuan lembur {{ $ot->user->name }}?"
                                    data-confirm-label="Ya, Tolak"
                                    data-confirm-tone="danger"
                                    class="rounded-full bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold px-4 py-2.5 shadow-sm transition cursor-pointer"
                                >Tolak</button>
                            </form>
                        @elseif ($ot->reviewer)
                            <div class="text-[11px] text-slate-400 text-right shrink-0">
                                Oleh {{ $ot->reviewer->name }}<br>
                                {{ $ot->reviewed_at?->format('d M H:i') }}
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-xs text-slate-400">Tidak ada pengajuan lembur saat ini.</div>
            @endforelse
        </div>
    @endif
    @include('admin.attendances._edit_times_modal')
@endsection

@push('scripts')
<script>
    const selectAllEl = document.getElementById('selectAllPending');
    const itemCheckboxes = () => Array.from(document.querySelectorAll('.bulk-item-checkbox'));

    function syncBulkToolbar() {
        const boxes = itemCheckboxes();
        const checked = boxes.filter((cb) => cb.checked);
        const countEl = document.getElementById('selectedCountBadge');
        const approveBtn = document.getElementById('bulkApproveBtn');
        const rejectBtn = document.getElementById('bulkRejectBtn');

        if (countEl) countEl.textContent = String(checked.length);
        if (approveBtn) approveBtn.disabled = checked.length === 0;
        if (rejectBtn) rejectBtn.disabled = checked.length === 0;
        if (selectAllEl) {
            selectAllEl.checked = boxes.length > 0 && checked.length === boxes.length;
        }
    }

    selectAllEl?.addEventListener('change', (e) => {
        itemCheckboxes().forEach((cb) => {
            cb.checked = e.target.checked;
        });
        syncBulkToolbar();
    });

    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('bulk-item-checkbox')) {
            syncBulkToolbar();
        }
    });

    function submitBulkApproval(decision) {
        const selected = itemCheckboxes().filter((cb) => cb.checked).map((cb) => cb.value);
        if (selected.length === 0) return;

        const form = document.getElementById('bulkApprovalForm');
        const container = document.getElementById('bulkIdsContainer');
        document.getElementById('bulkDecisionInput').value = decision;

        container.innerHTML = '';
        selected.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            container.appendChild(input);
        });

        const isApprove = decision === 'approved';
        openGlobalConfirm({
            title: isApprove ? `Approve ${selected.length} Item Terpilih?` : `Tolak ${selected.length} Item Terpilih?`,
            message: isApprove
                ? `Anda akan menyetujui ${selected.length} permintaan pending sekaligus. Keputusan ini bersifat final.`
                : `Anda akan menolak ${selected.length} permintaan pending sekaligus.`,
            label: isApprove ? 'Ya, Approve Semua' : 'Ya, Tolak Semua',
            tone: isApprove ? 'primary' : 'danger',
            form,
            button: null,
        });
    }
</script>
@endpush
