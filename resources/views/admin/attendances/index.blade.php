@extends('layouts.admin')

@section('title', 'Data Kehadiran & Logbook')

@section('content')
    <!-- Filter Bar (Real-time) -->
    <form method="GET" action="{{ route('admin.attendances.index') }}" data-realtime-filter class="bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-wrap items-end gap-3.5">
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Tanggal</label>
            <input type="date" name="date" value="{{ $date }}" class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:border-blue-800">
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Role</label>
            <select name="role" class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:border-blue-800">
                <option value="">Semua Role</option>
                <option value="pkl" @selected($role === 'pkl')>PKL</option>
                <option value="magang" @selected($role === 'magang')>Magang Hub</option>
                <option value="freelancer" @selected($role === 'freelancer')>Freelancer</option>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Status Masuk</label>
            <select name="status" class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:border-blue-800">
                <option value="">Semua Status</option>
                <option value="on_time" @selected($status === 'on_time')>Tepat Waktu</option>
                <option value="grace" @selected($status === 'grace')>Toleransi (2x/Mgg)</option>
                <option value="late" @selected($status === 'late')>Terlambat</option>
            </select>
        </div>
        <div class="flex-1 min-w-[180px]">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Cari Nama</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Nama peserta..." class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:border-blue-800">
        </div>
        <a href="{{ route('admin.attendances.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 transition">
            Reset
        </a>
        <button type="button" onclick="openManualAttendanceModal()" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-4 py-2.5 shadow-xs transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Kehadiran</span>
        </button>
    </form>

    <!-- Modern Table Card (Stretched to match sidebar height) -->
    <div class="flex-1 flex flex-col justify-between bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] overflow-x-auto">
        <table class="w-full text-left text-xs border-separate border-spacing-0">
            <thead>
                <tr class="bg-slate-50/90 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
                    <th class="py-3.5 pl-4 pr-4 rounded-l-xl">Peserta</th>
                    <th class="py-3.5 px-4">Approval</th>
                    <th class="py-3.5 px-4">Check-in</th>
                    <th class="py-3.5 px-4">Check-out</th>
                    <th class="py-3.5 px-4">Status Masuk</th>
                    <th class="py-3.5 px-4">Durasi</th>
                    <th class="py-3.5 px-4">Logbook Harian</th>
                    <th class="py-3.5 pl-4 pr-4 rounded-r-xl text-right">Periksa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($attendances as $att)
                    <tr class="hover:bg-blue-50/35 transition">
                        <td class="py-4 pl-4 pr-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-blue-50 text-[#0a1636] text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($att->user->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $att->user->name }}</div>
                                    <div class="text-[11px] text-slate-400 uppercase">
                                        <span class="font-semibold text-blue-700">{{ $att->user->role === 'magang' ? 'Magang Hub' : $att->user->role }}</span>
                                        &middot; {{ $att->user->institution_or_division ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold capitalize text-[11px] {{ $att->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($att->approval_status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $att->approval_status === 'approved' ? 'bg-emerald-500' : ($att->approval_status === 'rejected' ? 'bg-rose-500' : 'bg-amber-500') }}"></span>
                                {{ $att->approval_status === 'approved' ? 'Disetujui' : ($att->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                            </span>
                        </td>
                        <td class="py-4 px-4 font-mono tabular-nums text-slate-800 whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <span class="font-bold text-slate-900">{{ $att->check_in_at?->format('H:i') ?? '-' }}</span>
                                @if ($att->check_in_edited_at)
                                    <span title="Jam masuk telah diedit admin ({{ $att->check_in_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-amber-100 text-amber-700 text-[10px] font-extrabold leading-none">!</span>
                                @endif
                                <button
                                    type="button"
                                    title="Edit Jam Masuk"
                                    onclick="openEditTimesModal({
                                        action: '{{ route('admin.attendances.update-times', $att) }}',
                                        name: @js($att->user->name),
                                        date: @js($att->date->translatedFormat('d M Y')),
                                        checkIn: '{{ $att->check_in_at?->format('H:i') ?? '' }}',
                                        checkOut: '{{ $att->check_out_at?->format('H:i') ?? '' }}',
                                        focusField: 'in'
                                    })"
                                    class="w-5 h-5 rounded-md text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                                >
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                        <td class="py-4 px-4 font-mono tabular-nums font-semibold text-slate-700 whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <span>{{ $att->check_out_at?->format('H:i') ?? 'Belum Check-out' }}</span>
                                @if ($att->check_out_edited_at)
                                    <span title="Jam keluar telah diedit admin ({{ $att->check_out_edited_at->translatedFormat('d M Y, H:i') }} WIB)" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-amber-100 text-amber-700 text-[10px] font-extrabold leading-none">!</span>
                                @endif
                                <button
                                    type="button"
                                    title="Edit Jam Keluar"
                                    onclick="openEditTimesModal({
                                        action: '{{ route('admin.attendances.update-times', $att) }}',
                                        name: @js($att->user->name),
                                        date: @js($att->date->translatedFormat('d M Y')),
                                        checkIn: '{{ $att->check_in_at?->format('H:i') ?? '' }}',
                                        checkOut: '{{ $att->check_out_at?->format('H:i') ?? '' }}',
                                        focusField: 'out'
                                    })"
                                    class="w-5 h-5 rounded-md text-slate-400 hover:text-blue-700 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer"
                                >
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                    </svg>
                                </button>
                            </div>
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
                        <td class="py-4 px-4 font-mono tabular-nums text-slate-600 whitespace-nowrap">
                            {{ $att->work_duration_minutes ? floor($att->work_duration_minutes / 60).'j '.($att->work_duration_minutes % 60).'m' : '-' }}
                        </td>
                        <td class="py-4 px-4 text-slate-600 max-w-xs">
                            {{ $att->logbook_note ?: '-' }}
                        </td>
                        <td class="py-4 pl-4 pr-4 text-right whitespace-nowrap">
                            <a
                                href="{{ route('admin.attendances.show', $att) }}"
                                title="Periksa Foto & GPS Check-in"
                                class="w-8 h-8 rounded-xl bg-blue-50/80 hover:bg-blue-100 text-blue-700 inline-flex items-center justify-center transition"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">
                            Belum ada data kehadiran pada filter tanggal ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $attendances->links('components.modern-pagination') }}
    </div>

    @include('admin.attendances._edit_times_modal')
