@extends('layouts.app')

@section('title', 'Approval Tugas')
@section('header', 'Antrean Approval Pekerjaan')

@section('content')
@php
    $approvalItems = collect($tasks ?? [])->map(function ($task) {
        if (is_array($task)) {
            return $task;
        }

        $evidences = $task->relationLoaded('evidences')
            ? $task->evidences
            : ($task->evidences ?? collect());

        $beforeList = $task->relationLoaded('beforeEvidences')
            ? $task->beforeEvidences
            : $evidences->filter(fn ($e) => ($e->type instanceof \BackedEnum ? $e->type->value : $e->type) === 'before');

        $afterList = $task->relationLoaded('afterEvidences')
            ? $task->afterEvidences
            : $evidences->filter(fn ($e) => ($e->type instanceof \BackedEnum ? $e->type->value : $e->type) === 'after');

        $mapEvidence = fn ($ev) => [
            'id' => $ev->id,
            'type' => $ev->type instanceof \BackedEnum ? $ev->type->value : $ev->type,
            'image_url' => \Illuminate\Support\Facades\Route::has('task-evidences.image')
                ? route('task-evidences.image', $ev)
                : url("/task-evidences/{$ev->id}/image"),
            'description' => $ev->description,
            'latitude' => $ev->latitude,
            'longitude' => $ev->longitude,
            'captured_at_formatted' => $ev->captured_at !== null
                ? $ev->captured_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s').' WIB'
                : null,
            'created_at' => $ev->created_at?->toIso8601String(),
        ];

        $actualMinutes = null;
        if (method_exists($task, 'actualDurationMinutes')) {
            $actualMinutes = $task->actualDurationMinutes();
        } elseif ($task->started_at && $task->submitted_at) {
            $actualMinutes = $task->started_at->diffInMinutes($task->submitted_at);
        }

        $checklists = $task->relationLoaded('checklists')
            ? $task->checklists
            : (method_exists($task, 'checklists') ? $task->checklists()->get() : collect());
        $checklistTotal = $checklists->count();
        $checklistChecked = $checklists->where('is_checked', true)->count();

        $materials = $task->relationLoaded('materials')
            ? $task->materials
            : (method_exists($task, 'materials') ? $task->materials()->get() : collect());

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'location_name' => $task->location?->name ?? null,
            'asset_code' => $task->asset?->code ?? null,
            'asset_name' => $task->asset?->name ?? null,
            'estimated_minutes' => (int) $task->estimated_minutes,
            'actual_duration_minutes' => $actualMinutes,
            'started_at' => $task->started_at?->toIso8601String(),
            'submitted_at' => $task->submitted_at?->toIso8601String(),
            'start_latitude' => $task->start_latitude,
            'start_longitude' => $task->start_longitude,
            'start_qr_verified' => (bool) ($task->start_qr_verified ?? false),
            'submit_latitude' => $task->submit_latitude,
            'submit_longitude' => $task->submit_longitude,
            'notes' => $task->notes,
            'manpower' => $task->manpower ? [
                'id' => $task->manpower->id,
                'name' => $task->manpower->name,
                'code' => $task->manpower->code,
                'division' => $task->manpower->division,
                'avatar_color' => $task->manpower->avatar_color,
            ] : null,
            'checklists' => $checklists->values()->map(fn ($c) => [
                'id' => $c->id,
                'label' => $c->label,
                'is_checked' => (bool) $c->is_checked,
                'checked_at' => $c->checked_at?->toIso8601String(),
            ])->all(),
            'checklist_summary' => [
                'total' => $checklistTotal,
                'checked' => $checklistChecked,
            ],
            'materials' => $materials->values()->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'quantity' => (float) $m->quantity,
                'unit' => $m->unit,
                'unit_cost' => (int) $m->unit_cost,
                'total_cost' => (int) $m->total_cost,
                'notes' => $m->notes,
            ])->all(),
            'total_material_cost' => (int) $materials->sum('total_cost'),
            'before_evidences' => $beforeList->values()->map($mapEvidence)->all(),
            'after_evidences' => $afterList->values()->map($mapEvidence)->all(),
        ];
    })->values()->all();
@endphp

<div
    x-data="approvalQueue(@js($approvalItems))"
    x-cloak
    @keydown.escape.window="previewUrl = null; rejectModalOpen = false"
    class="space-y-5"
