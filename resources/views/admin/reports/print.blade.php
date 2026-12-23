<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview Cetak Rekap Kehadiran — {{ $periodLabel }} | PT Edrea Global Group</title>
    <link rel="icon" type="image/png" href="{{ asset('images/app-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0a1636;
            color: #ffffff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 4px 16px rgba(10, 22, 54, 0.2);
        }
        .toolbar-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }
        .toolbar-badge {
            background: rgba(56, 189, 248, 0.2);
            color: #7dd3fc;
            border: 1px solid rgba(125, 211, 252, 0.3);
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }
        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 9px 20px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary:hover { background: #1d4ed8; }
        .preview-stage {
            padding: 28px 16px 48px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
        }
        .sheet {
            width: 297mm;
            min-height: 210mm;
            background: #ffffff;
            padding: 13mm 15mm;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.16);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .letterhead {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px solid #0a1636;
            position: relative;
        }
        .letterhead::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            height: 1px;
            background: #2563eb;
        }
        .company-block {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .company-logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }
        .company-name {
            font-size: 16px;
            font-weight: 800;
            color: #0a1636;
            letter-spacing: 0.4px;
            margin: 0;
        }
        .company-address {
            font-size: 10px;
            color: #475569;
            margin-top: 3px;
            line-height: 1.45;
        }
        .doc-meta {
            text-align: right;
            font-size: 10px;
            color: #475569;
            line-height: 1.5;
        }
        .doc-meta-title {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 700;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 3px 9px;
            border-radius: 999px;
            margin-bottom: 4px;
        }
        .report-heading {
            margin: 16px 0 12px;
            display: flex;
            align-items: baseline;
            justify-content: space-between;
        }
        .report-heading h2 {
            margin: 0;
            font-size: 14px;
            font-weight: 800;
            color: #0a1636;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .report-heading span {
            font-size: 11px;
            font-weight: 600;
            color: #334155;
        }
        table.recap {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        table.recap thead th {
            background: #0a1636;
            color: #ffffff;
            padding: 8px 8px;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid #0a1636;
        }
        table.recap tbody td {
            padding: 7px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        table.recap tbody tr:nth-child(even) td {
            background: #f8fafc;
        }
        table.recap tfoot td {
            background: #eff6ff;
            font-weight: 800;
            color: #0a1636;
            padding: 8px 8px;
            border: 1px solid #93c5fd;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mono { font-variant-numeric: tabular-nums; }
        .role-tag {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .signature-row {
            margin-top: 22px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-box {
            width: 240px;
            text-align: center;
            font-size: 10.5px;
            color: #334155;
        }
        .signature-space {
            height: 54px;
        }
        .signature-name {
            font-weight: 800;
            color: #0a1636;
            border-top: 1px solid #64748b;
            padding-top: 4px;
        }
        .sheet-footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #64748b;
        }

        @page {
            size: A4 landscape;
            margin: 0;
        }
        @media print {
            body { background: #ffffff; }
            .no-print { display: none !important; }
            .preview-stage {
                padding: 0;
                gap: 0;
            }
            .sheet {
                width: 297mm;
                height: 210mm;
                min-height: 210mm;
                padding: 12mm 14mm;
                box-shadow: none;
                page-break-after: always;
            }
            .sheet:last-child {
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-info">
            <strong>Preview Cetak Rekap Kehadiran</strong>
            <span class="toolbar-badge">{{ $pages->count() }} Lembar A4 Landscape</span>
            <span style="color: #cbd5e1;">Periode {{ $periodLabel }} &bull; {{ $roleLabel }}</span>
        </div>
        @php
            $basePrintQuery = array_filter([
                'month' => $month,
                'year' => $year,
                'search' => $search,
                'start_date' => ($isCustomRange ?? false) ? ($startDate ?? null) : null,
                'end_date' => ($isCustomRange ?? false) ? ($endDate ?? null) : null,
            ], fn ($v) => $v !== null && $v !== '');
        @endphp
        <div class="toolbar-actions">
            <div style="display: inline-flex; background: rgba(255,255,255,0.1); padding: 3px; border-radius: 10px; gap: 2px;">
                <a href="{{ route('admin.reports.print', $basePrintQuery) }}" style="padding: 6px 10px; border-radius: 8px; font-size: 11px; font-weight: 600; text-decoration: none; {{ !$role ? 'background: #ffffff; color: #0a1636;' : 'color: #cbd5e1;' }}">Semua</a>
                <a href="{{ route('admin.reports.print', array_merge($basePrintQuery, ['role' => 'pkl'])) }}" style="padding: 6px 10px; border-radius: 8px; font-size: 11px; font-weight: 600; text-decoration: none; {{ $role === 'pkl' ? 'background: #ffffff; color: #0a1636;' : 'color: #cbd5e1;' }}">Siswa PKL</a>
                <a href="{{ route('admin.reports.print', array_merge($basePrintQuery, ['role' => 'magang'])) }}" style="padding: 6px 10px; border-radius: 8px; font-size: 11px; font-weight: 600; text-decoration: none; {{ $role === 'magang' ? 'background: #ffffff; color: #0a1636;' : 'color: #cbd5e1;' }}">Magang Hub</a>
                <a href="{{ route('admin.reports.print', array_merge($basePrintQuery, ['role' => 'freelancer'])) }}" style="padding: 6px 10px; border-radius: 8px; font-size: 11px; font-weight: 600; text-decoration: none; {{ $role === 'freelancer' ? 'background: #ffffff; color: #0a1636;' : 'color: #cbd5e1;' }}">Freelancer</a>
            </div>
            <a href="{{ route('admin.reports.index', array_merge($basePrintQuery, $role ? ['role' => $role] : [])) }}" class="btn-secondary">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()" class="btn-primary">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                </svg>
                Cetak PDF
            </button>
        </div>
    </div>

    <div class="preview-stage">
        @php $rowNumber = 1; @endphp
        @foreach ($pages as $pageIndex => $pageRows)
            <article class="sheet">
                <div>
                    @if ($loop->first)
                        <!-- Semi-Official Corporate Letterhead (Page 1 Only) -->
                        <header class="letterhead">
                            <div class="company-block">
                                <img src="{{ asset('images/company-logo.png') }}" alt="Logo PT Edrea Global Group" class="company-logo">
                                <div>
                                    <h1 class="company-name">PT EDREA GLOBAL GROUP</h1>
                                    <div class="company-address">
                                        Jl. Raya Berbah Utara Jagalan, RT.007/RW.002, Tegaltirto, Kec. Berbah, Kab. Sleman, D.I. Yogyakarta 55573<br>
                                        Telp/WA: +62 821-2021-6607 &bull; Email: info@edreaglobal.id &bull; Website: www.edreaglobal.id
                                    </div>
                                </div>
                            </div>
                            <div class="doc-meta">
                                <div class="doc-meta-title">Dokumen Rekapitulasi</div>
                                <div><strong>Periode:</strong> {{ $periodLabel }}</div>
                                <div><strong>Kategori:</strong> {{ $roleLabel }}</div>
                                <div><strong>Dicetak:</strong> {{ $printedAt }}</div>
                            </div>
                        </header>

                        <div class="report-heading">
                            <h2>Rekapitulasi Kehadiran Bulanan</h2>
                            <span>Hari Kerja Berjalan: {{ $totals['effective_work_days'] }} Hari</span>
                        </div>
                    @endif

                    <table class="recap">
                        <thead>
                            <tr>
                                <th style="width: 4%;" class="text-center">No</th>
                                <th style="width: 24%;">Nama Peserta</th>
                                <th style="width: 11%;">Kategori</th>
                                <th style="width: 9%;" class="text-center">Terlambat</th>
                                <th style="width: 14%;" class="text-center">Jam Kerja</th>
                                <th style="width: 14%;" class="text-center">Jam Lembur</th>
                                <th style="width: 5%;" class="text-center">Sakit</th>
                                <th style="width: 5%;" class="text-center">Izin</th>
                                <th style="width: 6%;" class="text-center">Alpa</th>
                                <th style="width: 8%;" class="text-center">Hari Kerja</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pageRows as $row)
                                <tr>
                                    <td class="text-center mono">{{ $rowNumber++ }}</td>
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;">{{ $row['user']->name }}</div>
                                        <div style="font-size: 9px; color: #64748b;">{{ $row['user']->institution_or_division ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <span class="role-tag">{{ $row['user']->role === 'magang' ? 'Magang Hub' : strtoupper($row['user']->role) }}</span>
                                    </td>
                                    <td class="text-center mono" style="color: #b45309;">{{ $row['late_minutes'] }} menit</td>
                                    <td class="text-center mono" style="font-weight: 700; white-space: nowrap;">{{ intdiv($row['work_minutes'], 60) }} jam {{ $row['work_minutes'] % 60 }} menit</td>
                                    <td class="text-center mono" style="font-weight: 700; color: #4338ca; white-space: nowrap;">{{ intdiv($row['overtime_minutes'], 60) }} jam {{ $row['overtime_minutes'] % 60 }} menit</td>
                                    <td class="text-center mono">{{ $row['sick_days'] }}</td>
                                    <td class="text-center mono">{{ $row['permit_days'] }}</td>
                                    <td class="text-center mono" style="font-weight: 700; color: #be123c;">{{ $row['alpha'] }}</td>
                                    <td class="text-center mono" style="font-weight: 700; color: #1d4ed8;">{{ $row['present'] }} hr</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center" style="padding: 24px; color: #64748b;">
                                        Tidak ada data peserta pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    @if ($loop->last)
                        <div class="signature-row">
                            <div class="signature-box">
                                <div>Sleman, {{ now()->translatedFormat('d F Y') }}</div>
                                <div><strong>Pembimbing Lapangan / HRD</strong></div>
                                <div class="signature-space"></div>
                                <div class="signature-name">{{ $printedBy }}</div>
                                <div style="font-size: 9px; color: #64748b; margin-top: 2px;">PT Edrea Global Group</div>
                            </div>
                        </div>
                    @endif

                    <footer class="sheet-footer">
                        <span>PT Edrea Global Group &bull; Preasence</span>
                        <span>Halaman {{ $pageIndex + 1 }} dari {{ $pages->count() }}</span>
                    </footer>
                </div>
            </article>
        @endforeach
    </div>
</body>
</html>
