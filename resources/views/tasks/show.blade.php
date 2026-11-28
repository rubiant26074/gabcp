@extends('layouts.app')

@section('title', 'Detail Tugas')
@section('header', 'Detail Tugas')

@section('content')
@php
    $statusRaw = $task->status instanceof \BackedEnum ? $task->status->value : $task->status;
    $typeRaw = $task->schedule_type instanceof \BackedEnum ? $task->schedule_type->value : $task->schedule_type;
    $evidences = $task->relationLoaded('evidences') ? $task->evidences : $task->evidences()->get();
    $beforeEvidences = $evidences->filter(fn ($e) => ($e->type instanceof \BackedEnum ? $e->type->value : $e->type) === 'before')->values();
    $afterEvidences = $evidences->filter(fn ($e) => ($e->type instanceof \BackedEnum ? $e->type->value : $e->type) === 'after')->values();
    $pairCount = max($beforeEvidences->count(), $afterEvidences->count());
    $checklists = $task->relationLoaded('checklists')
        ? $task->checklists
        : (method_exists($task, 'checklists') ? $task->checklists()->get() : collect());
    $checklistTotal = $checklists->count();
    $checklistChecked = $checklists->where('is_checked', true)->count();

    $evidenceGroups = [];
    foreach ($beforeEvidences as $ev) {
        $key = $ev->task_checklist_id ? (string) $ev->task_checklist_id : 'general';
        $evidenceGroups[$key]['before'][] = $ev;
        $evidenceGroups[$key]['label'] ??= $ev->checklist?->label;
    }
    foreach ($afterEvidences as $ev) {
        $key = $ev->task_checklist_id ? (string) $ev->task_checklist_id : 'general';
        $evidenceGroups[$key]['after'][] = $ev;
        $evidenceGroups[$key]['label'] ??= $ev->checklist?->label;
    }

    $orderedGroupKeys = [];
    foreach ($checklists as $cl) {
        $k = (string) $cl->id;
        if (isset($evidenceGroups[$k])) {
            $orderedGroupKeys[] = $k;
        }
    }
    foreach (array_keys($evidenceGroups) as $k) {
        if ($k !== 'general' && ! in_array($k, $orderedGroupKeys, true)) {
            $orderedGroupKeys[] = $k;
        }
    }
    if (isset($evidenceGroups['general'])) {
        $orderedGroupKeys[] = 'general';
    }

    $evidencePairs = [];
    $globalPairNum = 0;
    foreach ($orderedGroupKeys as $k) {
        $groupBefore = $evidenceGroups[$k]['before'] ?? [];
        $groupAfter = $evidenceGroups[$k]['after'] ?? [];
        $groupLabel = $evidenceGroups[$k]['label'] ?? null;
        $groupCount = max(count($groupBefore), count($groupAfter));
        for ($idx = 0; $idx < $groupCount; $idx++) {
            $globalPairNum++;
            $pairTitle = $groupLabel
                ? ($groupCount > 1 ? "{$groupLabel} (#".($idx + 1).')' : $groupLabel)
                : "Perbandingan #{$globalPairNum}";
            $evidencePairs[] = [
                'num' => $globalPairNum,
                'title' => $pairTitle,
                'before' => $groupBefore[$idx] ?? null,
                'after' => $groupAfter[$idx] ?? null,
            ];
        }
    }
    $materials = $task->relationLoaded('materials')
        ? $task->materials
        : (method_exists($task, 'materials') ? $task->materials()->get() : collect());
    $totalMaterialCost = (int) $materials->sum('total_cost');
@endphp

