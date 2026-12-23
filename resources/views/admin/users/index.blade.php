@extends('layouts.admin')

@section('title', 'Data User')

@section('content')
    <!-- Filter & Action Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/65 p-4 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-wrap items-center justify-between gap-3 shrink-0">
        <form method="GET" action="{{ route('admin.users.index') }}" data-realtime-filter class="flex flex-wrap items-center gap-3 flex-1">
            <select name="role" class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:outline-none">
                <option value="">Semua Role</option>
                <option value="pkl" @selected($role === 'pkl')>PKL</option>
                <option value="magang" @selected($role === 'magang')>Magang Hub</option>
                <option value="freelancer" @selected($role === 'freelancer')>Freelancer</option>
                <option value="supervisor" @selected($role === 'supervisor')>Pembimbing</option>
                <option value="admin" @selected($role === 'admin')>Admin</option>
            </select>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, atau sekolah/divisi..." class="flex-1 min-w-[200px] rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none">
            <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2 transition">
                Reset
            </a>
        </form>

        <a
            href="{{ route('admin.users.create') }}"
            class="inline-flex items-center gap-2 bg-[#0a1636] hover:bg-[#050b1c] text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition cursor-pointer shrink-0"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah User</span>
        </a>
    </div>

    <!-- Modern Users Table (Stretched to match sidebar height) -->
    <div class="flex-1 flex flex-col justify-between bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] overflow-x-auto">
        <table class="w-full text-left text-xs border-separate border-spacing-0">
            <thead>
                <tr class="bg-slate-50/90 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
                    <th class="py-3.5 pl-4 pr-4 rounded-l-xl">Peserta &amp; Email</th>
                    <th class="py-3.5 px-4">Role</th>
                    <th class="py-3.5 px-4">Asal / Divisi</th>
                    <th class="py-3.5 px-4">Kebijakan Kerja</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 pl-4 pr-4 rounded-r-xl text-right">Aksi (RUD)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr class="hover:bg-blue-50/35 transition">
                        <td class="py-4 pl-4 pr-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-blue-50 text-[#0a1636] text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $user->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-800 font-semibold uppercase text-[10px]">
                                {{ $user->role === 'magang' ? 'Magang Hub' : $user->role }}
                            </span>
                        </td>
                        <td class="py-4 px-4 text-slate-600">{{ $user->institution_or_division ?? '-' }}</td>
                        <td class="py-4 px-4 text-slate-600">{{ $user->workPolicy?->name ?? 'Default / Admin' }}</td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-4 pl-4 pr-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <!-- READ (Dedicated Page) -->
                                <a
                                    href="{{ route('admin.users.show', $user) }}"
                                    title="Lihat Detail"
                                    class="w-8 h-8 rounded-xl bg-blue-50/80 hover:bg-blue-100 text-blue-700 inline-flex items-center justify-center transition"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </a>

                                <!-- UPDATE (Dedicated Page) -->
                                <a
                                    href="{{ route('admin.users.edit', $user) }}"
                                    title="Edit User"
                                    class="w-8 h-8 rounded-xl bg-amber-50/90 hover:bg-amber-100 text-amber-700 inline-flex items-center justify-center transition"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                    </svg>
                                </a>

                                <!-- DELETE -->
                                @if ($user->id !== auth()->id())
                                    <button
                                        type="button"
                                        onclick="openDeleteModal({{ \Illuminate\Support\Js::from(['name' => $user->name, 'delete_url' => route('admin.users.destroy', $user)]) }})"
                                        title="Hapus User"
                                        class="w-8 h-8 rounded-xl bg-rose-50/90 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                @else
                                    <span class="w-8 h-8 rounded-xl bg-slate-50 text-slate-300 inline-flex items-center justify-center" title="Akun Anda sendiri">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            Belum ada data pengguna yang cocok dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $users->links('components.modern-pagination') }}
    </div>

    @push('modals')
    <!-- DELETE Confirmation Modal -->
    <div id="deleteUserModal" class="hidden fixed inset-0 bg-slate-900/45 backdrop-blur-sm z-[80] flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl text-center">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-900">Hapus Akun User?</h3>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Anda akan menghapus akun <strong id="deleteUserName" class="text-slate-800"></strong> beserta riwayat absensinya secara permanen.
            </p>

            <form id="deleteUserForm" method="POST" action="" class="mt-6 flex items-center justify-center gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeModal('deleteUserModal')" class="flex-1 rounded-xl px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 rounded-xl px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
    @endpush
@endsection

@push('scripts')
<script>
    function openModal(id) {
        document.getElementById(id)?.classList.remove('hidden');
    }

    function closeModal(id) {
        document.getElementById(id)?.classList.add('hidden');
    }

    function openDeleteModal(user) {
        document.getElementById('deleteUserForm').action = user.delete_url;
        document.getElementById('deleteUserName').textContent = user.name;
        openModal('deleteUserModal');
    }
</script>
@endpush
