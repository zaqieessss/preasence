@extends('layouts.admin')

@section('title', 'Edit Data User — '.$user->name)

@section('content')
    <div class="flex-1 flex flex-col justify-between bg-white rounded-2xl border border-slate-200/65 p-7 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
        <div>
            <!-- Header Row inside Form Page -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#0a1636] text-white text-sm font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ $user->name }}</h2>
                        <p class="text-xs text-slate-400">{{ $user->email }} &middot; Ubah informasi profil, role, dan kebijakan kerja</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.users.show', $user) }}" class="rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2.5 transition">
                        Lihat Detail
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 transition">
                        ← Kembali ke Tabel
                    </a>
                </div>
            </div>

            <!-- Complete Edit Form -->
            <form id="editUserFullForm" method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-6 space-y-6 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3">Informasi Dasar</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Email</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">No. HP / WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812..." class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Asal Sekolah / Divisi</label>
                            <input type="text" name="institution_or_division" value="{{ old('institution_or_division', $user->institution_or_division) }}" placeholder="SMK RPL / Magang Hub / Software Dev" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3">Role &amp; Penempatan WFO</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Role</label>
                            <select name="role" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                                <option value="pkl" @selected(old('role', $user->role) === 'pkl')>Siswa PKL</option>
                                <option value="magang" @selected(old('role', $user->role) === 'magang')>Magang Hub</option>
                                <option value="freelancer" @selected(old('role', $user->role) === 'freelancer')>Freelancer</option>
                                <option value="supervisor" @selected(old('role', $user->role) === 'supervisor')>Pembimbing</option>
                                <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Kebijakan Kerja</label>
                            <select name="work_policy_id" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                                <option value="">-- Pilih Kebijakan --</option>
                                @foreach ($policies as $policy)
                                    <option value="{{ $policy->id }}" @selected((string) old('work_policy_id', $user->work_policy_id) === (string) $policy->id)>
                                        {{ $policy->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Lokasi Kantor</label>
                            <select name="office_location_id" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                                <option value="">-- Semua Lokasi Aktif --</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}" @selected((string) old('office_location_id', $user->office_location_id) === (string) $loc->id)>
                                        {{ $loc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-600 mb-1.5">Nama Atasan Langsung (Untuk Lembur)</label>
                            <input
                                type="text"
                                name="supervisor_name"
                                value="{{ old('supervisor_name', $user->supervisor_name) }}"
                                maxlength="120"
                                placeholder="Ketik nama atasan langsung (opsional)"
                                class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-blue-800"
                            >
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3">Keamanan &amp; Status Akun</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1.5">Password Baru (Opsional)</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                        </div>

                        @if ($user->id !== auth()->id())
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1.5">Status Akun</label>
                                <select name="is_active" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 text-slate-900 focus:bg-white focus:outline-none focus:border-blue-800">
                                    <option value="1" @selected((string) old('is_active', $user->is_active ? '1' : '0') === '1')>Aktif</option>
                                    <option value="0" @selected((string) old('is_active', $user->is_active ? '1' : '0') === '0')>Nonaktif</option>
                                </select>
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="pt-6 mt-6 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($user->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            data-confirm-title="Hapus Akun User?"
                            data-confirm-message="Anda akan menghapus akun {{ $user->name }} beserta seluruh riwayat presensinya secara permanen."
                            data-confirm-label="Ya, Hapus"
                            data-confirm-tone="danger"
                            class="rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold px-4 py-2.5 transition cursor-pointer"
                        >
                            Hapus Akun Ini
                        </button>
                    </form>
                @endif
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-5 py-2.5 transition">
                    Batal
                </a>
                <button type="submit" form="editUserFullForm" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-6 py-2.5 transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
@endsection
