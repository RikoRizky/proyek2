<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Ringkasan & Validasi Akreditasi - SILADATA</title>
    <style>
        @page {
            margin: 26px 28px 46px 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #141E28;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        /* Fixed Running Footer on Every PDF Page */
        .pdf-footer {
            position: fixed;
            bottom: -30px;
            left: 0;
            right: 0;
            height: 22px;
            border-top: 1px solid #DDD5C7;
            padding-top: 5px;
            font-size: 7.5px;
            color: #64748B;
        }

        .pdf-footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pdf-footer-table td {
            border: none;
            padding: 0;
        }

        .page-number:after {
            content: counter(page);
        }

        /* Brand Header (Kop Laporan Resmi SILADATA) */
        .brand-accent-bar {
            height: 4px;
            background-color: #B34728;
            width: 100%;
            font-size: 1px;
            line-height: 1px;
        }

        .brand-header {
            width: 100%;
            border-collapse: collapse;
            background-color: #1B2632;
            color: #FFFFFF;
            margin-bottom: 12px;
        }

        .brand-header td {
            border: none;
            padding: 13px 16px;
            vertical-align: middle;
        }

        .brand-kicker {
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #FFB162;
            margin: 0 0 2px 0;
        }

        .brand-title {
            font-size: 13.5px;
            font-weight: bold;
            color: #FFFFFF;
            margin: 0 0 2px 0;
        }

        .brand-subtitle {
            font-size: 8.5px;
            color: #C9C1B1;
            margin: 0;
        }

        .brand-meta-label {
            font-size: 7.5px;
            color: #FFB162;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: bold;
        }

        .brand-meta-val {
            font-size: 8.5px;
            color: #FFFFFF;
            font-weight: bold;
            margin-top: 1px;
        }

        /* Identity & Overall Progress Card */
        .prodi-card {
            width: 100%;
            border-collapse: collapse;
            background-color: #FAF7F2;
            border: 1px solid #DDD5C7;
            margin-bottom: 10px;
        }

        .prodi-card td {
            border: none;
            padding: 11px 14px;
            vertical-align: middle;
        }

        .prodi-tag {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #A35139;
            margin: 0 0 2px 0;
        }

        .prodi-name {
            font-size: 13px;
            font-weight: bold;
            color: #141E28;
            margin: 0 0 3px 0;
        }

        .prodi-meta {
            font-size: 8.2px;
            color: #475569;
            margin: 0;
        }

        .progress-track {
            width: 100%;
            height: 7px;
            background-color: #E5DFD3;
            overflow: hidden;
            margin-top: 5px;
        }

        .progress-fill {
            height: 7px;
            background-color: #B34728;
        }

        .progress-fill-complete {
            height: 7px;
            background-color: #059669;
        }

        /* 5-Column Executive KPI Grid */
        .kpi-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .kpi-cell {
            width: 20%;
            border: 1px solid #E2DCD0;
            background-color: #FFFFFF;
            padding: 7px 9px;
            vertical-align: top;
        }

        .kpi-label {
            font-size: 7.2px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
            margin: 0 0 2px 0;
        }

        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            color: #141E28;
            margin: 0 0 1px 0;
        }

        .kpi-sub {
            font-size: 7.5px;
            color: #64748B;
            margin: 0;
        }

        /* Main Requirements Table */
        .req-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .req-table thead {
            display: table-header-group;
        }

        .req-table tr {
            page-break-inside: avoid;
        }

        .req-table th {
            background-color: #1B2632;
            color: #FFFFFF;
            border: 1px solid #1B2632;
            padding: 6px 8px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
        }

        .req-table td {
            border: 1px solid #DFD9CE;
            padding: 5.5px 8px;
            font-size: 8.5px;
            vertical-align: middle;
        }

        /* Module / Kriteria Section Row */
        .module-header-cell {
            background-color: #F7F4EC;
            border-top: 1.5px solid #C9C1B1 !important;
            border-bottom: 1px solid #C9C1B1 !important;
            border-left: 3.5px solid #B34728 !important;
            padding: 6px 9px !important;
        }

        .module-name {
            font-size: 9.3px;
            font-weight: bold;
            color: #1B2632;
        }

        .module-stats {
            font-size: 7.8px;
            color: #475569;
            text-align: right;
            font-weight: normal;
        }

        /* Type Badges (LED vs LKPS) */
        .type-led {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 3px;
            font-size: 7.4px;
            font-weight: bold;
            background-color: #F1F5F9;
            color: #1E293B;
            border: 1px solid #CBD5E1;
        }

        .type-lkps {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 3px;
            font-size: 7.4px;
            font-weight: bold;
            background-color: #FDF3EE;
            color: #9A3412;
            border: 1px solid #F1C9B8;
        }

        /* Status Badges (100% DejaVu Sans Safe - Zero Emojis) */
        .status-badge {
            display: inline-block;
            padding: 2.5px 8px;
            border-radius: 10px;
            font-size: 7.8px;
            font-weight: bold;
            text-align: center;
        }

        .status-approved {
            background-color: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .status-uploaded {
            background-color: #FFFBEB;
            color: #B45309;
            border: 1px solid #FDE68A;
        }

        .status-revision {
            background-color: #FFF1F2;
            color: #BE123C;
            border: 1px solid #FECDD3;
        }

        .status-pending {
            background-color: #F8FAFC;
            color: #64748B;
            border: 1px solid #E2E8F0;
        }

        .req-title {
            font-weight: bold;
            color: #1E293B;
            font-size: 8.5px;
        }

        .req-detail {
            font-size: 7.6px;
            color: #64748B;
            margin-top: 1.5px;
        }

        .req-detail-accent {
            color: #A35139;
            font-weight: bold;
        }

        .notes-box {
            margin-top: 4px;
            padding: 4px 7px;
            background-color: #FFF1F2;
            border-left: 2.5px solid #E11D48;
            border-top: 1px solid #FECDD3;
            border-right: 1px solid #FECDD3;
            border-bottom: 1px solid #FECDD3;
            font-size: 7.8px;
            color: #881337;
        }

        .notes-box-approved {
            margin-top: 4px;
            padding: 4px 7px;
            background-color: #F0FDF4;
            border-left: 2.5px solid #10B981;
            border-top: 1px solid #BBF7D0;
            border-right: 1px solid #BBF7D0;
            border-bottom: 1px solid #BBF7D0;
            font-size: 7.8px;
            color: #065F46;
        }

        /* Grand Total Row */
        .grand-total-row td {
            background-color: #1B2632;
            color: #FFFFFF;
            border-color: #1B2632;
            padding: 7px 10px;
            font-weight: bold;
            font-size: 8.8px;
        }

        .verification-note {
            background-color: #FAF7F2;
            border: 1px solid #E5DFD3;
            padding: 7px 11px;
            font-size: 7.6px;
            color: #5B6878;
            margin-top: 6px;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>

    <!-- Running Footer on Every Page -->
    <div class="pdf-footer">
        <table class="pdf-footer-table">
            <tr>
                <td style="text-align: left;">
                    <strong>SILADATA</strong> &middot; Sistem Layanan Dokumen Akreditasi (Dokumen LED PPEPP &amp; Tabel Kinerja LKPS)
                </td>
                <td style="text-align: right;">
                    Dicetak: {{ $generatedAt->translatedFormat('d M Y, H:i') }} WIB &nbsp;|&nbsp; Halaman <span class="page-number"></span>
                </td>
            </tr>
        </table>
    </div>

    @forelse ($summaries as $block)
        @if (! $loop->first)
            <div class="page-break"></div>
        @endif

        <!-- Top Terracotta Brand Strip + Dark Navy Header -->
        <div class="brand-accent-bar">&nbsp;</div>
        <table class="brand-header">
            <tr>
                @if (! empty($logoDataUri))
                    <td style="width: 48px; padding-right: 4px;">
                        <img src="{{ $logoDataUri }}" alt="SILADATA" style="width: 42px; height: 42px; border-radius: 8px; display: block;">
                    </td>
                @endif
                <td>
                    <p class="brand-kicker">SILADATA &middot; Laporan Monitoring &amp; Validasi Akreditasi</p>
                    <p class="brand-title">Ringkasan Kelengkapan Dokumen LED &amp; Tabel LKPS</p>
                    <p class="brand-subtitle">
                        {{ $block['universityName'] ?? $pertiName ?? 'Perguruan Tinggi Terdaftar' }}
                        @if (! empty($block['kodePt']))
                            &nbsp;&middot;&nbsp; Kode PT: {{ $block['kodePt'] }}
                        @endif
                    </p>
                </td>
                <td style="width: 155px; text-align: right;">
                    <div class="brand-meta-label">Tanggal Cetak</div>
                    <div class="brand-meta-val">{{ $generatedAt->translatedFormat('d F Y') }}</div>
                    <div style="font-size: 7.8px; color: #C9C1B1; margin-top: 1px;">Pukul {{ $generatedAt->format('H:i') }} WIB</div>
                </td>
            </tr>
        </table>

        <!-- Prodi Identity & Overall Progress Bar Card -->
        <table class="prodi-card">
            <tr>
                <td style="width: 68%;">
                    <p class="prodi-tag">Identitas Unit / Program Studi</p>
                    <p class="prodi-name">{{ $block['user']->name }}</p>
                    <p class="prodi-meta">
                        Email: <strong>{{ $block['user']->email }}</strong>
                        @if (! empty($block['kodeProdi']))
                            &nbsp;&nbsp;|&nbsp;&nbsp; Kode Prodi: <strong>{{ $block['kodeProdi'] }}</strong>
                        @endif
                        @if (! empty($block['universityName']))
                            &nbsp;&nbsp;|&nbsp;&nbsp; Institusi: <strong>{{ $block['universityName'] }}</strong>
                        @endif
                    </p>
                </td>
                <td style="width: 32%; text-align: right; border-left: 1px solid #E5DFD3;">
                    <div style="font-size: 7.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #64748B;">
                        Capaian Kelengkapan
                    </div>
                    <div style="font-size: 18px; font-weight: bold; color: {{ $block['progressPercent'] >= 100 ? '#047857' : '#B34728' }}; line-height: 1.15; margin-top: 2px;">
                        {{ $block['progressPercent'] }}%
                    </div>
                    <div class="progress-track">
                        <div class="{{ $block['progressPercent'] >= 100 ? 'progress-fill-complete' : 'progress-fill' }}" style="width: {{ min(100, max(0, $block['progressPercent'])) }}%;"></div>
                    </div>
                    <div style="font-size: 7.6px; color: #475569; margin-top: 3px;">
                        <strong>{{ $block['uploadedCount'] }}</strong> dari <strong>{{ $block['totalRequirements'] }}</strong> persyaratan terpenuhi
                    </div>
                </td>
            </tr>
        </table>

        <!-- 5-Column Executive KPI Strip -->
        <table class="kpi-grid">
            <tr>
                <td class="kpi-cell">
                    <p class="kpi-label">Total Terpenuhi</p>
                    <p class="kpi-value">{{ $block['uploadedCount'] }}<span style="font-size: 9px; font-weight: normal; color: #64748B;"> / {{ $block['totalRequirements'] }}</span></p>
                    <p class="kpi-sub">{{ $block['notUploadedCount'] }} belum diisi</p>
                </td>
                <td class="kpi-cell">
                    <p class="kpi-label">Dokumen LED</p>
                    <p class="kpi-value" style="color: #1B2632;">{{ $block['ledUploadedCount'] }}<span style="font-size: 9px; font-weight: normal; color: #64748B;"> / {{ $block['ledTotalCount'] }}</span></p>
                    <p class="kpi-sub">Narasi PPEPP</p>
                </td>
                <td class="kpi-cell">
                    <p class="kpi-label">Tabel LKPS</p>
                    <p class="kpi-value" style="color: #A35139;">{{ $block['lkpsUploadedCount'] }}<span style="font-size: 9px; font-weight: normal; color: #64748B;"> / {{ $block['lkpsTotalCount'] }}</span></p>
                    <p class="kpi-sub">Data &amp; Matriks</p>
                </td>
                <td class="kpi-cell">
                    <p class="kpi-label">Sesuai (Valid)</p>
                    <p class="kpi-value" style="color: #047857;">{{ $block['approvedCount'] }}</p>
                    <p class="kpi-sub">{{ $block['pendingValidationCount'] }} menunggu validasi</p>
                </td>
                <td class="kpi-cell">
                    <p class="kpi-label">Perlu Revisi</p>
                    <p class="kpi-value" style="color: {{ $block['revisionCount'] > 0 ? '#BE123C' : '#475569' }};">{{ $block['revisionCount'] }}</p>
                    <p class="kpi-sub">{{ $block['revisionCount'] > 0 ? 'Butuh tindak lanjut' : 'Tidak ada revisi' }}</p>
                </td>
            </tr>
        </table>

        <!-- Detailed Requirements Table Grouped by Kriteria -->
        <table class="req-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 14%; text-align: center;">Jenis</th>
                    <th style="width: 56%;">Kriteria &amp; Butir Persyaratan (LED / LKPS)</th>
                    <th style="width: 25%; text-align: center;">Status Validasi Perti</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($block['modules'] as $row)
                    <!-- Kriteria Section Header -->
                    <tr>
                        <td colspan="4" class="module-header-cell">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="border: none; padding: 0; width: 48%;" class="module-name">
                                        {{ $row['module']->name }}
                                    </td>
                                    <td style="border: none; padding: 0; width: 52%;" class="module-stats">
                                        Terpenuhi: <strong>{{ $row['uploaded'] }}/{{ $row['total'] }}</strong>
                                        (LED <strong>{{ $row['ledUploaded'] }}/{{ $row['ledTotal'] }}</strong>@if($row['lkpsTotal'] > 0) &middot; LKPS <strong>{{ $row['lkpsUploaded'] }}/{{ $row['lkpsTotal'] }}</strong>@endif)
                                        &nbsp;|&nbsp; Valid: <strong style="color: #047857;">{{ $row['approved'] }}</strong>
                                        @if ($row['revision'] > 0)
                                            &nbsp;|&nbsp; Revisi: <strong style="color: #BE123C;">{{ $row['revision'] }}</strong>
                                        @endif
                                        &nbsp;|&nbsp; <strong style="color: #B34728;">{{ $row['progressPercent'] }}%</strong>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Requirement Rows -->
                    @foreach ($row['requirements'] as $req)
                        <tr style="{{ $loop->even ? 'background-color: #FCFBF9;' : 'background-color: #FFFFFF;' }}">
                            <td style="text-align: center; color: #64748B; font-weight: bold;">
                                {{ $req['no'] }}
                            </td>
                            <td style="text-align: center;">
                                @if ($req['kind'] === 'lkps')
                                    <span class="type-lkps">{{ $req['type_badge'] }}</span>
                                @else
                                    <span class="type-led">{{ $req['type_badge'] }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="req-title">{{ $req['title'] }}</div>
                                @if (! empty($req['detail_info']) || ! empty($req['validated_at']))
                                    <div class="req-detail">
                                        @if (! empty($req['detail_info']))
                                            <span class="req-detail-accent">{{ $req['detail_info'] }}</span>
                                        @endif
                                        @if (! empty($req['detail_info']) && ! empty($req['validated_at']))
                                            &nbsp;&middot;&nbsp;
                                        @endif
                                        @if (! empty($req['validated_at']))
                                            <span>Diperiksa: {{ $req['validated_at'] }}</span>
                                        @endif
                                    </div>
                                @endif

                                @if (! empty($req['validation_notes']))
                                    <div class="{{ $req['status_key'] === 'approved' ? 'notes-box-approved' : 'notes-box' }}">
                                        <strong>Catatan Perti:</strong> {{ $req['validation_notes'] }}
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @if ($req['status_key'] === 'approved')
                                    <span class="status-badge status-approved">&#10003; {{ $req['status_label'] }}</span>
                                @elseif ($req['status_key'] === 'revision')
                                    <span class="status-badge status-revision">! {{ $req['status_label'] }}</span>
                                @elseif ($req['status_key'] === 'uploaded')
                                    <span class="status-badge status-uploaded">&#9679; {{ $req['status_label'] }}</span>
                                @else
                                    <span class="status-badge status-pending">&#9675; {{ $req['status_label'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach

                <!-- Grand Total Summary Row -->
                <tr class="grand-total-row">
                    <td colspan="3">
                        REKAPITULASI AKHIR {{ strtoupper($block['user']->name) }}:
                        Terpenuhi {{ $block['uploadedCount'] }}/{{ $block['totalRequirements'] }}
                        (LED {{ $block['ledUploadedCount'] }}/{{ $block['ledTotalCount'] }} &middot; LKPS {{ $block['lkpsUploadedCount'] }}/{{ $block['lkpsTotalCount'] }})
                        &nbsp;|&nbsp; Valid: {{ $block['approvedCount'] }}
                        &nbsp;|&nbsp; Menunggu: {{ $block['pendingValidationCount'] }}
                        &nbsp;|&nbsp; Revisi: {{ $block['revisionCount'] }}
                    </td>
                    <td style="text-align: center; color: #FFB162; font-size: 9.5px;">
                        {{ $block['progressPercent'] }}% Selesai
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="verification-note">
            <strong>Keterangan Resmi:</strong> Dokumen laporan ini dihasilkan secara otomatis dari portal <strong>SILADATA (Sistem Layanan Dokumen Akreditasi)</strong> berdasarkan status terkini pengunggahan Dokumen LED (PPEPP) serta pengisian Tabel Kinerja LKPS oleh Program Studi dan hasil validasi Perguruan Tinggi.
        </div>
    @empty
        <div class="brand-accent-bar">&nbsp;</div>
        <table class="brand-header">
            <tr>
                <td>
                    <p class="brand-kicker">SILADATA &middot; Laporan Monitoring Akreditasi</p>
                    <p class="brand-title">Belum Ada Data Program Studi</p>
                </td>
            </tr>
        </table>
        <p style="font-size: 10px; color: #475569;">Tidak ditemukan Program Studi yang terdaftar pada cakupan laporan ini.</p>
    @endforelse

</body>
</html>