@endsection

@push('modals')
    <div id="manualAttendanceModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-lg bg-white rounded-3xl border border-slate-200/80 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Kehadiran Manual</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Untuk peserta yang lupa absen atau terkendala teknis di hari tersebut.</p>
                </div>
                <button type="button" onclick="closeManualAttendanceModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition cursor-pointer" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.attendances.store-manual') }}" class="p-6 space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Peserta *</label>
                    <select name="user_id" required class="w-full rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                        <option value="">-- Pilih Peserta --</option>
                        @foreach ($participants as $participant)
                            <option value="{{ $participant->id }}">
                                {{ $participant->name }} ({{ $participant->role === 'magang' ? 'Magang Hub' : strtoupper($participant->role) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Tanggal *</label>
                        <input type="date" name="date" value="{{ $date ?: now()->toDateString() }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Jam Masuk *</label>
                        <input type="time" name="check_in_time" value="08:00" required class="w-full rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Jam Pulang</label>
                        <input type="time" name="check_out_time" value="17:00" class="w-full rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Logbook / Catatan Pekerjaan</label>
                    <textarea name="logbook_note" rows="2" maxlength="2000" placeholder="Opsional: ringkasan pekerjaan hari itu..." class="w-full rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800 resize-none"></textarea>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Keterangan / Alasan Admin</label>
                    <input type="text" name="approval_note" maxlength="500" placeholder="Misal: Lupa absen / kendala perangkat saat jam masuk" class="w-full rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeManualAttendanceModal()" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-2.5 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold px-5 py-2.5 transition cursor-pointer">
                        Simpan Kehadiran
                    </button>
                </div>
            </form>
        </div>
    </div>
@endpush

@push('scripts')
<script>
    function openManualAttendanceModal() {
        document.getElementById('manualAttendanceModal')?.classList.remove('hidden');
    }
    function closeManualAttendanceModal() {
        document.getElementById('manualAttendanceModal')?.classList.add('hidden');
    }
    document.addEventListener('DOMContentLoaded', () => {
        if (new URLSearchParams(window.location.search).get('add_manual') === '1') {
            openManualAttendanceModal();
        }
    });
</script>
@endpush
