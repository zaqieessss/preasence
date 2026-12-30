@extends('layouts.admin')

@section('title', 'Pusat Persetujuan')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <!-- Tabs -->
        <div class="inline-flex bg-white p-1.5 rounded-2xl border border-slate-200/65 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <a href="{{ route('admin.approvals.index', ['tab' => 'checkins', 'status' => $status]) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'checkins' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Approve Check-in ({{ $pendingCheckinsCount }})
            </a>
            <a href="{{ route('admin.approvals.index', ['tab' => 'checkouts', 'status' => $status]) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'checkouts' ? 'bg-[#0a1636] text-white shadow-sm' : 'text-slate-500 hover:text-blue-900' }}">
                Approve Check-out ({{ $pendingCheckoutsCount }})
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
            'checkouts' => $checkouts->contains('checkout_approval_status', 'pending'),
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
    @elseif ($tab === 'checkouts')
        <div class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] space-y-4">
            @forelse ($checkouts as $checkout)
                @php
                    $coStatus = $checkout->checkout_approval_status ?? 'pending';
                @endphp
                <div class="rounded-3xl bg-slate-50/80 border border-slate-200/60 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        @if ($coStatus === 'pending')
                            <input
                                type="checkbox"
                                value="{{ $checkout->id }}"
                                class="bulk-item-checkbox mt-5 w-4 h-4 rounded border-slate-300 text-[#0a1636] focus:ring-blue-800 cursor-pointer shrink-0"
                                aria-label="Pilih {{ $checkout->user->name }}"
                            >
                        @endif
                        <div class="w-16 h-16 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200/80">
                            @if ($checkout->check_out_photo)
                                <img src="{{ asset('storage/'.$checkout->check_out_photo) }}" alt="Selfie Check-out" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-xs font-bold text-slate-400">NO IMG</div>
                            @endif
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="font-bold text-sm text-slate-900">{{ $checkout->user->name }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-blue-100 text-blue-900">
                                    {{ $checkout->user->role === 'magang' ? 'Magang Hub' : $checkout->user->role }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $coStatus === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($coStatus === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $coStatus === 'approved' ? 'Disetujui' : ($coStatus === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                </span>
                            </div>

                            <div class="text-xs text-slate-500 mt-1">
                                {{ $checkout->date->translatedFormat('l, d M Y') }}
                                &bull; Check-out: <strong class="font-mono">{{ $checkout->check_out_at?->format('H:i') }} WIB</strong>
                                @if ($checkout->work_duration_minutes !== null)
                                    &bull; Durasi: <strong>{{ intdiv($checkout->work_duration_minutes, 60) }}j {{ $checkout->work_duration_minutes % 60 }}m</strong>
                                @endif
                            </div>

                            @if ($checkout->logbook_note)
                                <div class="text-[11px] text-slate-600 mt-1 line-clamp-2">
                                    Logbook: {{ $checkout->logbook_note }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('admin.attendances.show', $checkout) }}" class="rounded-full bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2.5 transition">
                            Periksa Foto &amp; GPS
                        </a>
                        @if ($coStatus === 'pending')
                            <form method="POST" action="{{ route('admin.approvals.checkouts.review', $checkout) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button
                                    type="submit"
                                    class="rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold px-5 py-2.5 shadow-sm transition cursor-pointer"
                                >
                                    Approve Check-out
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.approvals.checkouts.review', $checkout) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button
                                    type="submit"
                                    data-confirm-title="Tolak Check-out?"
                                    data-confirm-message="Tolak check-out {{ $checkout->user->name }}?"
                                    data-confirm-label="Ya, Tolak"
                                    data-confirm-tone="danger"
                                    class="rounded-full bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold px-4 py-2.5 shadow-sm transition cursor-pointer"
                                >
                                    Tolak
                                </button>
                            </form>
                        @elseif ($checkout->checkoutApprover)
                            <div class="text-[11px] text-slate-400 text-right shrink-0">
                                Oleh {{ $checkout->checkoutApprover->name }}<br>
                                {{ $checkout->checkout_approved_at?->format('d M H:i') }}
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-xs text-slate-400">Tidak ada check-out yang menunggu persetujuan saat ini.</div>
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

                    @php
                        $inspectPayload = [
                            'name' => $ot->user->name,
                            'date' => $ot->date->translatedFormat('l, d M Y'),
                            'supervisor' => $ot->supervisor_name,
                            'reason' => $ot->reason,
                            'proof_url' => $ot->proof_attachment ? asset('storage/'.$ot->proof_attachment) : null,
                            'proof_is_pdf' => $ot->proof_attachment ? str_ends_with(strtolower($ot->proof_attachment), '.pdf') : false,
                            'proof_expired' => $ot->isProofExpired(),
                            'proof_days_remaining' => $ot->proofDaysRemaining() ?? 3,
                            'in_photo' => $ot->check_in_photo ? asset('storage/'.$ot->check_in_photo) : null,
                            'in_time' => $ot->check_in_at?->format('H:i') ? $ot->check_in_at->format('H:i').' WIB' : null,
                            'in_lat' => $ot->check_in_lat,
                            'in_lng' => $ot->check_in_lng,
                            'out_photo' => $ot->check_out_photo ? asset('storage/'.$ot->check_out_photo) : null,
                            'out_time' => $ot->check_out_at?->format('H:i') ? $ot->check_out_at->format('H:i').' WIB' : null,
                            'out_lat' => $ot->check_out_lat,
                            'out_lng' => $ot->check_out_lng,
                            'attendance_url' => $ot->attendance ? route('admin.attendances.show', $ot->attendance) : null,
                        ];
                    @endphp
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            onclick='openOvertimeInspectModal(@json($inspectPayload))'
                            class="rounded-full bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2.5 transition cursor-pointer"
                        >
                            Periksa Bukti, Foto &amp; GPS
                        </button>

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

@push('modals')
    <div id="overtimeInspectModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-3xl bg-white rounded-3xl border border-slate-200/80 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                <div>
                    <h3 id="otInspectTitle" class="text-sm font-bold text-slate-900">Bukti, Foto &amp; GPS Lembur</h3>
                    <p id="otInspectSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeOvertimeInspectModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition cursor-pointer" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 overflow-y-auto clean-scroll space-y-5 text-xs">
                <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Alasan Lembur</div>
                    <p id="otInspectReason" class="text-xs text-slate-800 mt-1 leading-relaxed"></p>
                </div>

                <!-- Bukti Surat / Chat WA Izin Lembur -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-800">Bukti Chat WA / Surat Izin Atasan</span>
                        <a id="otProofOpenLink" href="#" target="_blank" rel="noopener noreferrer" class="hidden text-[11px] font-semibold text-emerald-700 hover:underline">Buka File Asli &rarr;</a>
                    </div>
                    <div id="otProofBox" class="rounded-2xl border border-slate-200/80 bg-slate-50 p-4 flex items-center justify-center min-h-[140px]"></div>
                </div>

                <!-- Foto & GPS Mulai / Selesai Lembur -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">Mulai Lembur</span>
                            <span id="otInTime" class="font-mono font-bold text-slate-700">-</span>
                        </div>
                        <div id="otInPhotoBox" class="rounded-xl bg-slate-50 border border-slate-200/70 aspect-[4/3] overflow-hidden flex items-center justify-center text-slate-400 text-[11px]"></div>
                        <div id="otInGpsBox" class="text-[11px] text-slate-500"></div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">Selesai Lembur</span>
                            <span id="otOutTime" class="font-mono font-bold text-slate-700">-</span>
                        </div>
                        <div id="otOutPhotoBox" class="rounded-xl bg-slate-50 border border-slate-200/70 aspect-[4/3] overflow-hidden flex items-center justify-center text-slate-400 text-[11px]"></div>
                        <div id="otOutGpsBox" class="text-[11px] text-slate-500"></div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                <a id="otAttendanceLink" href="#" class="hidden text-xs font-semibold text-blue-700 hover:underline">Lihat Presensi Reguler Hari Ini &rarr;</a>
                <button type="button" onclick="closeOvertimeInspectModal()" class="ml-auto rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-4 py-2 transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endpush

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

    document.addEventListener('change', (e) => {
        if (e.target.id === 'selectAllPending') {
            itemCheckboxes().forEach((cb) => {
                cb.checked = e.target.checked;
            });
            syncBulkToolbar();
        } else if (e.target.classList.contains('bulk-item-checkbox')) {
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

    function renderOtPhoto(boxId, gpsId, photoUrl, lat, lng, emptyText) {
        const box = document.getElementById(boxId);
        const gpsBox = document.getElementById(gpsId);
        if (box) {
            box.innerHTML = '';
            if (photoUrl) {
                const a = document.createElement('a');
                a.href = photoUrl;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.className = 'w-full h-full block';
                const img = document.createElement('img');
                img.src = photoUrl;
                img.alt = 'Foto Lembur';
                img.className = 'w-full h-full object-cover';
                a.appendChild(img);
                box.appendChild(a);
            } else {
                box.textContent = emptyText;
            }
        }
        if (gpsBox) {
            gpsBox.innerHTML = '';
            if (lat !== null && lng !== null && lat !== undefined && lng !== undefined) {
                const latStr = Number(lat).toFixed(5);
                const lngStr = Number(lng).toFixed(5);
                const link = document.createElement('a');
                link.href = `https://www.google.com/maps?q=${encodeURIComponent(lat)},${encodeURIComponent(lng)}`;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'font-semibold text-blue-700 hover:underline';
                link.textContent = `GPS: ${latStr}, ${lngStr} (Buka Maps)`;
                gpsBox.appendChild(link);
            } else {
                gpsBox.textContent = 'GPS belum tercatat';
            }
        }
    }

    function openOvertimeInspectModal(data) {
        document.getElementById('otInspectTitle').textContent = `Bukti, Foto & GPS Lembur — ${data.name || ''}`;
        document.getElementById('otInspectSubtitle').textContent = `${data.date || ''}${data.supervisor ? ' • Atasan: ' + data.supervisor : ''}`;
        document.getElementById('otInspectReason').textContent = data.reason || '-';
        document.getElementById('otInTime').textContent = data.in_time || '-';
        document.getElementById('otOutTime').textContent = data.out_time || '-';

        const proofLink = document.getElementById('otProofOpenLink');
        const proofBox = document.getElementById('otProofBox');
        proofBox.innerHTML = '';
        if (data.proof_url) {
            proofLink.href = data.proof_url;
            proofLink.classList.remove('hidden');
            if (data.proof_is_pdf) {
                const pdfBtn = document.createElement('a');
                pdfBtn.href = data.proof_url;
                pdfBtn.target = '_blank';
                pdfBtn.rel = 'noopener noreferrer';
                pdfBtn.className = 'inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 transition';
                pdfBtn.textContent = 'Buka Dokumen PDF Bukti Lembur';
                proofBox.appendChild(pdfBtn);
            } else {
                const img = document.createElement('img');
                img.src = data.proof_url;
                img.alt = 'Bukti Izin Lembur';
                img.className = 'max-h-72 rounded-xl object-contain mx-auto';
                proofBox.appendChild(img);
            }
        } else {
            proofLink.classList.add('hidden');
            const span = document.createElement('span');
            span.className = data.proof_expired ? 'font-semibold text-rose-600' : 'font-semibold text-amber-600';
            span.textContent = data.proof_expired
                ? 'Bukti WA / surat izin belum diunggah (melewati batas 3 hari).'
                : `Menunggu bukti WA / surat izin diunggah (sisa ${data.proof_days_remaining} hari).`;
            proofBox.appendChild(span);
        }

        renderOtPhoto('otInPhotoBox', 'otInGpsBox', data.in_photo, data.in_lat, data.in_lng, 'Belum ada foto mulai lembur');
        renderOtPhoto('otOutPhotoBox', 'otOutGpsBox', data.out_photo, data.out_lat, data.out_lng, 'Belum ada foto selesai lembur');

        const attLink = document.getElementById('otAttendanceLink');
        if (data.attendance_url) {
            attLink.href = data.attendance_url;
            attLink.classList.remove('hidden');
        } else {
            attLink.classList.add('hidden');
        }

        document.getElementById('overtimeInspectModal').classList.remove('hidden');
    }

    function closeOvertimeInspectModal() {
        document.getElementById('overtimeInspectModal')?.classList.add('hidden');
    }
</script>
@endpush
