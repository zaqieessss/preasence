@extends('layouts.admin')

@section('title', 'Kirim Notifikasi Push')

@section('content')
    <!-- Status Banner -->
    <div class="rounded-2xl border px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs {{ $isConfigured ? 'bg-emerald-50/80 border-emerald-200 text-emerald-900' : 'bg-amber-50/80 border-amber-200 text-amber-900' }}">
        <div class="flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $isConfigured ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <span class="font-bold">
                    {{ $isConfigured ? 'Firebase Cloud Messaging (FCM) Aktif' : 'Firebase Service Account Belum Dipasang' }}
                </span>
                <span class="text-[11px] opacity-85">
                    @if ($isConfigured)
                        &bull; {{ $registeredCount }} dari {{ $workers->count() }} peserta aktif terdaftar perangkat Android-nya.
                    @else
                        &bull; Letakkan Service Account JSON di <code>storage/app/firebase-credentials.json</code> ({{ $registeredCount }} perangkat terdaftar).
                    @endif
                </span>
            </div>
        </div>
    </div>

    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Form Kirim Notifikasi Kustom -->
        <form method="POST" action="{{ route('admin.notifications.send') }}" class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/65 p-5 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-4 text-xs">
            @csrf
            <div class="space-y-3.5 flex-1 flex flex-col">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Kirim Notifikasi Kustom (FCM)</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Kirim pengumuman atau pengingat langsung ke HP peserta.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Preset Cepat</label>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="fillPreset('Waktunya Check-in Preasence', 'Selamat pagi! Jangan lupa segera melakukan Check-in kamera & GPS sebelum jam masuk.')" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 font-semibold transition cursor-pointer">Ingatkan Check-in</button>
                        <button type="button" onclick="fillPreset('Jangan Lupa Check-out', 'Jam kerja hampir selesai. Silakan foto selfie & isi logbook Check-out hari ini.')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold transition cursor-pointer">Ingatkan Check-out</button>
                        <button type="button" onclick="fillPreset('Pengumuman Kantor', 'Mohon perhatian seluruh peserta, silakan cek informasi terbaru dari pembimbing/admin.')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition cursor-pointer">Pengumuman</button>
                    </div>
                </div>

                <div class="space-y-2.5 flex-1 flex flex-col">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Target Penerima</label>
                        <select id="targetTypeSelect" name="target_type" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 focus:bg-white focus:outline-none">
                            <option value="all">Semua Peserta Aktif ({{ $registeredCount }} perangkat)</option>
                            <option value="role">Berdasarkan Role (PKL / Magang / Freelancer)</option>
                            <option value="user">Peserta Tertentu</option>
                        </select>
                    </div>

                    <div id="targetRoleBox" class="hidden">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pilih Role</label>
                        <select name="target_role" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 focus:bg-white focus:outline-none">
                            <option value="pkl">Siswa PKL</option>
                            <option value="magang">Magang Hub</option>
                            <option value="freelancer">Freelancer</option>
                        </select>
                    </div>

                    <div id="targetUserBox" class="hidden">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pilih Peserta</label>
                        <select name="target_user_id" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 focus:bg-white focus:outline-none">
                            @foreach ($workers as $w)
                                <option value="{{ $w->id }}">
                                    {{ $w->name }} ({{ strtoupper($w->role) }}) {{ $w->fcm_token ? '— Terdaftar FCM' : '— Belum ada token' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Judul Notifikasi</label>
                        <input id="notifTitle" type="text" name="title" required maxlength="120" placeholder="Misal: Pengingat Check-in Pagi" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 focus:bg-white focus:outline-none">
                    </div>

                    <div class="flex-1 flex flex-col">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Isi Pesan</label>
                        <textarea id="notifBody" name="body" rows="4" required maxlength="500" placeholder="Tuliskan pesan notifikasi untuk peserta..." class="w-full flex-1 min-h-[110px] rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2 focus:bg-white focus:outline-none resize-none"></textarea>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold py-2.5 shadow-[0_6px_16px_rgba(10,22,54,0.16)] transition flex items-center justify-center gap-2 cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
                <span>Kirim Notifikasi Sekarang</span>
            </button>
        </form>

        <!-- Riwayat Pengiriman -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/65 p-5 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col text-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Push Notifikasi</h2>
                <span class="text-[11px] text-slate-400">5 pengiriman terakhir</span>
            </div>
            <div class="space-y-2.5">
                @forelse ($history as $item)
                    <div class="rounded-xl bg-slate-50/85 border border-slate-100 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $item->title }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-blue-50 text-blue-800">
                                    {{ $item->target_type === 'all' ? 'Semua' : ($item->target_type === 'role' ? strtoupper($item->target_value) : 'Perorangan') }}
                                </span>
                            </div>
                            <p class="text-slate-600 mt-0.5 line-clamp-2">{{ $item->body }}</p>
                            <p class="text-[10px] text-slate-400 mt-1">
                                Oleh {{ $item->sender?->name ?? 'Admin' }} &bull; {{ $item->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </p>
                        </div>
                        <div class="flex sm:flex-col items-end gap-1.5 shrink-0">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $item->sent_count > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $item->sent_count }}/{{ $item->recipients_count }} terkirim
                            </span>
                            <button
                                type="button"
                                onclick='fillPreset(@json($item->title), @json($item->body))'
                                class="text-[10px] font-semibold text-blue-700 hover:text-blue-900 hover:underline cursor-pointer"
                            >
                                Pakai ulang
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-400">Belum ada riwayat notifikasi kustom yang dikirim.</div>
                @endforelse
            </div>
        </div>
    </div>

    <script>
        function fillPreset(title, body) {
            document.getElementById('notifTitle').value = title;
            document.getElementById('notifBody').value = body;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const select = document.getElementById('targetTypeSelect');
            const roleBox = document.getElementById('targetRoleBox');
            const userBox = document.getElementById('targetUserBox');

            function syncTarget() {
                roleBox.classList.toggle('hidden', select.value !== 'role');
                userBox.classList.toggle('hidden', select.value !== 'user');
            }

            select.addEventListener('change', syncTarget);
            syncTarget();
        });
    </script>
@endsection
