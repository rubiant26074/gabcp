<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Detail Tugas #{{ $task->id }}</title>
    <style>
        @page {
            margin: 18mm 14mm;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            line-height: 1.45;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-title {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0 0 3px 0;
        }
        .header-subtitle {
            font-size: 10px;
            color: #6b7280;
            margin: 0;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: bold;
            background-color: #e5e7eb;
            color: #1f2937;
        }
        .badge-completed { background-color: #dcfce7; color: #166534; }
        .badge-waiting { background-color: #fef9c3; color: #854d0e; }
        .badge-revision { background-color: #fee2e2; color: #991b1b; }
        .badge-progress { background-color: #dbeafe; color: #1e40af; }
        .section {
            margin-bottom: 14px;
        }
        .section-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #1e3a8a;
            background-color: #f3f4f6;
            padding: 5px 8px;
            border-left: 3px solid #1e3a8a;
            margin-bottom: 8px;
        }
        table.info-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.info-table td {
            padding: 4px 6px;
            vertical-align: top;
            border-bottom: 1px solid #e5e7eb;
        }
        table.info-table td.label {
            width: 22%;
            font-weight: bold;
            color: #4b5563;
        }
        table.info-table td.value {
            width: 28%;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            text-align: left;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #f9fafb;
            font-weight: bold;
            color: #374151;
            font-size: 9.5px;
        }
        .pair-card {
            border: 1px solid #d1d5db;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .pair-header {
            background-color: #f3f4f6;
            padding: 5px 8px;
            font-weight: bold;
            font-size: 10px;
            border-bottom: 1px solid #d1d5db;
        }
        table.pair-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.pair-grid td {
            width: 50%;
            padding: 8px;
            vertical-align: top;
            border-right: 1px solid #e5e7eb;
        }
        table.pair-grid td:last-child {
            border-right: none;
        }
        .photo-label {
            font-weight: bold;
            font-size: 9.5px;
            color: #374151;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .photo-box {
            text-align: center;
            background-color: #f9fafb;
            border: 1px dashed #d1d5db;
            padding: 6px;
            margin-bottom: 6px;
        }
        .photo-box img {
            max-width: 100%;
            max-height: 210px;
        }
        .photo-empty {
            color: #9ca3af;
            font-style: italic;
            padding: 28px 8px;
        }
        .photo-meta {
            font-size: 9px;
            color: #4b5563;
        }
        .footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-size: 9px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $statusValue = $task->status->value;
        $badgeClass = match ($statusValue) {
            'completed' => 'badge-completed',
            'waiting_approval' => 'badge-waiting',
            'revision' => 'badge-revision',
            'in_progress' => 'badge-progress',
            default => '',
        };
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="header-title">LAPORAN DETAIL TUGAS #{{ $task->id }}</p>
                    <p class="header-subtitle">{{ $task->title }}</p>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="badge {{ $badgeClass }}">{{ $task->status->label() }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Informasi Umum Tugas</div>
        <table class="info-table">
            <tr>
                <td class="label">Manpower</td>
                <td class="value">{{ $task->manpower?->name ?? '-' }} ({{ $task->manpower?->code ?? '-' }})</td>
                <td class="label">Tipe Jadwal</td>
                <td class="value">{{ $task->schedule_type->label() }}</td>
            </tr>
            <tr>
                <td class="label">Lokasi</td>
                <td class="value">{{ $task->location?->name ?? 'Tanpa Lokasi' }}</td>
                <td class="label">Tanggal Jadwal</td>
                <td class="value">{{ $task->scheduled_date?->format('d/m/Y') ?? '-' }} {{ $task->scheduled_start_time ? substr((string) $task->scheduled_start_time, 0, 5) : '' }}</td>
            </tr>
            <tr>
                <td class="label">Aset</td>
                <td class="value">
                    @if ($task->asset)
                        {{ $task->asset->code }} - {{ $task->asset->name }}
                    @else
                        -
                    @endif
                </td>
                <td class="label">Estimasi / Aktual</td>
                <td class="value">
                    {{ $task->estimated_minutes ?? '-' }} mnt /
                    {{ $task->actualDurationMinutes() !== null ? $task->actualDurationMinutes().' mnt' : '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Mulai Dikerjakan</td>
                <td class="value">{{ $task->started_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="label">Disubmit / Selesai</td>
                <td class="value">{{ ($task->submitted_at ?? $task->completed_at)?->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Approver</td>
                <td class="value">{{ $task->approver?->name ?? '-' }}</td>
                <td class="label">Waktu Approval</td>
                <td class="value">{{ $task->approved_at?->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
            @if ($task->description)
                <tr>
                    <td class="label">Deskripsi</td>
                    <td colspan="3">{{ $task->description }}</td>
                </tr>
            @endif
            @if ($task->notes)
                <tr>
                    <td class="label">Catatan</td>
                    <td colspan="3">{{ $task->notes }}</td>
                </tr>
            @endif
            @if ($task->rejection_reason)
                <tr>
                    <td class="label">Alasan Revisi</td>
                    <td colspan="3" style="color: #991b1b;">{{ $task->rejection_reason }}</td>
                </tr>
            @endif
        </table>
    </div>

    <div class="section">
        <div class="section-title">Checklist Pekerjaan ({{ $task->checklists->where('is_checked', true)->count() }}/{{ $task->checklists->count() }})</div>
        @if ($task->checklists->isEmpty())
            <p style="color: #6b7280; margin: 0;">Tidak ada item checklist pada tugas ini.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 6%; text-align: center;">No</th>
                        <th style="width: 12%; text-align: center;">Status</th>
                        <th style="width: 47%;">Item Pekerjaan</th>
                        <th style="width: 18%;">Pemeriksa</th>
                        <th style="width: 17%;">Waktu Cek</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($task->checklists as $idx => $checklist)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td style="text-align: center; font-weight: bold; color: {{ $checklist->is_checked ? '#166534' : '#6b7280' }};">
                                {{ $checklist->is_checked ? 'Selesai' : 'Belum' }}
                            </td>
                            <td>{{ $checklist->label }}</td>
                            <td>{{ $checklist->checker?->name ?? '-' }}</td>
                            <td>{{ $checklist->checked_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @php
        $pdfMaterials = $task->relationLoaded('materials')
            ? $task->materials
            : (method_exists($task, 'materials') ? $task->materials()->get() : collect());
        $pdfTotalMaterialCost = (int) $pdfMaterials->sum('total_cost');
    @endphp
    @if ($pdfMaterials->isNotEmpty())
        <div class="section">
            <div class="section-title">Pemakaian Material &amp; Biaya</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 6%; text-align: center;">No</th>
                        <th style="width: 34%;">Material / Jasa</th>
                        <th style="width: 14%; text-align: center;">Qty</th>
                        <th style="width: 18%; text-align: right;">Harga Satuan</th>
                        <th style="width: 18%; text-align: right;">Subtotal</th>
                        <th style="width: 10%;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pdfMaterials as $idx => $mat)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td style="font-weight: bold;">{{ $mat->name }}</td>
                            <td style="text-align: center;">{{ rtrim(rtrim(number_format((float) $mat->quantity, 2, '.', ''), '0'), '.') }} {{ $mat->unit }}</td>
                            <td style="text-align: right;">Rp {{ number_format((int) $mat->unit_cost, 0, ',', '.') }}</td>
                            <td style="text-align: right; font-weight: bold;">Rp {{ number_format((int) $mat->total_cost, 0, ',', '.') }}</td>
                            <td>{{ $mat->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right; font-weight: bold; background-color: #f3f4f6;">Total Biaya Material</td>
                        <td style="text-align: right; font-weight: bold; background-color: #f3f4f6; color: #1e3a8a;">Rp {{ number_format($pdfTotalMaterialCost, 0, ',', '.') }}</td>
                        <td style="background-color: #f3f4f6;"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    <div class="section">
        <div class="section-title">Dokumentasi Foto Before - After</div>
        @if (count($evidencePairs) === 0)
            <p style="color: #6b7280; margin: 0;">Belum ada dokumentasi foto Before/After.</p>
        @else
            @foreach ($evidencePairs as $pair)
                <div class="pair-card">
                    <div class="pair-header">Pasangan Dokumentasi #{{ $pair['number'] }}</div>
                    <table class="pair-grid">
                        <tr>
                            <td>
                                <div class="photo-label">Foto Before</div>
                                @if ($pair['before'] !== null)
                                    <div class="photo-box">
                                        @if ($pair['before']['data_uri'] !== null)
                                            <img src="{{ $pair['before']['data_uri'] }}" alt="Foto Before #{{ $pair['number'] }}">
                                        @else
                                            <div class="photo-empty">File foto tidak ditemukan di penyimpanan.</div>
                                        @endif
                                    </div>
                                    <div class="photo-meta">
                                        <div><strong>Waktu:</strong> {{ $pair['before']['captured_at']?->format('d/m/Y H:i') ?? '-' }}</div>
                                        @if ($pair['before']['description'])
                                            <div><strong>Keterangan:</strong> {{ $pair['before']['description'] }}</div>
                                        @endif
                                        @if ($pair['before']['latitude'] !== null && $pair['before']['longitude'] !== null)
                                            <div><strong>Koordinat:</strong> {{ number_format($pair['before']['latitude'], 6) }}, {{ number_format($pair['before']['longitude'], 6) }}</div>
                                        @endif
                                    </div>
                                @else
                                    <div class="photo-box">
                                        <div class="photo-empty">Belum ada foto Before.</div>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="photo-label">Foto After</div>
                                @if ($pair['after'] !== null)
                                    <div class="photo-box">
                                        @if ($pair['after']['data_uri'] !== null)
                                            <img src="{{ $pair['after']['data_uri'] }}" alt="Foto After #{{ $pair['number'] }}">
                                        @else
                                            <div class="photo-empty">File foto tidak ditemukan di penyimpanan.</div>
                                        @endif
                                    </div>
                                    <div class="photo-meta">
                                        <div><strong>Waktu:</strong> {{ $pair['after']['captured_at']?->format('d/m/Y H:i') ?? '-' }}</div>
                                        @if ($pair['after']['description'])
                                            <div><strong>Keterangan:</strong> {{ $pair['after']['description'] }}</div>
                                        @endif
                                        @if ($pair['after']['latitude'] !== null && $pair['after']['longitude'] !== null)
                                            <div><strong>Koordinat:</strong> {{ number_format($pair['after']['latitude'], 6) }}, {{ number_format($pair['after']['longitude'], 6) }}</div>
                                        @endif
                                    </div>
                                @else
                                    <div class="photo-box">
                                        <div class="photo-empty">Belum ada foto After.</div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            @endforeach
        @endif
    </div>

    <div class="footer">
        Dicetak pada {{ $generatedAt->format('d/m/Y H:i') }}
    </div>
</body>
</html>
