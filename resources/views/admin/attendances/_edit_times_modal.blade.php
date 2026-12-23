@once
    @push('modals')
    <!-- Edit Single Check-in or Check-out Time Modal -->
    <div id="editAttendanceTimesModal" class="hidden fixed inset-0 bg-slate-900/45 backdrop-blur-sm z-[80] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 max-w-sm w-full p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 id="editTimesTitle" class="text-base font-bold text-slate-900">Edit Jam Presensi</h3>
                <p id="editTimesSubtitle" class="text-xs text-slate-500 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeEditTimesModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="editAttendanceTimesForm" method="POST" action="" class="mt-5 space-y-4">
            @csrf
            @method('PATCH')
            <input type="hidden" name="edit_field" id="editFieldInput" value="in">

            <div id="editCheckInGroup">
                <label for="editCheckInInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Jam Masuk
                </label>
                <input
                    id="editCheckInInput"
                    type="time"
                    name="check_in_time"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm font-mono font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-blue-700"
                >
            </div>

            <div id="editCheckOutGroup" class="hidden">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="editCheckOutInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        Jam Keluar
                    </label>
                    <button
                        type="button"
                        onclick="document.getElementById('editCheckOutInput').value = ''"
                        class="text-[10px] font-semibold text-slate-400 hover:text-rose-600 transition cursor-pointer"
                    >
                        Kosongkan
                    </button>
                </div>
                <input
                    id="editCheckOutInput"
                    type="time"
                    name="check_out_time"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm font-mono font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-blue-700"
                >
            </div>

            <div class="rounded-xl bg-blue-50/80 border border-blue-100 px-3.5 py-2.5 text-[11px] text-blue-800 leading-relaxed">
                Status ketepatan waktu, menit terlambat, durasi kerja, dan rekap bulanan akan dihitung ulang otomatis setelah disimpan.
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-1">
                <button type="button" onclick="closeEditTimesModal()" class="rounded-xl px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="rounded-xl px-5 py-2.5 bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
    @endpush
@endonce

@once
    @push('scripts')
    <script>
        function openEditTimesModal({ action, name, date, checkIn, checkOut, focusField }) {
            const modal = document.getElementById('editAttendanceTimesModal');
            const form = document.getElementById('editAttendanceTimesForm');
            const title = document.getElementById('editTimesTitle');
            const subtitle = document.getElementById('editTimesSubtitle');
            const fieldInput = document.getElementById('editFieldInput');
            const inGroup = document.getElementById('editCheckInGroup');
            const outGroup = document.getElementById('editCheckOutGroup');
            const inInput = document.getElementById('editCheckInInput');
            const outInput = document.getElementById('editCheckOutInput');

            if (!modal || !form) return;

            const isOut = focusField === 'out';
            form.action = action;
            fieldInput.value = isOut ? 'out' : 'in';
            title.textContent = isOut ? 'Edit Jam Keluar' : 'Edit Jam Masuk';
            subtitle.textContent = `${name} • ${date}`;
            inInput.value = checkIn || '';
            outInput.value = checkOut || '';

            if (isOut) {
                inGroup.classList.add('hidden');
                inInput.required = false;
                outGroup.classList.remove('hidden');
            } else {
                outGroup.classList.add('hidden');
                inGroup.classList.remove('hidden');
                inInput.required = true;
            }

            modal.classList.remove('hidden');

            setTimeout(() => {
                (isOut ? outInput : inInput)?.focus();
            }, 50);
        }

        function closeEditTimesModal() {
            document.getElementById('editAttendanceTimesModal')?.classList.add('hidden');
        }

        document.getElementById('editAttendanceTimesModal')?.addEventListener('click', (e) => {
            if (e.target.id === 'editAttendanceTimesModal') {
                closeEditTimesModal();
            }
        });
    </script>
    @endpush
@endonce
