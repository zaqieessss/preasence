@extends('layouts.admin')

@section('title', 'Kalender Kerja & Hari Libur')

@section('content')
    <div class="flex-1 grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch">
        <!-- Left (8 cols): Modern Monthly Calendar Grid -->
        <section class="xl:col-span-8 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-5">
            <!-- Calendar Header & Navigation -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $currentMonth->translatedFormat('F Y') }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Klik tanggal mana saja untuk menambah hari libur atau penyesuaian hari kerja</p>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.calendar.index', ['month' => $prevMonth->month, 'year' => $prevMonth->year]) }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition" title="Bulan Sebelumnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                        </svg>
                    </a>
                    <a href="{{ route('admin.calendar.index', ['month' => now()->month, 'year' => now()->year]) }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3.5 py-2 transition">
                        Hari Ini
                    </a>
                    <a href="{{ route('admin.calendar.index', ['month' => $nextMonth->month, 'year' => $nextMonth->year]) }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition" title="Bulan Berikutnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                    <button
                        type="button"
                        onclick="openCalendarModal('{{ now()->toDateString() }}', '{{ now()->translatedFormat('l, d F Y') }}', 'holiday', '', '')"
                        class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-4 py-2.5 transition cursor-pointer ml-1"
                    >
                        + Tambah Hari Libur
                    </button>
                </div>
            </div>

            <!-- Legend -->
            <div class="flex flex-wrap items-center gap-4 text-[11px] font-semibold text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Libur / Akhir Pekan (Sabtu &amp; Minggu)
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Hari Kerja Penyesuaian
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-200 border border-slate-300"></span> Hari Kerja Normal (Senin&ndash;Jumat)
                </span>
            </div>

            <!-- 7-Column Calendar Grid -->
            <div class="flex-1 flex flex-col">
                <div class="grid grid-cols-7 gap-2 mb-2 text-center text-[11px] font-bold uppercase tracking-wider">
                    <div class="py-2 text-slate-500">Sen</div>
                    <div class="py-2 text-slate-500">Sel</div>
                    <div class="py-2 text-slate-500">Rab</div>
                    <div class="py-2 text-slate-500">Kam</div>
                    <div class="py-2 text-slate-500">Jum</div>
                    <div class="py-2 text-rose-500">Sab</div>
                    <div class="py-2 text-rose-500">Min</div>
                </div>

                <div class="flex-1 grid grid-cols-7 gap-2">
                    @foreach ($days as $cell)
                        @php
                            $entry = $cell['entry'];
                            $isHolidayEntry = $entry && $entry->type === 'holiday';
                            $isWorkdayEntry = $entry && $entry->type === 'workday';
                            $isRedDay = $isHolidayEntry || ($cell['isWeekend'] && ! $isWorkdayEntry);

                            $cardClass = 'bg-slate-50/70 border-slate-200/70 hover:border-blue-400 hover:bg-blue-50/30';
                            $numClass = 'text-slate-800';

                            if ($isWorkdayEntry) {
                                $cardClass = 'bg-blue-50/80 border-blue-200 hover:border-blue-500';
                                $numClass = 'text-blue-800';
                            } elseif ($isRedDay) {
                                $cardClass = 'bg-rose-50/75 border-rose-200/80 hover:border-rose-400';
                                $numClass = 'text-rose-600';
                            }

                            if (! $cell['inMonth']) {
                                $cardClass .= ' opacity-45';
                            }

                            $todayRing = $cell['isToday'] ? 'ring-2 ring-[#0a1636] ring-offset-1' : '';
                            $targetActionType = $isRedDay ? 'workday' : 'holiday';
                        @endphp

                        <button
                            type="button"
                            onclick='openCalendarModal(@json($cell["dateStr"]), @json($cell["date"]->translatedFormat("l, d F Y")), @json($targetActionType), @json($entry?->name ?? ""), @json($entry?->description ?? ""), {{ $entry?->id ?? "null" }})'
                            class="group min-h-[86px] rounded-2xl border p-2.5 text-left flex flex-col justify-between transition cursor-pointer {{ $cardClass }} {{ $todayRing }}"
                        >
                            <div class="flex items-center justify-between w-full">
                                <span class="text-sm font-extrabold font-mono {{ $numClass }}">
                                    {{ $cell['date']->day }}
                                </span>
                                @if ($cell['isToday'])
                                    <span class="px-1.5 py-0.5 rounded-md bg-[#0a1636] text-white text-[9px] font-bold uppercase">Hari Ini</span>
                                @elseif ($isWorkdayEntry)
                                    <span class="w-2 h-2 rounded-full bg-blue-600" title="Hari Kerja Penyesuaian"></span>
                                @elseif ($isHolidayEntry)
                                    <span class="w-2 h-2 rounded-full bg-rose-500" title="Hari Libur"></span>
                                @endif
                            </div>

                            <div class="mt-1.5 w-full">
                                @if ($isHolidayEntry)
                                    <span class="block text-[10px] font-bold text-rose-700 leading-tight line-clamp-2">
                                        {{ $entry->name }}
                                    </span>
                                @elseif ($isWorkdayEntry)
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[9px] font-bold uppercase mb-0.5">
                                        Masuk Kerja
                                    </span>
                                    <span class="block text-[10px] font-semibold text-blue-900 leading-tight line-clamp-1">
                                        {{ $entry->name }}
                                    </span>
                                @elseif ($cell['isWeekend'])
                                    <span class="block text-[10px] font-semibold text-rose-500/80">
                                        Libur Akhir Pekan
                                    </span>
                                @else
                                    <span class="block text-[10px] text-slate-400 opacity-0 group-hover:opacity-100 transition">
                                        + Atur Tanggal
                                    </span>
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Right (4 cols): Agenda & Penyesuaian Bulan Ini -->
        <aside class="xl:col-span-4 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-5">
            <div>
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Agenda Kalender Bulan Ini</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ $currentMonth->translatedFormat('F Y') }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">
                        {{ $monthEntries->count() }} catatan
                    </span>
                </div>

                <div class="space-y-2.5 max-h-[460px] overflow-y-auto clean-scroll pr-1">
                    @forelse ($monthEntries as $item)
                        @php $isWork = $item->type === 'workday'; @endphp
                        <div class="rounded-2xl border p-3.5 {{ $isWork ? 'bg-blue-50/70 border-blue-200/70' : 'bg-rose-50/70 border-rose-200/70' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold uppercase mb-1 {{ $isWork ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $isWork ? 'Hari Kerja Penyesuaian' : 'Hari Libur' }}
                                    </span>
                                    <div class="text-xs font-bold text-slate-900">{{ $item->name }}</div>
                                    <div class="text-[11px] font-medium {{ $isWork ? 'text-blue-700' : 'text-rose-600' }} mt-0.5">
                                        {{ $item->date->translatedFormat('l, d F Y') }}
                                    </div>
                                    @if ($item->description)
                                        <p class="text-[11px] text-slate-500 mt-1">{{ $item->description }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button
                                        type="button"
                                        onclick='openCalendarModal(@json($item->date->toDateString()), @json($item->date->translatedFormat("l, d F Y")), @json($item->type), @json($item->name), @json($item->description ?? ""), {{ $item->id }})'
                                        class="rounded-lg bg-white/90 hover:bg-white border border-slate-200/70 px-2.5 py-1 text-[10px] font-semibold text-slate-700 transition cursor-pointer"
                                    >
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('admin.calendar.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            data-confirm-title="Hapus Penyesuaian Tanggal?"
                                            data-confirm-message="Hapus {{ $item->name }} ({{ $item->date->translatedFormat('d F Y') }}) dan kembalikan ke jadwal default?"
                                            data-confirm-label="Ya, Hapus"
                                            data-confirm-tone="danger"
                                            class="rounded-lg bg-white/90 hover:bg-rose-100 border border-slate-200/70 px-2.5 py-1 text-[10px] font-semibold text-rose-600 transition cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl bg-slate-50 border border-slate-100 py-10 px-4 text-center text-xs text-slate-400">
                            Belum ada hari libur nasional atau penyesuaian hari kerja pada bulan {{ $currentMonth->translatedFormat('F Y') }}.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl bg-slate-50 border border-slate-200/60 p-4 text-[11px] text-slate-600 leading-relaxed">
                <div class="font-bold text-slate-800 mb-1">Tips Penyesuaian Kalender</div>
                Sabtu &amp; Minggu otomatis berwarna merah sebagai hari libur. Jika suatu saat perusahaan mewajibkan masuk di akhir pekan atau hari libur nasional, klik tanggalnya dan pilih <strong>Hari Kerja Penyesuaian</strong> agar peserta dapat melakukan check-in.
            </div>
        </aside>
    </div>

    <!-- Interactive Date Adjustment Modal -->
    <div id="calendarModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Atur Status Tanggal</h3>
                    <p id="modalDateLabel" class="text-xs font-semibold text-blue-700 mt-0.5">-</p>
                </div>
                <button type="button" onclick="closeCalendarModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition cursor-pointer" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.calendar.store') }}" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="type" id="modalTypeInput" value="holiday">

                <div>
                    <label class="block font-semibold text-slate-500 mb-1.5">Tanggal</label>
                    <input type="date" name="date" id="modalDateInput" required class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-3.5 py-2.5 font-mono text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                </div>

                <div id="modalActionBanner" class="rounded-xl border p-3.5 bg-rose-50 border-rose-200 text-rose-800">
                    <div id="modalActionTitle" class="font-bold text-xs">Jadikan Hari Libur</div>
                    <div id="modalActionDesc" class="text-[11px] mt-0.5 opacity-90">Peserta tidak wajib melakukan check-in pada tanggal ini.</div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-500 mb-1.5">Judul / Nama Agenda</label>
                    <input type="text" name="name" id="modalNameInput" required placeholder="Misal: Cuti Bersama / Masuk Penyesuaian" class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-3.5 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                </div>

                <div>
                    <label class="block font-semibold text-slate-500 mb-1.5">Keterangan (Opsional)</label>
                    <textarea name="description" id="modalDescInput" rows="2" placeholder="Catatan tambahan untuk peserta atau admin..." class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-3.5 py-2 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeCalendarModal()" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-2.5 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="modalSubmitBtn" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold px-5 py-2.5 transition cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>

            <form id="modalDeleteForm" method="POST" action="" class="hidden mt-3 pt-3 border-t border-slate-100">
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    data-confirm-title="Hapus Penyesuaian Tanggal?"
                    data-confirm-message="Penyesuaian tanggal ini akan dihapus dan kembali mengikuti jadwal default."
                    data-confirm-label="Ya, Hapus"
                    data-confirm-tone="danger"
                    class="w-full rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold py-2.5 transition cursor-pointer"
                >
                    Hapus Penyesuaian &amp; Kembalikan ke Default
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openCalendarModal(dateStr, dateLabel, targetType, name, description, entryId = null) {
        document.getElementById('modalDateInput').value = dateStr;
        document.getElementById('modalDateLabel').textContent = dateLabel;
        document.getElementById('modalTypeInput').value = targetType;

        const banner = document.getElementById('modalActionBanner');
        const titleEl = document.getElementById('modalActionTitle');
        const descEl = document.getElementById('modalActionDesc');
        const submitBtn = document.getElementById('modalSubmitBtn');
        const nameInput = document.getElementById('modalNameInput');

        if (targetType === 'workday') {
            banner.className = 'rounded-xl border p-3.5 bg-blue-50 border-blue-200 text-blue-800';
            titleEl.textContent = 'Jadikan Hari Kerja (Masuk Penyesuaian)';
            descEl.textContent = 'Peserta wajib check-in pada tanggal ini meskipun hari libur / akhir pekan.';
            submitBtn.textContent = 'Jadikan Hari Kerja';
            nameInput.placeholder = 'Misal: Masuk Penyesuaian / Lembur Proyek';
            nameInput.value = '';
            document.getElementById('modalDescInput').value = '';
        } else {
            banner.className = 'rounded-xl border p-3.5 bg-rose-50 border-rose-200 text-rose-800';
            titleEl.textContent = 'Jadikan Hari Libur';
            descEl.textContent = 'Peserta tidak wajib melakukan check-in pada tanggal ini.';
            submitBtn.textContent = 'Simpan Hari Libur';
            nameInput.placeholder = 'Misal: Cuti Bersama / Libur Perusahaan';
            nameInput.value = name || '';
            document.getElementById('modalDescInput').value = description || '';
        }

        const deleteForm = document.getElementById('modalDeleteForm');
        if (entryId) {
            deleteForm.action = `{{ url('/admin/calendar') }}/${entryId}`;
            deleteForm.classList.remove('hidden');
        } else {
            deleteForm.action = '';
            deleteForm.classList.add('hidden');
        }

        document.getElementById('calendarModal').classList.remove('hidden');
    }

    function closeCalendarModal() {
        document.getElementById('calendarModal').classList.add('hidden');
    }
</script>
@endpush
