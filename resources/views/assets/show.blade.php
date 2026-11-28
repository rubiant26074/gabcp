@extends('layouts.app')

@section('title', 'Detail Aset - ' . $asset->code)
@section('header', 'Detail Aset & Riwayat Tugas')

@section('header-actions')
    <div class="flex items-center gap-2">
        <a
            href="{{ route('assets.qr', $asset) }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs sm:text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
            </svg>
            <span>Cetak Stiker QR</span>
        </a>
        <a
            href="{{ route('assets.edit', $asset) }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
        >
            Edit Aset
        </a>
    </div>
@endsection

@section('content')
@php
    $rawStatus = $asset->status instanceof \BackedEnum ? $asset->status->value : (string) ($asset->status ?? 'operational');
    $statusKey = strtolower($rawStatus);
    $statusStyles = [
        'operational' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'maintenance' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'broken' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'inactive' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $statusLabels = [
        'operational' => 'Operasional',
        'maintenance' => 'Maintenance',
        'broken' => 'Rusak',
        'inactive' => 'Nonaktif',
    ];
    $badgeClass = $statusStyles[$statusKey] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
    $badgeLabel = $statusLabels[$statusKey] ?? ucfirst($rawStatus);

    $resolvedQrUrl = $qrUrl ?? route('assets.show', $asset);
    $assetTasks = $tasks ?? ($asset->relationLoaded('tasks') ? $asset->tasks : $asset->tasks()->with(['manpower', 'location'])->latest('scheduled_date')->limit(50)->get());
    $assetFixedSchedules = $fixedSchedules ?? ($asset->relationLoaded('fixedSchedules') ? $asset->fixedSchedules : $asset->fixedSchedules()->with(['manpower', 'location'])->get());
@endphp

<div class="space-y-6">
    <div>
        <a href="{{ route('assets.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
            <span>Kembali ke Daftar Aset</span>
        </a>
    </div>

    {{-- Grid Detail Aset & Kartu QR Code --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Kartu Detail Aset --}}
        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded">
                            {{ $asset->code }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badgeClass }}">
                            {{ $badgeLabel }}
                        </span>
                        @if (! $asset->is_active)
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500 ring-1 ring-inset ring-slate-200">
                                Non-Aktif
                            </span>
                        @endif
                    </div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $asset->name }}</h2>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-500">Kategori</p>
                        <p class="font-semibold text-slate-900 mt-0.5">{{ $asset->category ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Lokasi Penempatan</p>
                        <p class="font-semibold text-slate-900 mt-0.5">
                            @if ($asset->location)
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                    <span>{{ $asset->location->name }}</span>
                                </span>
                            @else
                                <span class="text-slate-400 font-normal">-</span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Merk / Model</p>
                        <p class="font-semibold text-slate-900 mt-0.5">{{ $asset->brand_model ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Serial Number</p>
                        <p class="font-mono font-semibold text-slate-900 mt-0.5">{{ $asset->serial_number ?: '-' }}</p>
                    </div>
                </div>

                @if ($asset->notes)
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Catatan Teknis</h3>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $asset->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu QR Code Aset --}}
        <div
            class="rounded-2xl border border-slate-200 bg-white shadow-2xs p-6 flex flex-col items-center justify-between text-center"
            x-data="qrCodeSvg(@js($resolvedQrUrl), 192)"
        >
            <div class="w-full">
                <h3 class="text-sm font-semibold text-slate-900">QR Code Aset</h3>
                <p class="text-xs text-slate-500 mt-0.5">Scan untuk membuka detail &amp; histori aset ini</p>
            </div>

            <div class="my-5 p-3 rounded-xl border border-slate-200 bg-white shadow-2xs">
                <div
                    x-show="svgHtml"
                    x-html="svgHtml"
                    class="w-48 h-48 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full"
                    aria-label="QR Code Aset {{ $asset->code }}"
                ></div>
                <div x-show="!svgHtml && !error" class="w-48 h-48 flex items-center justify-center text-xs text-slate-400">
                    Membuat QR Code...
                </div>
                <div x-show="error" x-cloak class="w-48 h-48 flex items-center justify-center text-xs text-rose-500">
                    Gagal merender QR Code.
                </div>
            </div>

            <div class="w-full space-y-3">
                <p class="text-[11px] font-mono text-slate-500 break-all bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-200/80">
                    {{ $resolvedQrUrl }}
                </p>
                <a
                    href="{{ route('assets.qr', $asset) }}"
                    target="_blank"
                    rel="noopener"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                    </svg>
                    <span>Cetak Stiker QR</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Jadwal Tetap Terkait --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Jadwal Tetap pada Aset Ini</h3>
                <p class="text-xs text-slate-500">Daftar template jadwal perawatan rutin yang terhubung ke aset {{ $asset->code }}.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                {{ $assetFixedSchedules->count() }} Jadwal
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3">Judul Jadwal</th>
                        <th scope="col" class="px-5 py-3">Frekuensi</th>
                        <th scope="col" class="px-5 py-3">Manpower</th>
                        <th scope="col" class="px-5 py-3">Jam Mulai</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($assetFixedSchedules as $fs)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-medium text-slate-900">
                                <a href="{{ route('fixed-schedules.edit', $fs) }}" class="hover:text-blue-600">
                                    {{ $fs->title }}
                                </a>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <x-status-badge :value="$fs->frequency" />
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">
                                {{ $fs->manpower?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">
                                {{ $fs->start_time ? substr((string) $fs->start_time, 0, 5) . ' WIB' : '-' }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if ($fs->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-200">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-xs text-slate-500">
                                Belum ada jadwal tetap yang terhubung ke aset ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Histori Tugas --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Histori Tugas &amp; Perawatan</h3>
                <p class="text-xs text-slate-500">Riwayat pengerjaan tugas terjadwal maupun ad-hoc pada aset ini.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                {{ $assetTasks->count() }} Tugas
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3">Tanggal</th>
                        <th scope="col" class="px-5 py-3">Tugas</th>
                        <th scope="col" class="px-5 py-3">Tipe</th>
                        <th scope="col" class="px-5 py-3">Manpower</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($assetTasks as $task)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">
                                {{ $task->scheduled_date ? \Illuminate\Support\Carbon::parse($task->scheduled_date)->format('d M Y') : '-' }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ $task->title }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <x-status-badge :value="$task->schedule_type" />
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">
                                {{ $task->manpower?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <x-status-badge :value="$task->status" />
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-right">
                                <a
                                    href="{{ route('tasks.show', $task) }}"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-xs text-slate-500">
                                Belum ada histori tugas pada aset ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
