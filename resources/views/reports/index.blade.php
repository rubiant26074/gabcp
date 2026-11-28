@extends('layouts.app')

@section('title', 'Laporan KPI')
@section('header', 'Laporan KPI Performa Manpower & Lokasi')

@section('header-actions')
    <div class="flex flex-wrap items-center gap-2">
        <a
            href="{{ \Illuminate\Support\Facades\Route::has('reports.pdf') ? route('reports.pdf', request()->query()) : url('/reports/pdf') . (request()->getQueryString() ? '?' . request()->getQueryString() : '') }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-rose-700 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <span>Export PDF</span>
        </a>

        <a
            href="{{ \Illuminate\Support\Facades\Route::has('reports.export') ? route('reports.export', request()->query()) : url('/reports/export') }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-emerald-700 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Export CSV (Excel)</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $summary = data_get($report, 'summary', []);
    $byManpower = data_get($report, 'by_manpower', []);
    $byLocation = data_get($report, 'by_location', []);

    $totalTasks = (int) data_get($summary, 'total_tasks', 0);
    $completedTasks = (int) (data_get($summary, 'completed_tasks') ?? data_get($summary, 'done_tasks', 0));
    $onTimeTasks = (int) data_get($summary, 'on_time_tasks', 0);
    $lateTasks = (int) data_get($summary, 'late_tasks', 0);
    $onTimeRate = (float) data_get($summary, 'on_time_rate', 0);
    $avgActual = data_get($summary, 'avg_actual_minutes') ?? data_get($summary, 'avg_actual_duration');
    $avgEstimated = data_get($summary, 'avg_estimated_minutes') ?? data_get($summary, 'avg_estimated_duration');
    $totalMaterialCost = (int) ($report['summary']['total_material_cost'] ?? data_get($summary, 'total_material_cost', 0));

    $startDate = $filters['start_date'] ?? request('start_date', '');
    $endDate = $filters['end_date'] ?? request('end_date', '');
    $selectedManpower = (string) ($filters['manpower_id'] ?? request('manpower_id', ''));
    $selectedLocation = (string) ($filters['location_id'] ?? request('location_id', ''));
@endphp