>
    {{-- Header Ringkas --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">
                Daftar Menunggu Approval (<span x-text="tasks.length"></span>)
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Bandingkan foto Before &amp; After serta durasi kerja sebelum menyetujui atau meminta perbaikan.
            </p>
        </div>
        <a
            href="{{ route('dashboard') }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
        >
            &larr; Kembali ke Dashboard
        </a>
    </div>

    {{-- Empty State --}}
    <template x-if="tasks.length === 0">
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <div class="mx-auto h-12 w-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-sm font-semibold text-slate-800">Semua pekerjaan sudah diperiksa!</p>
            <p class="mt-1 text-xs text-slate-500">Saat ini tidak ada tugas dengan status Menunggu Approval.</p>
        </div>
    </template>

    {{-- Daftar Kartu Approval --}}
    <div class="space-y-5">
        <template x-for="task in tasks" :key="task.id">
            <article class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
                {{-- Header Kartu --}}
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div
                            class="h-11 w-11 rounded-xl text-white text-sm font-bold flex items-center justify-center shrink-0 shadow-2xs"
                            :style="`background-color: ${task.manpower?.avatar_color || '#3B82F6'}`"
                            x-text="getInitials(task.manpower?.name)"
                        ></div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900" x-text="task.manpower?.name || 'Manpower'"></span>
                                <span class="font-mono text-xs text-slate-500" x-show="task.manpower?.code" x-text="`(${task.manpower?.code})`"></span>
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Menunggu Approval
                                </span>
                                <span
                                    x-show="task.is_qr_verified && !task.start_qr_verified"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800"
                                >
                                    <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>QR Terverifikasi</span>
                                </span>
                                <span
                                    x-show="task.start_qr_verified"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"
                                >
                                    <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>QR Lokasi Terverifikasi</span>
                                </span>
                            </div>
                            <h3 class="mt-1 text-base font-bold text-slate-900" x-text="task.title"></h3>
                            <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                <span x-show="task.location_name" class="inline-flex items-center gap-1 font-medium">
                                    <svg class="h-3.5 w-3.5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                    <span x-text="task.location_name"></span>
                                </span>
                                <span x-show="task.asset_name" class="inline-flex items-center gap-1 rounded bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                    <svg class="h-3.5 w-3.5 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                    </svg>
                                    <span x-text="task.asset_code ? `${task.asset_code} - ${task.asset_name}` : task.asset_name"></span>
                                </span>
                                <span>Mulai: <strong x-text="formatTimeWib(task.started_at)"></strong></span>
                                <span>Submit: <strong x-text="formatDateTimeWib(task.submitted_at)"></strong></span>
                                <a
                                    x-show="task.start_latitude && task.start_longitude"
                                    :href="`https://maps.google.com/?q=${task.start_latitude},${task.start_longitude}`"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 font-medium text-blue-600 hover:text-blue-700 hover:underline"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                    <span>Lokasi GPS Mulai</span>
                                </a>
                                <a
                                    x-show="task.submit_latitude && task.submit_longitude"
                                    :href="`https://maps.google.com/?q=${task.submit_latitude},${task.submit_longitude}`"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-700 hover:underline"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                    <span>Lokasi GPS Selesai</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Badge Perbandingan Durasi Aktual vs Estimasi & Link Mini PDF --}}
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <div
                            class="rounded-xl border px-3 py-2 text-xs"
                            :class="getActualMinutes(task) !== null && getActualMinutes(task) > task.estimated_minutes
                                ? 'border-rose-200 bg-rose-50 text-rose-800'
                                : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
                        >
                            <p class="text-[10px] uppercase tracking-wider font-semibold opacity-80">Durasi Aktual vs Estimasi</p>
                            <p class="mt-0.5 font-bold">
                                <span x-text="getActualMinutes(task) !== null ? `${getActualMinutes(task)} mnt` : '-'"></span>
                                <span class="font-normal opacity-75"> / </span>
                                <span x-text="`${task.estimated_minutes} mnt`"></span>
                            </p>
                        </div>

                        <a
                            :href="`/tasks/${task.id}/pdf`"
                            target="_blank"
                            rel="noopener"
                            title="Download Laporan PDF"
                            class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 px-3 py-2 text-xs font-semibold text-rose-700 transition-colors"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            <span>PDF</span>
                        </a>
                    </div>
                </div>

                {{-- Body Kartu: Deskripsi, Catatan Staff, & Galeri Before vs After --}}
                <div class="p-5 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="task.description || task.notes">
                        <div x-show="task.description" class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 text-xs sm:text-sm text-slate-700">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Instruksi Pekerjaan</p>
                            <p class="whitespace-pre-line" x-text="task.description"></p>
                        </div>
                        <div x-show="task.notes" class="rounded-xl bg-blue-50/60 border border-blue-200/80 p-3.5 text-xs sm:text-sm text-slate-700">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-700 mb-1">Catatan dari Staff</p>
                            <p class="whitespace-pre-line" x-text="task.notes"></p>
                        </div>
                    </div>

                    {{-- Checklist Pengerjaan --}}
                    <div
                        x-show="task.checklists && task.checklists.length > 0"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 space-y-2.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">Checklist Pengerjaan</h4>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[11px] font-bold tabular-nums"
                                :class="(task.checklist_summary?.checked || 0) === (task.checklist_summary?.total || 0)
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-amber-100 text-amber-800'"
                                x-text="`${task.checklist_summary?.checked ?? (task.checklists || []).filter(c => c.is_checked).length} / ${task.checklist_summary?.total ?? (task.checklists || []).length} selesai`"
                            ></span>
                        </div>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <template x-for="item in (task.checklists || [])" :key="`app-cl-${task.id}-${item.id}`">
                                <li
                                    class="flex items-start gap-2 rounded-lg border px-3 py-2 text-xs"
                                    :class="item.is_checked ? 'border-emerald-200 bg-emerald-50/60 text-slate-700' : 'border-slate-200 bg-white text-slate-600'"
                                >
                                    <span
                                        class="mt-0.5 h-4 w-4 rounded border flex items-center justify-center shrink-0"
                                        :class="item.is_checked ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent'"
                                    >
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    <span :class="item.is_checked ? 'font-medium text-slate-800' : 'text-slate-500'" x-text="item.label"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    {{-- Rincian Material & Biaya --}}
                    <div
                        x-show="task.materials && task.materials.length > 0"
                        class="rounded-xl border border-indigo-200/80 bg-indigo-50/30 p-3.5 sm:p-4 space-y-2.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Pemakaian Material &amp; Biaya</h4>
                            <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-bold text-indigo-800 tabular-nums" x-text="`Total: ${formatRupiah(getTotalMaterialCost(task))}`"></span>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2">Material / Jasa</th>
                                        <th class="px-3 py-2 text-center">Qty</th>
                                        <th class="px-3 py-2 text-right">Harga Satuan</th>
                                        <th class="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="mat in (task.materials || [])" :key="`app-mat-${task.id}-${mat.id}`">
                                        <tr>
                                            <td class="px-3 py-2">
                                                <p class="font-medium text-slate-800" x-text="mat.name"></p>
                                                <p x-show="mat.notes" class="text-[11px] text-slate-500 italic" x-text="mat.notes"></p>
                                            </td>
                                            <td class="px-3 py-2 text-center text-slate-600 tabular-nums" x-text="`${Number(mat.quantity)} ${mat.unit}`"></td>
                                            <td class="px-3 py-2 text-right text-slate-600 tabular-nums" x-text="formatRupiah(mat.unit_cost)"></td>
                                            <td class="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums" x-text="formatRupiah(getMaterialSubtotal(mat))"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Galeri Berdampingan Apple-to-Apple Before vs After (Baris per Pasangan) --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                Perbandingan Foto Before &amp; After
                            </h4>
                            <span class="text-xs text-slate-500">
                                <span x-text="(task.before_evidences || []).length"></span> Before &bull;
                                <span x-text="(task.after_evidences || []).length"></span> After
                            </span>
                        </div>

                        <template x-if="getEvidencePairs(task).length === 0">
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-6 text-center text-xs text-slate-500">
                                Belum ada foto dokumentasi Before &amp; After.
                            </div>
                        </template>

                        <div class="space-y-3" x-show="getEvidencePairs(task).length > 0">
                            <template x-for="pair in getEvidencePairs(task)" :key="`approval-pair-${task.id}-${pair.index}`">
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 sm:p-4 space-y-3">
                                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-800">
                                            <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                                            <span x-text="pair.label || `Perbandingan #${pair.index}`"></span>
                                        </span>
                                        <span class="text-[11px] text-slate-500">Sebelum vs Sesudah</span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        {{-- Kiri: Foto Sebelum #N --}}
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <span class="inline-flex items-center rounded-full bg-slate-200/80 px-2.5 py-0.5 text-[11px] font-bold text-slate-700" x-text="`Foto Sebelum #${pair.index}`"></span>
                                            </div>
                                            <template x-if="pair.before">
                                                <div class="rounded-xl border border-slate-200 overflow-hidden bg-white flex flex-col">
                                                    <button
                                                        type="button"
                                                        @click="openPreview(pair.before.image_url, `Foto Sebelum #${pair.index} — ${task.title}`, pair.before.description)"
                                                        class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in"
                                                    >
                                                        <img :src="pair.before.image_url" :alt="pair.before.description || `Foto Sebelum #${pair.index}`" class="h-full w-full object-cover hover:scale-105 transition-transform duration-200">
                                                    </button>
                                                    <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex-1 space-y-1">
                                                        <p class="text-xs text-slate-700" x-text="pair.before.description || 'Tanpa keterangan'"></p>
                                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500" x-show="(pair.before.latitude && pair.before.longitude) || pair.before.captured_at_formatted">
                                                            <a
                                                                x-show="pair.before.latitude && pair.before.longitude"
                                                                :href="`https://maps.google.com/?q=${pair.before.latitude},${pair.before.longitude}`"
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
                                                            <span x-show="pair.before.captured_at_formatted" x-text="pair.before.captured_at_formatted"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="!pair.before">
                                                <div class="aspect-video rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center p-4 text-center">
                                                    <span class="text-xs italic text-slate-400">Tidak ada foto sebelum</span>
                                                </div>
                                            </template>
                                        </div>

                                        {{-- Kanan: Foto Sesudah #N --}}
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="`Foto Sesudah #${pair.index}`"></span>
                                            </div>
                                            <template x-if="pair.after">
                                                <div class="rounded-xl border border-slate-200 overflow-hidden bg-white flex flex-col">
                                                    <button
                                                        type="button"
                                                        @click="openPreview(pair.after.image_url, `Foto Sesudah #${pair.index} — ${task.title}`, pair.after.description)"
                                                        class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in"
                                                    >
                                                        <img :src="pair.after.image_url" :alt="pair.after.description || `Foto Sesudah #${pair.index}`" class="h-full w-full object-cover hover:scale-105 transition-transform duration-200">
                                                    </button>
                                                    <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex-1 space-y-1">
                                                        <p class="text-xs text-slate-700" x-text="pair.after.description || 'Tanpa keterangan'"></p>
                                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500" x-show="(pair.after.latitude && pair.after.longitude) || pair.after.captured_at_formatted">
                                                            <a
                                                                x-show="pair.after.latitude && pair.after.longitude"
                                                                :href="`https://maps.google.com/?q=${pair.after.latitude},${pair.after.longitude}`"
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
                                                            <span x-show="pair.after.captured_at_formatted" x-text="pair.after.captured_at_formatted"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="!pair.after">
                                                <div class="aspect-video rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center p-4 text-center">
                                                    <span class="text-xs italic text-slate-400">Tidak ada foto sesudah</span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Footer Tombol Aksi --}}
                    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2.5">
                        <button
                            type="button"
                            @click="openRejectModal(task)"
                            :disabled="approvingId === task.id"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-orange-300 bg-orange-50 hover:bg-orange-100 px-4 py-2.5 text-sm font-semibold text-orange-800 transition-colors cursor-pointer disabled:opacity-50"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                            </svg>
                            <span>Minta Perbaikan</span>
                        </button>

                        <button
                            type="button"
                            @click="approveTask(task)"
                            :disabled="approvingId === task.id"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            <span x-text="approvingId === task.id ? 'Menyetujui...' : 'Setujui (Selesai)'"></span>
                        </button>
                    </div>
                </div>
            </article>
        </template>
    </div>

    {{-- Modal Minta Perbaikan (Reject + Alasan Wajib) --}}
    <div
        x-show="rejectModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
    >
        <div
            @click.outside="rejectModalOpen = false"
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl space-y-4"
        >
            <div>
                <h3 class="text-base font-bold text-slate-900">Minta Perbaikan Pekerjaan</h3>
                <p class="mt-1 text-xs text-slate-600">
                    Tugas <strong x-text="rejectTarget?.title"></strong> akan dikembalikan ke staff (<span x-text="rejectTarget?.manpower?.name"></span>) untuk dikerjakan ulang.
                </p>
            </div>

            <div>
                <label for="rejection_reason" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Alasan Perbaikan / Kekurangan <span class="text-rose-500">*</span>
                </label>
                <textarea
                    id="rejection_reason"
                    x-model="rejectionReason"
                    rows="3"
                    placeholder="Contoh: Area sudut ruangan masih berdebu dan foto after kurang jelas."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                ></textarea>
                <p x-show="rejectError" x-text="rejectError" class="mt-1 text-xs text-rose-600"></p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    @click="rejectModalOpen = false"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="submitReject()"
                    :disabled="rejectSubmitting"
                    class="rounded-xl bg-orange-600 hover:bg-orange-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs cursor-pointer disabled:opacity-50"
                >
                    <span x-text="rejectSubmitting ? 'Mengirim...' : 'Kembalikan untuk Perbaikan'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Lightbox Preview Foto --}}
    <div
        x-show="previewUrl"
        x-cloak
        x-transition.opacity
        @click="previewUrl = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 backdrop-blur-xs p-4"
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