<div class="max-w-4xl space-y-5" x-data="{ previewUrl: null, previewTitle: '', previewDesc: '' }" @keydown.escape.window="previewUrl = null">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('tasks.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
            <span>Kembali ke Daftar Tugas</span>
        </a>

        <a
            href="{{ \Illuminate\Support\Facades\Route::has('tasks.pdf') ? route('tasks.pdf', $task) : url("/tasks/{$task->id}/pdf") }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-rose-700 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <span>Download PDF</span>
        </a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <x-status-badge :value="$typeRaw" />
                    <x-status-badge :value="$statusRaw" />
                    @if ($task->qr_verified_at !== null || $task->start_qr_verified)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>QR Lokasi Terverifikasi</span>
                        </span>
                    @endif
                </div>
                <h2 class="text-lg font-bold text-slate-900">{{ $task->title }}</h2>
            </div>
            <div class="text-right text-xs text-slate-500">
                <p>ID Tugas: <span class="font-mono font-semibold text-slate-700">#{{ $task->id }}</span></p>
                <p>Tanggal: <strong class="text-slate-800">{{ $task->scheduled_date ? \Illuminate\Support\Carbon::parse($task->scheduled_date)->format('d M Y') : '-' }}</strong></p>
            </div>
        </div>

        <div class="p-6 space-y-6">
            @if ($task->description)
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Deskripsi Pekerjaan</h3>
                    <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $task->description }}</p>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-sm">
                <div>
                    <p class="text-xs text-slate-500">Manpower Pelaksana</p>
                    <p class="font-semibold text-slate-900 mt-0.5">
                        {{ $task->manpower?->name ?? '-' }}
                        @if ($task->manpower?->code)
                            <span class="font-mono text-xs text-slate-500">({{ $task->manpower->code }})</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-500">{{ $task->manpower?->division }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Lokasi Tugas</p>
                    <p class="font-semibold text-slate-900 mt-0.5 inline-flex items-center gap-1.5">
                        @if ($task->location)
                            <svg class="h-4 w-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                            <span>{{ $task->location->name }}</span>
                        @else
                            <span class="text-slate-400 font-normal">-</span>
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Aset / Mesin</p>
                    <p class="font-semibold text-slate-900 mt-0.5">
                        @if ($task->asset)
                            <a href="{{ \Illuminate\Support\Facades\Route::has('assets.show') ? route('assets.show', $task->asset) : '#' }}" class="inline-flex items-center gap-1.5 text-indigo-700 hover:text-indigo-800 hover:underline">
                                <svg class="h-4 w-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                </svg>
                                <span>{{ $task->asset->code }} - {{ $task->asset->name }}</span>
                            </a>
                        @else
                            <span class="text-slate-400 font-normal">-</span>
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Estimasi Durasi</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $task->estimated_minutes }} menit</p>
                    @if ($task->scheduled_start_time)
                        <p class="text-xs text-slate-500">Jam Rencana: {{ substr((string) $task->scheduled_start_time, 0, 5) }} WIB</p>
                    @endif
                </div>

                <div>
                    <p class="text-xs text-slate-500">Waktu Mulai Aktual</p>
                    <p class="font-medium text-slate-800 mt-0.5">
                        {{ $task->started_at ? $task->started_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-' }}
                    </p>
                    @if ($task->start_latitude && $task->start_longitude)
                        <a
                            href="https://maps.google.com/?q={{ $task->start_latitude }},{{ $task->start_longitude }}"
                            target="_blank"
                            rel="noopener"
                            class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-700 hover:underline"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                            <span>Lokasi GPS Mulai</span>
                        </a>
                    @endif
                </div>

                <div>
                    <p class="text-xs text-slate-500">Target Selesai / Waktu Selesai</p>
                    <p class="font-medium text-slate-800 mt-0.5">
                        @if ($task->completed_at)
                            {{ $task->completed_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                        @elseif ($task->target_finish_at)
                            Target: {{ $task->target_finish_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                        @else
                            -
                        @endif
                    </p>
                    @if (! $task->submitted_at && $task->submit_latitude && $task->submit_longitude)
                        <a
                            href="https://maps.google.com/?q={{ $task->submit_latitude }},{{ $task->submit_longitude }}"
                            target="_blank"
                            rel="noopener"
                            class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-600 hover:text-emerald-700 hover:underline"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                            <span>Lokasi GPS Selesai</span>
                        </a>
                    @endif
                </div>

                @if ($task->submitted_at)
                    <div>
                        <p class="text-xs text-slate-500">Waktu Submit Approval</p>
                        <p class="font-medium text-slate-800 mt-0.5">
                            {{ $task->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                        </p>
                        @if ($task->submit_latitude && $task->submit_longitude)
                            <a
                                href="https://maps.google.com/?q={{ $task->submit_latitude }},{{ $task->submit_longitude }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-600 hover:text-emerald-700 hover:underline"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                </svg>
                                <span>Lokasi GPS Selesai</span>
                            </a>
                        @endif
                    </div>
                @endif

                @if ($task->approved_at || $task->approved_by)
                    <div>
                        <p class="text-xs text-slate-500">Disetujui Oleh</p>
                        <p class="font-semibold text-emerald-700 mt-0.5">
                            {{ $task->approver?->name ?? 'Supervisor / Admin' }}
                        </p>
                        @if ($task->approved_at)
                            <p class="text-xs text-slate-500">
                                {{ $task->approved_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            @if ($task->rejection_reason)
                <div class="rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
                    <p class="text-xs font-semibold uppercase tracking-wider text-orange-700 mb-1">Catatan Perbaikan / Penolakan Atasan</p>
                    <p class="whitespace-pre-line">{{ $task->rejection_reason }}</p>
                </div>
            @endif

            @if ($task->notes)
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Catatan Penyelesaian / Pembatalan</h3>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 text-sm text-slate-700">
                        {{ $task->notes }}
                    </div>
                </div>
            @endif

            @if ($checklists->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Checklist Pengerjaan</h3>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $checklistChecked === $checklistTotal ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                            {{ $checklistChecked }} / {{ $checklistTotal }} selesai
                        </span>
                    </div>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach ($checklists as $item)
                            @php $isChecked = (bool) $item->is_checked; @endphp
                            <li class="flex items-start gap-2.5 rounded-lg border px-3 py-2 text-xs sm:text-sm {{ $isChecked ? 'border-emerald-200 bg-emerald-50/60 text-slate-800' : 'border-slate-200 bg-white text-slate-600' }}">
                                <span class="mt-0.5 h-4 w-4 rounded border flex items-center justify-center shrink-0 {{ $isChecked ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                </span>
                                <span class="{{ $isChecked ? 'font-medium text-slate-800' : 'text-slate-600' }}">
                                    {{ $item->label }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($materials->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Pemakaian Material &amp; Biaya</h3>
                        <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-bold text-indigo-800 tabular-nums">
                            Total: Rp {{ number_format($totalMaterialCost, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                        <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                                <tr>
                                    <th scope="col" class="px-3.5 py-2.5">Material / Jasa</th>
                                    <th scope="col" class="px-3.5 py-2.5 text-center">Qty</th>
                                    <th scope="col" class="px-3.5 py-2.5 text-right">Harga Satuan</th>
                                    <th scope="col" class="px-3.5 py-2.5 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($materials as $mat)
                                    <tr>
                                        <td class="px-3.5 py-2.5">
                                            <p class="font-medium text-slate-900">{{ $mat->name }}</p>
                                            @if ($mat->notes)
                                                <p class="text-xs text-slate-500 italic">{{ $mat->notes }}</p>
                                            @endif
                                        </td>
                                        <td class="px-3.5 py-2.5 text-center text-slate-700 tabular-nums">
                                            {{ rtrim(rtrim(number_format((float) $mat->quantity, 2, '.', ''), '0'), '.') }} {{ $mat->unit }}
                                        </td>
                                        <td class="px-3.5 py-2.5 text-right text-slate-700 tabular-nums">
                                            Rp {{ number_format((int) $mat->unit_cost, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3.5 py-2.5 text-right font-semibold text-slate-900 tabular-nums">
                                            Rp {{ number_format((int) $mat->total_cost, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-indigo-50/60 border-t border-indigo-200">
                                <tr>
                                    <td colspan="3" class="px-3.5 py-2.5 text-right text-xs font-bold uppercase tracking-wider text-indigo-900">
                                        Total Biaya Material
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right font-bold text-indigo-900 tabular-nums">
                                        Rp {{ number_format($totalMaterialCost, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif

            @if ($evidences->isNotEmpty())
                <div class="pt-2 border-t border-slate-100 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dokumentasi Foto Pekerjaan (Before &amp; After)</h3>
                        <span class="text-xs text-slate-500">
                            {{ $beforeEvidences->count() }} Before &bull; {{ $afterEvidences->count() }} After
                        </span>
                    </div>

                    <div class="space-y-4">
                        @foreach ($evidencePairs as $pair)
                            @php
                                $pairNum = $pair['num'];
                                $pairTitle = $pair['title'];
                                $beforeEv = $pair['before'];
                                $afterEv = $pair['after'];
                                $beforeUrl = $beforeEv
                                    ? (\Illuminate\Support\Facades\Route::has('task-evidences.image')
                                        ? route('task-evidences.image', $beforeEv)
                                        : url("/task-evidences/{$beforeEv->id}/image"))
                                    : null;
                                $afterUrl = $afterEv
                                    ? (\Illuminate\Support\Facades\Route::has('task-evidences.image')
                                        ? route('task-evidences.image', $afterEv)
                                        : url("/task-evidences/{$afterEv->id}/image"))
                                    : null;
                            @endphp
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 sm:p-4 space-y-3">
                                <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-800">
                                        <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                                        <span>{{ $pairTitle }}</span>
                                    </span>
                                    <span class="text-[11px] text-slate-500">Sebelum vs Sesudah</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    {{-- Kiri: Foto Sebelum #N --}}
                                    <div class="space-y-1.5">
                                        <div>
                                            <span class="inline-flex items-center rounded-full bg-slate-200/80 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                                                Foto Sebelum #{{ $pairNum }}
                                            </span>
                                        </div>
                                        @if ($beforeEv)
                                            <div class="rounded-xl border border-slate-200 overflow-hidden bg-white flex flex-col">
                                                <button
                                                    type="button"
                                                    @click="previewUrl = @js($beforeUrl); previewTitle = @js("Foto Sebelum #{$pairNum}"); previewDesc = @js($beforeEv->description ?? '')"
                                                    class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in"
                                                >
                                                    <img src="{{ $beforeUrl }}" alt="{{ $beforeEv->description ?: "Foto Sebelum #{$pairNum}" }}" class="h-full w-full object-cover hover:scale-105 transition-transform duration-200">
                                                </button>
                                                <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex-1 space-y-1">
                                                    <p class="text-xs text-slate-700">
                                                        {{ $beforeEv->description ?: 'Tanpa keterangan' }}
                                                    </p>
                                                    @if (($beforeEv->latitude && $beforeEv->longitude) || $beforeEv->captured_at)
                                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500">
                                                            @if ($beforeEv->latitude && $beforeEv->longitude)
                                                                <a
                                                                    href="https://maps.google.com/?q={{ $beforeEv->latitude }},{{ $beforeEv->longitude }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="inline-flex items-center gap-1 font-medium text-blue-600 hover:text-blue-700 hover:underline"
                                                                >
                                                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                                                    </svg>
                                                                    <span>Pin GPS</span>
                                                                </a>
                                                            @endif
                                                            @if ($beforeEv->captured_at)
                                                                <span>{{ $beforeEv->captured_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') }} WIB</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <div class="aspect-video rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center p-4 text-center">
                                                <span class="text-xs italic text-slate-400">Tidak ada foto sebelum</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Kanan: Foto Sesudah #N --}}
                                    <div class="space-y-1.5">
                                        <div>
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                                Foto Sesudah #{{ $pairNum }}
                                            </span>
                                        </div>
                                        @if ($afterEv)
                                            <div class="rounded-xl border border-slate-200 overflow-hidden bg-white flex flex-col">
                                                <button
                                                    type="button"
                                                    @click="previewUrl = @js($afterUrl); previewTitle = @js("Foto Sesudah #{$pairNum}"); previewDesc = @js($afterEv->description ?? '')"
                                                    class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in"
                                                >
                                                    <img src="{{ $afterUrl }}" alt="{{ $afterEv->description ?: "Foto Sesudah #{$pairNum}" }}" class="h-full w-full object-cover hover:scale-105 transition-transform duration-200">
                                                </button>
                                                <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex-1 space-y-1">
                                                    <p class="text-xs text-slate-700">
                                                        {{ $afterEv->description ?: 'Tanpa keterangan' }}
                                                    </p>
                                                    @if (($afterEv->latitude && $afterEv->longitude) || $afterEv->captured_at)
                                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500">
                                                            @if ($afterEv->latitude && $afterEv->longitude)
                                                                <a
                                                                    href="https://maps.google.com/?q={{ $afterEv->latitude }},{{ $afterEv->longitude }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-700 hover:underline"
                                                                >
                                                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                                                    </svg>
                                                                    <span>Pin GPS</span>
                                                                </a>
                                                            @endif
                                                            @if ($afterEv->captured_at)
                                                                <span>{{ $afterEv->captured_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') }} WIB</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <div class="aspect-video rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center p-4 text-center">
                                                <span class="text-xs italic text-slate-400">Tidak ada foto sesudah</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Lightbox Preview Foto --}}
    <div
        x-show="previewUrl"
        x-cloak
        x-transition.opacity
        @click="previewUrl = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-xs p-4"
    >
        <div @click.stop class="relative max-w-4xl w-full rounded-2xl bg-slate-900 overflow-hidden shadow-2xl border border-slate-700">
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-800 text-white">
                <p class="text-sm font-semibold" x-text="previewTitle"></p>
                <button type="button" @click="previewUrl = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white cursor-pointer" aria-label="Tutup preview">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="bg-black flex items-center justify-center max-h-[75vh]">
                <img :src="previewUrl" :alt="previewTitle" class="max-h-[75vh] w-auto object-contain">
            </div>
            <div x-show="previewDesc" class="px-4 py-3 bg-slate-900 border-t border-slate-800 text-xs text-slate-200" x-text="previewDesc"></div>
        </div>
    </div>
</div>
@endsection