<div class="space-y-6">
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('reports.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="start_date" class="block text-xs font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                <input
                    id="start_date"
                    type="date"
                    name="start_date"
                    value="{{ $startDate }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div>
                <label for="end_date" class="block text-xs font-medium text-slate-600 mb-1">Tanggal Selesai</label>
                <input
                    id="end_date"
                    type="date"
                    name="end_date"
                    value="{{ $endDate }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div>
                <label for="manpower_id" class="block text-xs font-medium text-slate-600 mb-1">Manpower</label>
                <select
                    id="manpower_id"
                    name="manpower_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Manpower</option>
                    @foreach ($manpowers as $mp)
                        <option value="{{ $mp->id }}" @selected($selectedManpower === (string) $mp->id)>
                            {{ $mp->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="location_id" class="block text-xs font-medium text-slate-600 mb-1">Lokasi</label>
                <select
                    id="location_id"
                    name="location_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Lokasi</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($selectedLocation === (string) $loc->id)>
                            {{ $loc->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="flex-1 rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer"
                >
                    Tampilkan
                </button>
                @if (request()->hasAny(['start_date', 'end_date', 'manpower_id', 'location_id']))
                    <a
                        href="{{ route('reports.index') }}"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Kartu KPI Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Total Tugas</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalTasks) }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Sesuai filter periode</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Tugas Selesai</p>
            <p class="mt-2 text-2xl font-bold text-blue-600">{{ number_format($completedTasks) }}</p>
            <p class="mt-1 text-[11px] text-slate-400">
                {{ $totalTasks > 0 ? number_format(($completedTasks / $totalTasks) * 100, 1) : '0.0' }}% dari total
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-2xs">
            <p class="text-xs font-medium text-emerald-700">Tepat Waktu (On-Time)</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($onTimeTasks) }}</p>
            <p class="mt-1 text-[11px] text-emerald-600">Selesai sesuai target</p>
        </div>

        <div class="rounded-2xl border border-rose-200 bg-rose-50/40 p-4 shadow-2xs">
            <p class="text-xs font-medium text-rose-700">Terlambat</p>
            <p class="mt-2 text-2xl font-bold text-rose-600">{{ number_format($lateTasks) }}</p>
            <p class="mt-1 text-[11px] text-rose-500">Melewati estimasi/jadwal</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Ketepatan Waktu</p>
            <p class="mt-2 text-2xl font-bold {{ $onTimeRate >= 80 ? 'text-emerald-600' : ($onTimeRate >= 50 ? 'text-amber-600' : 'text-rose-600') }}">
                {{ number_format($onTimeRate, 1) }}%
            </p>
            <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                <div
                    class="h-full rounded-full {{ $onTimeRate >= 80 ? 'bg-emerald-500' : ($onTimeRate >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}"
                    style="width: {{ max(0, min(100, $onTimeRate)) }}%"
                ></div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Rata-rata Durasi</p>
            <p class="mt-2 text-lg font-bold text-slate-900">
                {{ $avgActual !== null ? number_format((float) $avgActual, 0) . ' mnt' : '-' }}
            </p>
            <p class="mt-1 text-[11px] text-slate-500">
                Est: {{ $avgEstimated !== null ? number_format((float) $avgEstimated, 0) . ' mnt' : '-' }}
            </p>
        </div>

        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 shadow-2xs">
            <p class="text-xs font-medium text-indigo-700">Total Biaya Material</p>
            <p class="mt-2 text-xl font-bold text-indigo-900 tabular-nums">
                Rp {{ number_format($report['summary']['total_material_cost'] ?? 0, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] text-indigo-600">Akumulasi sparepart &amp; jasa</p>
        </div>
    </div>

    {{-- Tabel Performa per Manpower --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Performa per Manpower</h2>
                <p class="text-xs text-slate-500 mt-0.5">Ringkasan penyelesaian tugas, ketepatan waktu, dan durasi rata-rata per staff.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Manpower</th>
                        <th scope="col" class="px-5 py-3.5">Divisi</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Total</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Selesai</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Tepat Waktu</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Terlambat</th>
                        <th scope="col" class="px-5 py-3.5 min-w-44">On-Time Rate</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Rata-rata Aktual vs Est.</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Biaya Material</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($byManpower as $row)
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
                            $barColor = $mpRate >= 80 ? 'bg-emerald-500' : ($mpRate >= 50 ? 'bg-amber-500' : 'bg-rose-500');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-slate-900">
                                {{ $mpName }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">
                                {{ $mpDivision }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center font-medium text-slate-800">
                                {{ number_format($mpTotal) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center font-medium text-blue-700">
                                {{ number_format($mpCompleted) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                    {{ number_format($mpOnTime) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700">
                                    {{ number_format($mpLate) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div
                                            class="h-full rounded-full {{ $barColor }}"
                                            style="width: {{ max(0, min(100, $mpRate)) }}%"
                                        ></div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-700 w-12 text-right">
                                        {{ number_format($mpRate, 1) }}%
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs text-slate-600">
                                <span class="font-semibold text-slate-800">
                                    {{ $mpActual !== null ? number_format((float) $mpActual, 0) . ' mnt' : '-' }}
                                </span>
                                <span class="text-slate-400">/</span>
                                <span>
                                    {{ $mpEst !== null ? number_format((float) $mpEst, 0) . ' mnt' : '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-semibold text-slate-900 tabular-nums">
                                Rp {{ number_format($mpMaterialCost, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data performa manpower pada periode ini.</p>
                                <p class="mt-1 text-xs">Coba ubah rentang tanggal atau filter lainnya.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel Rekap Pekerjaan per Lokasi --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-900">Rekap Pekerjaan per Lokasi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Distribusi total tugas, penyelesaian, dan ketepatan waktu berdasarkan lokasi area kerja.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Lokasi</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Total Tugas</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Selesai</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Tepat Waktu</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Terlambat</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Biaya Material</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($byLocation as $locRow)
                        @php
                            $locName = data_get($locRow, 'location_name') ?? data_get($locRow, 'name', '-');
                            $locTotal = (int) data_get($locRow, 'total_tasks', 0);
                            $locCompleted = (int) (data_get($locRow, 'completed_tasks') ?? data_get($locRow, 'done_tasks', 0));
                            $locOnTime = (int) data_get($locRow, 'on_time_tasks', 0);
                            $locLate = (int) data_get($locRow, 'late_tasks', 0);
                            $locMaterialCost = (int) data_get($locRow, 'total_material_cost', 0);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-slate-900">
                                {{ $locName }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center font-medium text-slate-800">
                                {{ number_format($locTotal) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center font-medium text-blue-700">
                                {{ number_format($locCompleted) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                    {{ number_format($locOnTime) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700">
                                    {{ number_format($locLate) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-semibold text-slate-900 tabular-nums">
                                Rp {{ number_format($locMaterialCost, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data rekap lokasi pada periode ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
