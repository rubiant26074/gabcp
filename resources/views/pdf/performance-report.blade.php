<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan KPI Performa Manpower &amp; Lokasi</title>
    <style>
        @page {
            margin: 16mm 14mm 16mm 14mm;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-box {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.3px;
            margin: 0 0 3px 0;
        }
        .header-subtitle {
            font-size: 9.5px;
            color: #475569;
            margin: 0;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #0f172a;
            background-color: #f1f5f9;
            border-left: 3px solid #1d4ed8;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
        }
        .kpi-table {
            width: 100%;
            margin-bottom: 10px;
        }
        .kpi-card {
            width: 14.28%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 8px 6px;
            text-align: center;
            vertical-align: middle;
        }
        .kpi-label {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
        }
        .kpi-value {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
        }
        .kpi-sub {
            font-size: 8px;
            color: #64748b;
            margin-top: 2px;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
            padding: 6px 6px;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .text-success {
            color: #166534;
            font-weight: bold;
        }
        .text-warning {
            color: #b45309;
            font-weight: bold;
        }
        .text-danger {
            color: #991b1b;
            font-weight: bold;
        }
        .text-info {
            color: #1d4ed8;
            font-weight: bold;
        }
        .empty-row {
            text-align: center;
            color: #64748b;
            font-style: italic;
            padding: 14px !important;
        }
        .footer-note {
            margin-top: 16px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 8.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
@php
    $summary = data_get($report, 'summary', []);
    $byManpower = collect(data_get($report, 'by_manpower', []));
    $byLocation = collect(data_get($report, 'by_location', []));

    $totalTasks = (int) data_get($summary, 'total_tasks', 0);
    $completedTasks = (int) (data_get($summary, 'completed_tasks') ?? data_get($summary, 'done_tasks', 0));
    $onTimeTasks = (int) data_get($summary, 'on_time_tasks', 0);
    $lateTasks = (int) data_get($summary, 'late_tasks', 0);
    $onTimeRate = (float) data_get($summary, 'on_time_rate', 0);
    $avgActual = data_get($summary, 'avg_actual_minutes') ?? data_get($summary, 'avg_actual_duration');
    $avgEstimated = data_get($summary, 'avg_estimated_minutes') ?? data_get($summary, 'avg_estimated_duration');
    $totalMaterialCost = (int) ($report['summary']['total_material_cost'] ?? data_get($summary, 'total_material_cost', 0));

    $startDate = data_get($filters, 'start_date');
    $endDate = data_get($filters, 'end_date');
    $periodText = ($startDate || $endDate)
        ? ($startDate ?: 'Awal') . ' s/d ' . ($endDate ?: 'Sekarang')
        : 'Semua Periode';

    $printedAt = isset($generatedAt)
        ? (is_string($generatedAt) ? $generatedAt : $generatedAt->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB')
        : now()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB';

    $rateClass = $onTimeRate >= 80 ? 'text-success' : ($onTimeRate >= 50 ? 'text-warning' : 'text-danger');
@endphp

{{-- Header Periode Laporan --}}
<div class="header-box">
    <table>
        <tr>
            <td style="width: 70%; vertical-align: middle;">
                <p class="header-title">LAPORAN KPI PERFORMA MANPOWER &amp; LOKASI</p>
                <p class="header-subtitle">
                    General Affair &bull; Periode: <strong>{{ $periodText }}</strong>
                    @if (data_get($filters, 'manpower_name'))
                        &bull; Manpower: <strong>{{ data_get($filters, 'manpower_name') }}</strong>
                    @endif
                    @if (data_get($filters, 'location_name'))
                        &bull; Lokasi: <strong>{{ data_get($filters, 'location_name') }}</strong>
                    @endif
                </p>
            </td>
            <td style="width: 30%; vertical-align: middle; text-align: right; font-size: 8.5px; color: #64748b;">
                Dicetak pada:<br>
                <strong style="color: #0f172a;">{{ $printedAt }}</strong>
            </td>
        </tr>
    </table>
</div>

{{-- Ringkasan KPI --}}
<div class="section-title">Ringkasan KPI</div>
<table class="kpi-table">
    <tr>
        <td class="kpi-card">
            <div class="kpi-label">Total Tugas</div>
            <div class="kpi-value">{{ number_format($totalTasks) }}</div>
            <div class="kpi-sub">Sesuai filter</div>
        </td>
        <td class="kpi-card">
            <div class="kpi-label">Selesai</div>
            <div class="kpi-value text-info">{{ number_format($completedTasks) }}</div>
            <div class="kpi-sub">
                {{ $totalTasks > 0 ? number_format(($completedTasks / $totalTasks) * 100, 1) : '0.0' }}% dari total
            </div>
        </td>
        <td class="kpi-card" style="background-color: #f0fdf4;">
            <div class="kpi-label" style="color: #166534;">Tepat Waktu</div>
            <div class="kpi-value text-success">{{ number_format($onTimeTasks) }}</div>
            <div class="kpi-sub">On-Time</div>
        </td>
        <td class="kpi-card" style="background-color: #fef2f2;">
            <div class="kpi-label" style="color: #991b1b;">Terlambat</div>
            <div class="kpi-value text-danger">{{ number_format($lateTasks) }}</div>
            <div class="kpi-sub">Lewat target</div>
        </td>
        <td class="kpi-card">
            <div class="kpi-label">On-Time Rate</div>
            <div class="kpi-value {{ $rateClass }}">{{ number_format($onTimeRate, 1) }}%</div>
            <div class="kpi-sub">Ketepatan waktu</div>
        </td>
        <td class="kpi-card">
            <div class="kpi-label">Rata-rata Durasi</div>
            <div class="kpi-value" style="font-size: 12px;">
                {{ $avgActual !== null ? number_format((float) $avgActual, 0) . ' mnt' : '-' }}
            </div>
            <div class="kpi-sub">
                Est: {{ $avgEstimated !== null ? number_format((float) $avgEstimated, 0) . ' mnt' : '-' }}
            </div>
        </td>
        <td class="kpi-card" style="background-color: #eef2ff;">
            <div class="kpi-label" style="color: #3730a3;">Biaya Material</div>
            <div class="kpi-value" style="font-size: 11px; color: #1e1b4b;">
                Rp {{ number_format($totalMaterialCost, 0, ',', '.') }}
            </div>
            <div class="kpi-sub">Total sparepart</div>
        </td>
    </tr>
</table>

{{-- Tabel Performa per Manpower --}}
<div class="section-title">Performa per Manpower</div>
<table class="data-table">
    <thead>
        <tr>
            <th class="text-center" style="width: 5%;">No</th>
            <th style="width: 20%;">Manpower</th>
            <th style="width: 12%;">Divisi</th>
            <th class="text-center" style="width: 7%;">Total</th>
            <th class="text-center" style="width: 8%;">Selesai</th>
            <th class="text-center" style="width: 10%;">Tepat Waktu</th>
            <th class="text-center" style="width: 9%;">Terlambat</th>
            <th class="text-center" style="width: 9%;">On-Time %</th>
            <th class="text-right" style="width: 9%;">Aktual / Est.</th>
            <th class="text-right" style="width: 11%;">Biaya Material</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($byManpower as $idx => $row)
            @php
                $mpName = data_get($row, 'manpower_name') ?? data_get($row, 'name', '-');
                $mpDivision = data_get($row, 'division', '-');
                $mpTotal = (int) data_get($row, 'total_tasks', 0);
                $mpCompleted = (int) (data_get($row, 'completed_tasks') ?? data_get($row, 'done_tasks', 0));
                $mpOnTime = (int) data_get($row, 'on_time_tasks', 0);
                $mpLate = (int) data_get($row, 'late_tasks', 0);
                $mpRate = (float) data_get($row, 'on_time_rate', 0);
                $mpActual = data_get($row, 'avg_actual_minutes') ?? data_get($row, 'avg_actual_duration');
                $mpEst = data_get($row, 'avg_estimated_minutes') ?? data_get($row, 'avg_estimated_duration');
                $mpMaterialCost = (int) data_get($row, 'total_material_cost', 0);
                $mpRateClass = $mpRate >= 80 ? 'text-success' : ($mpRate >= 50 ? 'text-warning' : 'text-danger');
            @endphp
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td style="font-weight: bold;">{{ $mpName }}</td>
                <td>{{ $mpDivision }}</td>
                <td class="text-center">{{ number_format($mpTotal) }}</td>
                <td class="text-center text-info">{{ number_format($mpCompleted) }}</td>
                <td class="text-center text-success">{{ number_format($mpOnTime) }}</td>
                <td class="text-center text-danger">{{ number_format($mpLate) }}</td>
                <td class="text-center {{ $mpRateClass }}">{{ number_format($mpRate, 1) }}%</td>
                <td class="text-right" style="font-size: 9px;">
                    <strong>{{ $mpActual !== null ? number_format((float) $mpActual, 0) . 'm' : '-' }}</strong>
                    /
                    {{ $mpEst !== null ? number_format((float) $mpEst, 0) . 'm' : '-' }}
                </td>
                <td class="text-right" style="font-size: 9px; font-weight: bold;">
                    Rp {{ number_format($mpMaterialCost, 0, ',', '.') }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="empty-row">Belum ada data performa manpower pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{-- Tabel Rekap Pekerjaan per Lokasi --}}
<div class="section-title">Rekap Pekerjaan per Lokasi</div>
<table class="data-table">
    <thead>
        <tr>
            <th class="text-center" style="width: 6%;">No</th>
            <th style="width: 34%;">Lokasi</th>
            <th class="text-center" style="width: 12%;">Total Tugas</th>
            <th class="text-center" style="width: 11%;">Selesai</th>
            <th class="text-center" style="width: 12%;">Tepat Waktu</th>
            <th class="text-center" style="width: 11%;">Terlambat</th>
            <th class="text-right" style="width: 14%;">Biaya Material</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($byLocation as $locRow)
            @php
                $locName = data_get($locRow, 'location_name') ?? data_get($locRow, 'name', '-');
                $locTotal = (int) data_get($locRow, 'total_tasks', 0);
                $locCompleted = (int) (data_get($locRow, 'completed_tasks') ?? data_get($locRow, 'done_tasks', 0));
                $locOnTime = (int) data_get($locRow, 'on_time_tasks', 0);
                $locLate = (int) data_get($locRow, 'late_tasks', 0);
                $locMaterialCost = (int) data_get($locRow, 'total_material_cost', 0);
            @endphp
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td style="font-weight: bold;">{{ $locName }}</td>
                <td class="text-center">{{ number_format($locTotal) }}</td>
                <td class="text-center text-info">{{ number_format($locCompleted) }}</td>
                <td class="text-center text-success">{{ number_format($locOnTime) }}</td>
                <td class="text-center text-danger">{{ number_format($locLate) }}</td>
                <td class="text-right" style="font-weight: bold;">Rp {{ number_format($locMaterialCost, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="empty-row">Belum ada data rekap lokasi pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="footer-note">
    <table>
        <tr>
            <td style="width: 60%;">Dokumen dihasilkan secara otomatis oleh Sistem Manajemen Pekerjaan General Affair.</td>
            <td style="width: 40%; text-align: right;">Periode: {{ $periodText }} &bull; {{ $printedAt }}</td>
        </tr>
    </table>
</div>

</body>
</html>
