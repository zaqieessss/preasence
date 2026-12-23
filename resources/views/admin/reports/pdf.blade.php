<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Presensi Bulanan — {{ $periodLabel }}</title>
    <style>
        @page {
            margin: 24px 28px 34px 28px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #0f172a;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .top-accent {
            height: 5px;
            background: #0a1636;
            border-radius: 4px;
            margin-bottom: 16px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            border-bottom: 1.5px solid #e2e8f0;
            padding-bottom: 12px;
        }
        .header-table td {
            vertical-align: top;
            padding-bottom: 12px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #0a1636;
            margin: 0;
        }
        .brand-highlight {
            color: #1d4ed8;
        }
        .company-name {
            font-size: 11px;
            font-weight: bold;
            color: #1e293b;
            margin-top: 2px;
        }
        .brand-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .doc-meta {
            text-align: right;
        }
        .doc-badge {
            display: inline-block;
            background-color: #eff6ff;
            color: #1e3a8a;
            border: 1px solid #bfdbfe;
            font-size: 9px;
            font-weight: bold;
            padding: 3px 10px;
            border-radius: 12px;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .doc-period {
            font-size: 14px;
            font-weight: bold;
            color: #0a1636;
        }
        .doc-info {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 16px -8px;
        }
        .kpi-card {
            width: 25%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
        }
        .kpi-card-navy {
            background-color: #0a1636;
            border-color: #0a1636;
            color: #ffffff;
        }
        .kpi-label {
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: bold;
        }
        .kpi-card-navy .kpi-label {
            color: #bfdbfe;
        }
        .kpi-value {
            font-size: 17px;
            font-weight: bold;
            margin-top: 4px;
            color: #0f172a;
        }
        .kpi-card-navy .kpi-value {
            color: #ffffff;
        }
        .kpi-sub {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .kpi-card-navy .kpi-sub {
            color: #cbd5e1;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .data-table thead th {
            background-color: #0a1636;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 9px 8px;
            text-align: left;
        }
        .data-table thead th.center {
            text-align: center;
        }
        .data-table thead th.right {
            text-align: right;
        }
        .data-table tbody td {
            padding: 8px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .data-table tfoot td {
            background-color: #eff6ff;
            border-top: 1.5px solid #1e3a8a;
            border-bottom: 1.5px solid #1e3a8a;
            padding: 9px 8px;
            font-weight: bold;
            color: #0a1636;
        }
        .center {
            text-align: center;
        }
        .right {
            text-align: right;
        }
        .name-main {
            font-weight: bold;
            color: #0f172a;
            font-size: 10.5px;
        }
        .name-sub {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 1px;
        }
        .role-pill {
            display: inline-block;
            background-color: #eff6ff;
            color: #1e40af;
            border: 1px solid #dbeafe;
            font-size: 8px;
            font-weight: bold;
            padding: 2px 7px;
            border-radius: 10px;
            text-transform: uppercase;
        }
        .text-emerald { color: #059669; font-weight: bold; }
        .text-blue { color: #1d4ed8; font-weight: bold; }
        .text-amber { color: #d97706; font-weight: bold; }
        .text-rose { color: #e11d48; font-weight: bold; }
        .text-indigo { color: #4f46e5; font-weight: bold; }

        .bottom-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .bottom-table td {
            vertical-align: top;
        }
        .note-box {
            background-color: #f8fafc;
            border-left: 3px solid #0a1636;
            padding: 9px 12px;
            font-size: 8.8px;
            color: #475569;
            width: 60%;
        }
        .sig-box {
            text-align: center;
            width: 35%;
            padding-left: 24px;
            font-size: 9.5px;
            color: #334155;
        }
        .sig-space {
            height: 46px;
        }
        .sig-name {
            font-weight: bold;
            color: #0a1636;
            border-top: 1px solid #94a3b8;
            display: inline-block;
            padding-top: 4px;
            min-width: 170px;
        }
        .page-footer {
            position: fixed;
            bottom: -18px;
            left: 0;
            right: 0;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="top-accent"></div>

    <!-- Corporate Header -->
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <table>
                    <tr>
                        @if (!empty($logoBase64))
                            <td style="width: 48px; vertical-align: middle; padding-right: 10px;">
                                <img src="{{ $logoBase64 }}" alt="Logo" style="width: 42px; height: 42px; object-fit: contain;">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="brand-title">PT EDREA GLOBAL GROUP</div>
                            <div class="brand-sub">Jl. Raya Berbah Utara Jagalan, RT.007/RW.002, Tegaltirto, Berbah, Sleman, D.I. Yogyakarta 55573</div>
                            <div class="brand-sub">Telp/WA: +62 821-2021-6607 &bull; Email: info@edreaglobal.id &bull; www.edreaglobal.id</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="doc-meta" style="width: 42%;">
                <div class="doc-badge">Rekapitulasi Kehadiran Bulanan</div>
                <div class="doc-period">Periode: {{ $periodLabel }} ({{ $totals['effective_work_days'] }} Hari Kerja)</div>
                <div class="doc-info">Kategori: {{ $roleLabel }}</div>
                <div class="doc-info">Dicetak: {{ $printedAt }} oleh {{ $printedBy }}</div>
            </td>
        </tr>
    </table>

    <!-- Executive KPI Strip -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card kpi-card-navy">
                <div class="kpi-label">Hari Kerja &amp; Peserta</div>
                <div class="kpi-value">{{ $totals['effective_work_days'] }} Hari</div>
                <div class="kpi-sub">{{ $totals['participants'] }} peserta aktif</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Kehadiran</div>
                <div class="kpi-value" style="color: #047857;">{{ $totals['present'] }} Hari</div>
                <div class="kpi-sub">Disetujui: {{ $totals['approved_present'] }} hari</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Keterlambatan</div>
                <div class="kpi-value" style="color: #d97706;">{{ $totals['late'] }} Kali</div>
                <div class="kpi-sub">Total {{ $totals['late_minutes'] }} menit terlambat</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Sakit, Izin &amp; Alpa</div>
                <div class="kpi-value" style="color: #e11d48;">{{ $totals['alpha'] }} Alpa</div>
                <div class="kpi-sub">Sakit: {{ $totals['sick_days'] }} hr &middot; Izin: {{ $totals['permit_days'] }} hr</div>
            </td>
        </tr>
    </table>

    <!-- Main Attendance Recap Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="center">No</th>
                <th style="width: 24%;">Nama Peserta</th>
                <th style="width: 11%;">Kategori</th>
                <th style="width: 9%;" class="center">Terlambat</th>
                <th style="width: 14%;" class="center">Jam Kerja</th>
                <th style="width: 14%;" class="center">Jam Lembur</th>
                <th style="width: 5%;" class="center">Sakit</th>
                <th style="width: 5%;" class="center">Izin</th>
                <th style="width: 6%;" class="center">Alpa</th>
                <th style="width: 8%;" class="center">Hari Kerja</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary as $index => $row)
                <tr>
                    <td class="center" style="color: #64748b;">{{ $index + 1 }}</td>
                    <td>
                        <div class="name-main">{{ $row['user']->name }}</div>
                        <div class="name-sub">{{ $row['user']->institution_or_division ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="role-pill">{{ $row['user']->role === 'magang' ? 'Magang Hub' : strtoupper($row['user']->role) }}</span>
                    </td>
                    <td class="center text-amber">{{ $row['late_minutes'] }} menit</td>
                    <td class="center" style="font-weight: bold;">{{ intdiv($row['work_minutes'], 60) }} jam {{ $row['work_minutes'] % 60 }} menit</td>
                    <td class="center" style="font-weight: bold; color: #4338ca;">{{ intdiv($row['overtime_minutes'], 60) }} jam {{ $row['overtime_minutes'] % 60 }} menit</td>
                    <td class="center">{{ $row['sick_days'] }}</td>
                    <td class="center">{{ $row['permit_days'] }}</td>
                    <td class="center text-rose">{{ $row['alpha'] }}</td>
                    <td class="center text-blue" style="font-weight: bold;">{{ $row['present'] }} hr</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="center" style="padding: 24px; color: #64748b;">
                        Tidak ada data peserta pada periode dan kategori ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signature -->
    <table class="bottom-table">
        <tr>
            <td style="width: 65%;"></td>
            <td class="sig-box">
                <div>Sleman, {{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>Pembimbing Lapangan / HRD</strong></div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $printedBy }}</div>
                <div style="font-size: 8.5px; color: #64748b; margin-top: 2px;">PT Edrea Global Group</div>
            </td>
        </tr>
    </table>

    <div class="page-footer">
        Preasence &bull; PT Edrea Global Group &mdash; Laporan Resmi Presensi Bulanan ({{ $periodLabel }})
    </div>
</body>
</html>
