@extends('layouts.admin')

@section('title', 'Tambah Anggota Baru')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Tambah Anggota Baru</h2>
            <p class="text-xs text-slate-400 mt-0.5">Buat akun baru untuk Siswa PKL, Magang Hub, Freelancer, Pembimbing, atau Admin</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 transition">
            &larr; Kembali ke Data Peserta
        </a>
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" class="flex-1 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Nama Lengkap</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    placeholder="Contoh: Nadia Kusuma"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"
                >
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Alamat Email</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="nama@edrea.co.id"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"
                >
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Nomor HP / WhatsApp</label>
                <input
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    placeholder="0812xxxxxxxx"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"
                >
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Password Awal (Min. 6 Karakter)</label>
                <input
                    type="password"
                    name="password"
                    required
                    placeholder="Masukkan password awal"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"
                >
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Role Peserta</label>
                <select name="role" class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                    <option value="pkl" @selected(old('role') === 'pkl')>Siswa PKL</option>
                    <option value="magang" @selected(old('role') === 'magang')>Magang Hub</option>
                    <option value="freelancer" @selected(old('role') === 'freelancer')>Freelancer</option>
                    <option value="supervisor" @selected(old('role') === 'supervisor')>Pembimbing</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Asal Sekolah / Kampus / Divisi</label>
                <input
                    type="text"
                    name="institution_or_division"
                    value="{{ old('institution_or_division') }}"
                    placeholder="Misal: SMK Negeri 2 Yogyakarta / UGM / Frontend"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800"
                >
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Kebijakan Jam Kerja</label>
                <select name="work_policy_id" class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                    @foreach ($policies as $policy)
                        <option value="{{ $policy->id }}" @selected(old('work_policy_id', $policies->first()?->id) == $policy->id)>
                            {{ $policy->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Lokasi Kantor (Validasi GPS)</label>
                <select name="office_location_id" class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 focus:bg-white focus:outline-none focus:border-blue-800">
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('office_location_id', $locations->first()?->id) == $loc->id)>
                            {{ $loc->name }} (Radius {{ $loc->radius_meters }}m)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Nama Atasan Langsung (Untuk Lembur)</label>
                <input
                    type="text"
                    name="supervisor_name"
                    value="{{ old('supervisor_name') }}"
                    maxlength="120"
                    placeholder="Ketik nama atasan langsung (opsional)"
                    class="w-full rounded-xl bg-slate-50 border border-slate-200/75 px-4 py-2.5 text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-blue-800"
                >
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-5 py-2.5 transition">
                Batal
            </a>
            <button type="submit" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-6 py-2.5 transition cursor-pointer">
                Simpan Anggota Baru
            </button>
        </div>
    </form>
@endsection
