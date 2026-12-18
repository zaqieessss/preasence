@extends('layouts.admin')

@section('title', 'Pengaturan Kantor & Kebijakan')

@section('content')
    <div class="flex items-center justify-start shrink-0">
        <div class="inline-flex bg-white p-1.5 rounded-2xl border border-slate-200/65 shadow-[0_1px_6px_rgba(15,23,42,0.03)]">
            <a href="{{ route('admin.settings.index', ['tab' => 'policies']) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'policies' ? 'bg-[#0a1636] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">Kebijakan Kerja</a>
            <a href="{{ route('admin.settings.index', ['tab' => 'locations']) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'locations' ? 'bg-[#0a1636] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">Lokasi Kantor</a>
            <a href="{{ route('admin.settings.index', ['tab' => 'holidays']) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'holidays' ? 'bg-[#0a1636] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">Hari Libur</a>
            <a href="{{ route('admin.settings.index', ['tab' => 'themes']) }}" class="px-5 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'themes' ? 'bg-[#0a1636] text-white shadow-xs' : 'text-slate-500 hover:text-blue-900' }}">Hiasan Hari Besar</a>
        </div>
    </div>

    @if ($tab === 'policies')
        <div class="flex-1 grid grid-cols-1 {{ $policies->count() > 1 ? 'lg:grid-cols-2' : '' }} gap-5">
            @foreach ($policies as $policy)
                <form method="POST" action="{{ route('admin.settings.policies.update', $policy) }}" class="bg-white rounded-2xl border border-slate-200/65 p-7 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-6 text-xs">
                    <div class="space-y-5">
                        @csrf
                        @method('PUT')
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $policy->name }}</h3>
                                <p class="text-[11px] text-slate-400 mt-0.5">Berlaku seragam untuk PKL, Magang Hub &amp; Freelancer PT Edrea Global Group</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-900 font-bold uppercase text-[10px]">{{ $policy->work_mode }}</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-500 mb-1.5">Nama Kebijakan</label>
                                <input type="text" name="name" value="{{ $policy->name }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Mode Kerja</label>
                                <select name="work_mode" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none">
                                    <option value="wfo" @selected($policy->work_mode === 'wfo')>WFO (Wajib di Kantor)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Toleransi Keterlambatan (Menit)</label>
                                <input type="number" name="late_tolerance_minutes" value="{{ $policy->late_tolerance_minutes }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Jam Masuk</label>
                                <input type="time" name="start_time" value="{{ substr($policy->start_time, 0, 5) }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Jam Pulang</label>
                                <input type="time" name="end_time" value="{{ substr($policy->end_time, 0, 5) }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Kuota Toleransi / Minggu</label>
                                <input type="number" name="weekly_grace_quota" value="{{ $policy->weekly_grace_quota }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div class="flex flex-col justify-center gap-2.5 pt-3">
                                <label class="inline-flex items-center gap-2 text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="require_gps_radius" value="1" @checked($policy->require_gps_radius) class="rounded border-slate-300 text-blue-900">
                                    <span>Wajib Validasi Radius GPS</span>
                                </label>
                                <label class="inline-flex items-center gap-2 text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="require_logbook" value="1" @checked($policy->require_logbook) class="rounded border-slate-300 text-blue-900">
                                    <span>Wajib Isi Logbook saat Check-out</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold px-6 py-2.5 transition cursor-pointer">Simpan Kebijakan</button>
                    </div>
                </form>
            @endforeach
        </div>
    @elseif ($tab === 'locations')
        <div class="flex-1 grid grid-cols-1 {{ $locations->count() > 1 ? 'lg:grid-cols-2' : '' }} gap-5">
            @foreach ($locations as $loc)
                <form method="POST" action="{{ route('admin.settings.locations.update', $loc) }}" class="bg-white rounded-2xl border border-slate-200/65 p-7 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-6 text-xs">
                    <div class="space-y-5">
                        @csrf
                        @method('PUT')
                        <div class="pb-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $loc->name }}</h3>
                                <p class="text-[11px] text-slate-400 mt-0.5">Titik pusat GPS dan radius batas absensi WFO (klik peta atau gunakan GPS saat ini)</p>
                            </div>
                            <button type="button" onclick="useCurrentOfficeGps({{ $loc->id }})" class="rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold px-4 py-2 transition cursor-pointer">
                                Ambil Lokasi Saya Saat Ini
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Nama Lokasi</label>
                                <input type="text" name="name" value="{{ $loc->name }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Alamat</label>
                                <input type="text" name="address" value="{{ $loc->address }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Latitude</label>
                                <input id="lat-{{ $loc->id }}" type="text" name="latitude" value="{{ $loc->latitude }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 font-mono focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Longitude</label>
                                <input id="lng-{{ $loc->id }}" type="text" name="longitude" value="{{ $loc->longitude }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 font-mono focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1.5">Radius Toleransi (Meter)</label>
                                <input id="rad-{{ $loc->id }}" type="number" name="radius_meters" value="{{ $loc->radius_meters }}" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 font-mono focus:bg-white focus:outline-none focus:border-blue-800">
                            </div>
                        </div>

                        <div id="locMap-{{ $loc->id }}" class="w-full h-64 rounded-2xl bg-slate-100 border border-slate-200/70 z-10"></div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold px-6 py-2.5 transition cursor-pointer">Update Lokasi</button>
                    </div>
                </form>
            @endforeach
        </div>
    @elseif ($tab === 'holidays')
        <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5">
            <form method="POST" action="{{ route('admin.settings.holidays.store') }}" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-5 text-xs">
                <div class="space-y-4">
                    @csrf
                    <h3 class="text-base font-bold text-slate-900">Tambah Hari Libur</h3>
                    <div>
                        <label class="block font-semibold text-slate-500 mb-1.5">Tanggal</label>
                        <input type="date" name="date" required class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-500 mb-1.5">Nama Hari Libur</label>
                        <input type="text" name="name" required placeholder="Misal: Hari Kemerdekaan" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none focus:border-blue-800">
                    </div>
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold py-2.5 transition cursor-pointer">Simpan Hari Libur</button>
            </form>

            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/65 p-6 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between text-xs">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <h3 class="text-base font-bold text-slate-900">Daftar Hari Libur &amp; Penyesuaian</h3>
                        <a href="{{ route('admin.calendar.index') }}" class="rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 font-semibold px-3.5 py-2 transition">
                            Buka Kalender Kerja &rarr;
                        </a>
                    </div>
                    <div class="space-y-2.5 max-h-[420px] overflow-y-auto clean-scroll pr-1">
                        @forelse ($holidays as $holiday)
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 border border-slate-100 px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $holiday->type === 'workday' ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $holiday->type === 'workday' ? 'Hari Kerja' : 'Libur' }}
                                    </span>
                                    <span class="font-bold text-slate-900">{{ $holiday->name }}</span>
                                    <span class="text-slate-400">{{ $holiday->date->translatedFormat('d F Y') }}</span>
                                </div>
                                <form method="POST" action="{{ route('admin.settings.holidays.destroy', $holiday) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        data-confirm-title="Hapus Hari Libur?"
                                        data-confirm-message="Hapus {{ $holiday->name }} ({{ $holiday->date->translatedFormat('d F Y') }})?"
                                        data-confirm-label="Ya, Hapus"
                                        data-confirm-tone="danger"
                                        class="text-rose-500 font-semibold hover:underline cursor-pointer"
                                    >Hapus</button>
                                </form>
                            </div>
                        @empty
                            <div class="py-12 text-center text-slate-400">Belum ada data hari libur yang ditambahkan.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @elseif ($tab === 'themes')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <form method="POST" action="{{ route('admin.settings.seasonal.update') }}" class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/65 p-7 shadow-[0_1px_6px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-6 text-xs">
                <div class="space-y-5">
                    @csrf
                    @method('PUT')
                    <div class="pb-4 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-900">Pengaturan Hiasan Hari Besar</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Menampilkan atau menyembunyikan hiasan tematik &amp; partikel di halaman login serta dashboard.</p>
                    </div>

                    <div class="rounded-2xl bg-slate-50/90 border border-slate-200/70 p-4 space-y-3">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="seasonal_decorations_enabled" value="1" @checked($seasonalEnabled) class="mt-0.5 rounded border-slate-300 text-blue-900">
                            <div>
                                <div class="font-bold text-slate-900">Aktifkan Hiasan Hari Besar Otomatis</div>
                                <div class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                    Jika dimatikan, seluruh icon sudut, stiker halaman login, dan efek partikel (salju/kilau/kelopak) akan dinonaktifkan di seluruh website.
                                </div>
                            </div>
                        </label>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-500 mb-1.5">Mode Tema (Otomatis / Uji Coba)</label>
                        <select name="seasonal_theme_override" class="w-full rounded-xl bg-slate-50 border border-slate-200/70 px-4 py-2.5 focus:bg-white focus:outline-none">
                            <option value="auto" @selected(($seasonalOverride ?? 'auto') === 'auto')>Otomatis Sesuai Tanggal Kalender</option>
                            <option value="imlek" @selected(($seasonalOverride ?? 'auto') === 'imlek')>1. Uji Coba: Tahun Baru Imlek</option>
                            <option value="valentine" @selected(($seasonalOverride ?? 'auto') === 'valentine')>2. Uji Coba: Valentine's Day</option>
                            <option value="eid_fitri" @selected(($seasonalOverride ?? 'auto') === 'eid_fitri')>3. Uji Coba: Idul Fitri</option>
                            <option value="eid_adha" @selected(($seasonalOverride ?? 'auto') === 'eid_adha')>4. Uji Coba: Idul Adha</option>
                            <option value="halloween" @selected(($seasonalOverride ?? 'auto') === 'halloween')>5. Uji Coba: Halloween</option>
                            <option value="christmas" @selected(($seasonalOverride ?? 'auto') === 'christmas')>6. Uji Coba: Natal</option>
                        </select>
                    </div>

                    <div class="rounded-2xl bg-blue-50/70 border border-blue-100 p-4">
                        <div class="text-[11px] font-semibold text-blue-900">Status Hari Ini ({{ now('Asia/Jakarta')->translatedFormat('d M Y') }})</div>
                        <div class="text-sm font-bold text-slate-900 mt-1">
                            @if (! $seasonalEnabled)
                                Nonaktif (Dimatikan Admin)
                            @elseif ($currentSeasonalTheme)
                                Tema Aktif: {{ $currentSeasonalMeta['label'] ?? $currentSeasonalTheme }}
                            @else
                                Tidak ada hari besar aktif hari ini (Tampilan Default)
                            @endif
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="rounded-xl bg-[#0a1636] hover:bg-[#050b1c] text-white font-semibold px-6 py-2.5 transition cursor-pointer">Simpan Pengaturan</button>
                </div>
            </form>

            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/65 p-7 shadow-[0_1px_6px_rgba(15,23,42,0.03)] text-xs">
                <h3 class="text-base font-bold text-slate-900 mb-1">Kalender Tema Hari Besar (2026 &ndash; 2027)</h3>
                <p class="text-[11px] text-slate-400 mb-5">Tema otomatis aktif sesuai rentang tanggal di bawah ini apabila fitur diaktifkan.</p>
                <div class="space-y-3">
                    @php
                        $scheduleRows = [
                            ['icon' => 'lantern', 'title' => 'Tahun Baru Imlek', 'dates' => '16–19 Feb 2026 • 5–8 Feb 2027'],
                            ['icon' => 'heart', 'title' => "Valentine's Day", 'dates' => '12–15 Februari (tiap tahun)'],
                            ['icon' => 'ketupat', 'title' => 'Hari Raya Idul Fitri', 'dates' => '20–26 Mar 2026 • 9–15 Mar 2027'],
                            ['icon' => 'sheep', 'title' => 'Hari Raya Idul Adha', 'dates' => '26–28 Mei 2026 • 15–18 Mei 2027'],
                            ['icon' => 'pumpkin', 'title' => 'Halloween', 'dates' => '29–31 Oktober (tiap tahun)'],
                            ['icon' => 'tree', 'title' => 'Natal & Akhir Tahun', 'dates' => '1–31 Desember (tiap tahun)'],
                        ];
                    @endphp
                    @foreach ($scheduleRows as $row)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50/80 border border-slate-100 px-4 py-3">
                            <div class="flex items-center gap-3">
                                @include('partials.seasonal-icon', ['name' => $row['icon'], 'class' => 'w-6 h-6 shrink-0'])
                                <span class="font-bold text-slate-900">{{ $row['title'] }}</span>
                            </div>
                            <span class="text-[11px] font-medium text-slate-500 text-right">{{ $row['dates'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endsection

@if ($tab === 'locations')
@push('scripts')
<script>
    const officeMaps = {};

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.L === 'undefined') return;
        const L = window.L;

        const pinIcon = L.divIcon({
            className: '',
            html: '<div style="width:18px;height:18px;border-radius:9999px;background:#0a1636;border:3px solid #ffffff;box-shadow:0 2px 6px rgba(0,0,0,0.35);"></div>',
            iconSize: [18, 18],
            iconAnchor: [9, 9],
        });

        @foreach ($locations as $loc)
            (() => {
                const id = {{ $loc->id }};
                const latInput = document.getElementById(`lat-${id}`);
                const lngInput = document.getElementById(`lng-${id}`);
                const radInput = document.getElementById(`rad-${id}`);

                const initLat = parseFloat(latInput.value) || -6.2;
                const initLng = parseFloat(lngInput.value) || 106.8166;
                const initRad = parseInt(radInput.value) || 100;

                const map = L.map(`locMap-${id}`).setView([initLat, initLng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                const marker = L.marker([initLat, initLng], { draggable: true, icon: pinIcon }).addTo(map);
                const circle = L.circle([initLat, initLng], {
                    color: '#2563eb',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.15,
                    radius: initRad
                }).addTo(map);

                const syncPoint = (lat, lng) => {
                    latInput.value = lat.toFixed(7);
                    lngInput.value = lng.toFixed(7);
                    marker.setLatLng([lat, lng]);
                    circle.setLatLng([lat, lng]);
                };

                marker.on('dragend', (e) => {
                    const pos = e.target.getLatLng();
                    syncPoint(pos.lat, pos.lng);
                });

                map.on('click', (e) => {
                    syncPoint(e.latlng.lat, e.latlng.lng);
                });

                radInput.addEventListener('input', () => {
                    circle.setRadius(parseInt(radInput.value) || 100);
                });

                setTimeout(() => map.invalidateSize(), 150);
                officeMaps[id] = { map, syncPoint };
            })();
        @endforeach
    });

    function useCurrentOfficeGps(id) {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung GPS.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const entry = officeMaps[id];
                if (entry) {
                    entry.syncPoint(pos.coords.latitude, pos.coords.longitude);
                    entry.map.setView([pos.coords.latitude, pos.coords.longitude], 17);
                }
            },
            () => alert('Gagal mengambil lokasi. Pastikan izin lokasi browser diaktifkan.'),
            { enableHighAccuracy: true, maximumAge: 0, timeout: 10000 }
        );
    }
</script>
@endpush
@endif
