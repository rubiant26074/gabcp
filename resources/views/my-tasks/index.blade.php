@extends('layouts.app')

@section('title', 'Tugas Saya')
@section('header', 'Portal Tugas Staff')

@section('content')
<div
    x-data="myTasksBoard(@js($initialPayload ?? $payload ?? null))"
    x-cloak
    @keydown.escape.window="previewUrl = null; if (qrModalOpen) closeQrScanner()"
    class="max-w-2xl mx-auto space-y-5 pb-10"
>
    {{-- Header Ringkas Info Manpower --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium text-slate-500">Staff Pelaksana</p>
            <h2 class="text-base sm:text-lg font-bold text-slate-900 truncate" x-text="payload.manpower?.name || @js(auth()->user()->name)"></h2>
            <p class="text-xs text-slate-500 mt-0.5">
                <span class="font-mono font-medium text-slate-700" x-text="payload.manpower?.code || '-'"></span>
                <span x-show="payload.manpower?.division"> &bull; <span x-text="payload.manpower?.division"></span></span>
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button
                type="button"
                @click="openQrScanner()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-3 py-2 text-xs font-semibold text-white shadow-xs transition-colors cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                </svg>
                <span>Scan QR Lokasi / Aset</span>
            </button>
            <button
                type="button"
                @click="fetchTasks(false)"
                :disabled="isLoading"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition-colors cursor-pointer disabled:opacity-50"
            >
                <svg class="h-4 w-4" :class="{ 'animate-spin': isLoading }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Segarkan</span>
            </button>
        </div>
    </div>

    {{-- KARTU TUGAS AKTIF (IN PROGRESS) --}}
    <template x-if="activeTask">
        <section
            aria-label="Tugas Sedang Dikerjakan"
            class="rounded-2xl border-2 bg-white shadow-sm overflow-hidden"
            :class="getCountdownInfo(activeTask).state === 'overdue'
                ? 'border-rose-400'
                : (getCountdownInfo(activeTask).state === 'warning' ? 'border-amber-400' : 'border-blue-500')"
        >
            {{-- Banner Status & Live Timer --}}
            <div
                class="px-4 py-3.5 flex items-center justify-between gap-3 text-white"
                :class="getCountdownInfo(activeTask).state === 'overdue'
                    ? 'bg-rose-600'
                    : (getCountdownInfo(activeTask).state === 'warning' ? 'bg-amber-600' : 'bg-blue-600')"
            >
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider opacity-95">
                        <span class="h-2 w-2 rounded-full bg-white animate-pulse"></span>
                        Sedang Dikerjakan
                    </span>
                    <p class="text-xs opacity-95 mt-0.5 font-medium" x-show="activeTask.scheduled_date_label || activeTask.scheduled_date">
                        <span x-text="activeTask.scheduled_date_label || formatDateDayLabel(activeTask.scheduled_date)"></span>
                        <span x-show="activeTask.scheduled_start_time" x-text="` • Jam ${String(activeTask.scheduled_start_time).slice(0, 5)} WIB`"></span>
                    </p>
                    <p class="text-xs opacity-90 mt-0.5">
                        Target selesai: <strong x-text="getCountdownInfo(activeTask).targetTimeLabel + ' WIB'"></strong>
                    </p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-[10px] uppercase tracking-wider opacity-85" x-text="getCountdownInfo(activeTask).state === 'overdue' ? 'Lewat Target' : 'Sisa Waktu'"></p>
                    <p class="font-mono text-2xl font-extrabold tracking-tight tabular-nums" x-text="getCountdownInfo(activeTask).formatted"></p>
                </div>
            </div>

            <div class="p-4 sm:p-5 space-y-5">
                {{-- Info Detail Tugas Aktif --}}
                <div>
                    <h3 class="text-lg font-bold text-slate-900" x-text="activeTask.title"></h3>
                    <p class="mt-1 text-sm text-slate-600 whitespace-pre-line" x-show="activeTask.description" x-text="activeTask.description"></p>
                    <div class="mt-2.5 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1 font-medium text-slate-700" x-show="activeTask.location_name">
                            <svg class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                            <span x-text="activeTask.location_name"></span>
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-md px-2 py-0.5" x-show="activeTask.asset_name">
                            <svg class="h-3.5 w-3.5 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                            </svg>
                            <span x-text="activeTask.asset_code ? `${activeTask.asset_code} - ${activeTask.asset_name}` : activeTask.asset_name"></span>
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Estimasi <strong x-text="activeTask.estimated_minutes"></strong> mnt
                        </span>
                        <span
                            x-show="activeTask.is_qr_verified || activeTask.start_qr_verified"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"
                        >
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>QR Lokasi Terverifikasi</span>
                        </span>
                    </div>
                </div>

                {{-- Banner Catatan Revisi jika tugas ini adalah pengerjaan ulang --}}
                <div
                    x-show="activeTask.rejection_reason"
                    class="rounded-xl border border-orange-300 bg-orange-50 p-3.5 text-xs sm:text-sm text-orange-900"
                >
                    <p class="font-bold text-orange-800 uppercase tracking-wider text-[11px] mb-1">Catatan Perbaikan dari Atasan:</p>
                    <p class="whitespace-pre-line" x-text="activeTask.rejection_reason"></p>
                </div>

                {{-- CHECKLIST PENGERJAAN INTERAKTIF --}}
                <div
                    x-show="activeTask.checklists && activeTask.checklists.length > 0"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 space-y-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Checklist Pengerjaan</h4>
                            <p class="text-[11px] text-slate-500">Centang setiap item SOP saat selesai dikerjakan.</p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums"
                            :class="activeChecklistSummary.checked === activeChecklistSummary.total && activeChecklistSummary.total > 0
                                ? 'bg-emerald-100 text-emerald-800'
                                : 'bg-blue-100 text-blue-800'"
                            x-text="`${activeChecklistSummary.checked} / ${activeChecklistSummary.total}`"
                        ></span>
                    </div>

                    <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="activeChecklistSummary.percent === 100 ? 'bg-emerald-500' : 'bg-blue-600'"
                            :style="`width: ${activeChecklistSummary.percent}%`"
                        ></div>
                    </div>

                    <ul class="space-y-2">
                        <template x-for="item in (activeTask.checklists || [])" :key="`active-cl-${item.id}`">
                            <li>
                                <button
                                    type="button"
                                    @click="toggleChecklistItem(activeTask, item)"
                                    :disabled="togglingChecklistId === item.id"
                                    class="w-full flex items-start gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors cursor-pointer disabled:opacity-60"
                                    :class="item.is_checked
                                        ? 'border-emerald-200 bg-emerald-50/70 text-slate-600'
                                        : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-800'"
                                >
                                    <span
                                        class="mt-0.5 h-5 w-5 rounded-md border flex items-center justify-center shrink-0 transition-colors"
                                        :class="item.is_checked
                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                            : 'border-slate-300 bg-white text-transparent'"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    <span
                                        class="flex-1 text-xs sm:text-sm leading-snug"
                                        :class="item.is_checked ? 'line-through text-slate-400' : 'font-medium text-slate-800'"
                                        x-text="item.label"
                                    ></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- DOKUMENTASI FOTO BEFORE & AFTER (APPLE-TO-APPLE) --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Dokumentasi Foto (Before &amp; After) <span class="text-rose-500">*</span></h4>
                            <p class="text-[11px] text-slate-500">Minimal 1 foto Sebelum (Before) dan 1 foto Sesudah (After).</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="totalBeforeCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'"
                                x-text="`${totalBeforeCount} Before`"
                            ></span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="totalAfterCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'"
                                x-text="`${totalAfterCount} After`"
                            ></span>
                        </div>
                    </div>

                    {{-- Foto Sudah Terunggah (Pasangan Apple-to-Apple) --}}
                    <div class="space-y-3" x-show="getEvidencePairs(activeTask).length > 0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Foto Terunggah</p>
                        <template x-for="pair in getEvidencePairs(activeTask)" :key="`active-pair-${pair.index}`">
                            <div class="rounded-xl border border-slate-200 bg-white p-3 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                        <span class="text-xs font-bold text-slate-800" x-text="pair.label || `Pasangan #${pair.index}`"></span>
                                    </div>
                                    <span class="text-[11px] text-slate-400">Terunggah</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    {{-- Kiri: Sebelum #N --}}
                                    <div class="space-y-1.5">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700" x-text="`Sebelum #${pair.index}`"></span>
                                        <template x-if="pair.before">
                                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 overflow-hidden flex flex-col">
                                                <button
                                                    type="button"
                                                    @click="openPreview(pair.before.image_url, `Foto Sebelum #${pair.index}`, pair.before.description)"
                                                    class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in"
                                                >
                                                    <img :src="pair.before.image_url" :alt="pair.before.description || `Foto Sebelum #${pair.index}`" class="h-full w-full object-cover">
                                                </button>
                                                <div class="p-2.5 flex items-start justify-between gap-2 bg-white border-t border-slate-100">
                                                    <div class="flex-1 min-w-0 space-y-1">
                                                        <p class="text-xs text-slate-700 break-words" x-text="pair.before.description || 'Tanpa keterangan'"></p>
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
                                                    <button
                                                        type="button"
                                                        @click="deleteUploadedEvidence(pair.before.id)"
                                                        :disabled="deletingEvidenceId === pair.before.id"
                                                        class="shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-100 cursor-pointer disabled:opacity-50"
                                                    >
                                                        Hapus
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!pair.before">
                                            <div class="aspect-video rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-3 text-center">
                                                <span class="text-xs italic text-slate-400">Belum ada foto sebelum</span>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Kanan: Sesudah #N --}}
                                    <div class="space-y-1.5">
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700" x-text="`Sesudah #${pair.index}`"></span>
                                        <template x-if="pair.after">
                                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 overflow-hidden flex flex-col">
                                                <button
                                                    type="button"
                                                    @click="openPreview(pair.after.image_url, `Foto Sesudah #${pair.index}`, pair.after.description)"
                                                    class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in"
                                                >
                                                    <img :src="pair.after.image_url" :alt="pair.after.description || `Foto Sesudah #${pair.index}`" class="h-full w-full object-cover">
                                                </button>
                                                <div class="p-2.5 flex items-start justify-between gap-2 bg-white border-t border-slate-100">
                                                    <div class="flex-1 min-w-0 space-y-1">
                                                        <p class="text-xs text-slate-700 break-words" x-text="pair.after.description || 'Tanpa keterangan'"></p>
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
                                                    <button
                                                        type="button"
                                                        @click="deleteUploadedEvidence(pair.after.id)"
                                                        :disabled="deletingEvidenceId === pair.after.id"
                                                        class="shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-100 cursor-pointer disabled:opacity-50"
                                                    >
                                                        Hapus
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!pair.after">
                                            <div class="aspect-video rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-3 text-center">
                                                <span class="text-xs italic text-slate-400">Belum ada foto sesudah</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Area Upload Baru: Pasangan Before & After Berdampingan (Mengikuti Checklist Pekerjaan) --}}
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Upload Pasangan Foto Baru</p>
                            <span x-show="activeTask.checklists && activeTask.checklists.length > 0" class="text-[11px] text-slate-500">Pilih item checklist untuk tiap pasangan foto</span>
                        </div>

                        <div
                            x-show="activeTask.checklists && activeTask.checklists.length > 0"
                            class="rounded-xl border border-indigo-200/80 bg-indigo-50/40 p-2.5 space-y-1.5"
                        >
                            <p class="text-[11px] font-semibold text-indigo-900">Tambah Pasangan Foto per Checklist:</p>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(cl, clIdx) in (activeTask.checklists || [])" :key="`quick-add-cl-${cl.id}`">
                                    <button
                                        type="button"
                                        @click="addPairDraft(cl.id)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-600 hover:text-white px-2.5 py-1 text-[11px] font-medium text-indigo-800 transition-colors cursor-pointer"
                                    >
                                        <span>+</span>
                                        <span class="truncate max-w-[200px]" x-text="`${clIdx + 1}. ${cl.label}`"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <template x-for="(pair, idx) in pairDrafts" :key="pair.uid">
                            <div class="rounded-xl border border-blue-200/90 bg-white p-3 space-y-2.5 shadow-2xs">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                    <span class="text-xs font-bold text-slate-800" x-text="getDraftPairTitle(pair, idx)"></span>
                                    <div class="flex items-center gap-2">
                                        <select
                                            x-show="activeTask.checklists && activeTask.checklists.length > 0"
                                            x-model="pair.taskChecklistId"
                                            aria-label="Pilih Checklist Pekerjaan"
                                            class="rounded-lg border border-slate-300 bg-slate-50 px-2 py-1 text-[11px] font-medium text-slate-800 focus:border-blue-500 focus:outline-none max-w-[210px]"
                                        >
                                            <option value="">Umum (Semua Checklist)</option>
                                            <template x-for="(cl, clIdx) in (activeTask.checklists || [])" :key="`opt-cl-${pair.uid}-${cl.id}`">
                                                <option :value="String(cl.id)" x-text="`${clIdx + 1}. ${cl.label}`"></option>
                                            </template>
                                        </select>
                                        <button
                                            type="button"
                                            x-show="pairDrafts.length > 1 || pair.beforeFile || pair.afterFile"
                                            @click="removePairDraft(pair.uid)"
                                            class="text-[11px] font-semibold text-rose-600 hover:text-rose-800 cursor-pointer"
                                        >
                                            Hapus Pasangan
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    {{-- Slot Kiri: Foto Sebelum --}}
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between">
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">Foto Sebelum</span>
                                            <button
                                                type="button"
                                                x-show="pair.beforePreviewUrl"
                                                @click="clearPairSlot(pair.uid, 'before')"
                                                class="text-[11px] font-medium text-rose-600 hover:text-rose-800 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </div>

                                        <template x-if="pair.beforePreviewUrl">
                                            <div class="space-y-2">
                                                <div class="relative rounded-xl overflow-hidden border border-slate-200 aspect-video bg-slate-100">
                                                    <img :src="pair.beforePreviewUrl" alt="Preview Foto Sebelum" class="h-full w-full object-cover">
                                                    <label class="absolute bottom-2 right-2 rounded-lg bg-slate-900/75 hover:bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer">
                                                        Ganti Foto
                                                        <input type="file" accept="image/*" class="hidden" @change="onPairFileSelected(pair.uid, 'before', $event)">
                                                    </label>
                                                </div>
                                                <input
                                                    type="text"
                                                    x-model="pair.beforeDescription"
                                                    maxlength="500"
                                                    placeholder="Deskripsi foto sebelum (opsional)..."
                                                    class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900 focus:border-blue-500 focus:outline-none"
                                                >
                                            </div>
                                        </template>

                                        <template x-if="!pair.beforePreviewUrl">
                                            <label class="flex flex-col items-center justify-center gap-1.5 aspect-video rounded-xl border-2 border-dashed border-slate-300 hover:border-blue-400 bg-slate-50/70 px-3 py-4 text-center text-xs font-semibold text-slate-600 hover:text-blue-700 transition-colors cursor-pointer">
                                                <svg class="h-5 w-5" :class="{ 'animate-pulse text-blue-600': pair.beforeProcessing }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                                </svg>
                                                <span x-text="pair.beforeProcessing ? 'Memproses GPS & Geo-Tag...' : 'Pilih Foto Sebelum'"></span>
                                                <input type="file" accept="image/*" class="hidden" :disabled="pair.beforeProcessing" @change="onPairFileSelected(pair.uid, 'before', $event)">
                                            </label>
                                        </template>
                                    </div>

                                    {{-- Slot Kanan: Foto Sesudah --}}
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between">
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Foto Sesudah</span>
                                            <button
                                                type="button"
                                                x-show="pair.afterPreviewUrl"
                                                @click="clearPairSlot(pair.uid, 'after')"
                                                class="text-[11px] font-medium text-rose-600 hover:text-rose-800 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </div>

                                        <template x-if="pair.afterPreviewUrl">
                                            <div class="space-y-2">
                                                <div class="relative rounded-xl overflow-hidden border border-slate-200 aspect-video bg-slate-100">
                                                    <img :src="pair.afterPreviewUrl" alt="Preview Foto Sesudah" class="h-full w-full object-cover">
                                                    <label class="absolute bottom-2 right-2 rounded-lg bg-slate-900/75 hover:bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer">
                                                        Ganti Foto
                                                        <input type="file" accept="image/*" class="hidden" @change="onPairFileSelected(pair.uid, 'after', $event)">
                                                    </label>
                                                </div>
                                                <input
                                                    type="text"
                                                    x-model="pair.afterDescription"
                                                    maxlength="500"
                                                    placeholder="Deskripsi foto sesudah (opsional)..."
                                                    class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900 focus:border-emerald-500 focus:outline-none"
                                                >
                                            </div>
                                        </template>

                                        <template x-if="!pair.afterPreviewUrl">
                                            <label class="flex flex-col items-center justify-center gap-1.5 aspect-video rounded-xl border-2 border-dashed border-slate-300 hover:border-emerald-500 bg-slate-50/70 px-3 py-4 text-center text-xs font-semibold text-slate-600 hover:text-emerald-700 transition-colors cursor-pointer">
                                                <svg class="h-5 w-5" :class="{ 'animate-pulse text-emerald-600': pair.afterProcessing }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                                </svg>
                                                <span x-text="pair.afterProcessing ? 'Memproses GPS & Geo-Tag...' : 'Pilih Foto Sesudah'"></span>
                                                <input type="file" accept="image/*" class="hidden" :disabled="pair.afterProcessing" @change="onPairFileSelected(pair.uid, 'after', $event)">
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <button
                                type="button"
                                @click="addPairDraft()"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-blue-400 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:text-blue-700 transition-colors cursor-pointer"
                            >
                                <span>+ Tambah Pasangan Foto</span>
                            </button>

                            <button
                                type="button"
                                x-show="hasDraftFiles"
                                @click="uploadAllDrafts()"
                                :disabled="uploadingDrafts || submittingTask"
                                class="flex-1 rounded-xl bg-slate-800 hover:bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition-colors cursor-pointer disabled:opacity-50"
                            >
                                <span x-text="uploadingDrafts ? 'Mengunggah Semua Draft...' : `Upload Semua Draft (${draftBeforeCount} Before, ${draftAfterCount} After)`"></span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- PEMAKAIAN MATERIAL / SPAREPART & BIAYA (OPSIONAL) --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Pemakaian Material / Sparepart &amp; Biaya (Opsional)</h4>
                            <p class="text-[11px] text-slate-500">Catat material, sparepart, atau jasa yang digunakan saat perbaikan.</p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums"
                            :class="getTotalMaterialCost(activeTask) > 0 ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700'"
                            x-text="formatRupiah(getTotalMaterialCost(activeTask))"
                        ></span>
                    </div>

                    {{-- Daftar Material Terinput --}}
                    <div x-show="activeTask.materials && activeTask.materials.length > 0" class="space-y-2">
                        <template x-for="mat in (activeTask.materials || [])" :key="`active-mat-${mat.id}`">
                            <div class="rounded-xl border border-slate-200 bg-white p-3 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <p class="text-xs sm:text-sm font-semibold text-slate-900 break-words" x-text="mat.name"></p>
                                    <p class="text-[11px] text-slate-600 tabular-nums">
                                        <span x-text="`${Number(mat.quantity)} ${mat.unit}`"></span>
                                        <span> &times; </span>
                                        <span x-text="formatRupiah(mat.unit_cost)"></span>
                                    </p>
                                    <p x-show="mat.notes" class="text-[11px] text-slate-500 italic break-words" x-text="mat.notes"></p>
                                </div>
                                <div class="shrink-0 flex flex-col items-end gap-1.5">
                                    <span class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums" x-text="formatRupiah(getMaterialSubtotal(mat))"></span>
                                    <button
                                        type="button"
                                        @click="deleteMaterial(mat.id)"
                                        :disabled="deletingMaterialId === mat.id"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-100 cursor-pointer disabled:opacity-50"
                                    >
                                        <span x-text="deletingMaterialId === mat.id ? 'Menghapus...' : 'Hapus'"></span>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <div class="flex items-center justify-between rounded-xl border border-indigo-200 bg-indigo-50/70 px-3.5 py-2 text-xs font-bold text-indigo-900">
                            <span>Total Biaya Material</span>
                            <span class="tabular-nums" x-text="formatRupiah(getTotalMaterialCost(activeTask))"></span>
                        </div>
                    </div>

                    {{-- Form Tambah Cepat Material --}}
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-3 space-y-2.5">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                            <div class="sm:col-span-6">
                                <label for="mat_name" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Nama Material / Jasa <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="mat_name"
                                    type="text"
                                    x-model="materialForm.name"
                                    placeholder="Contoh: Lampu LED 18W / Freon R32"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                                <p x-show="materialErrors.name" x-text="materialErrors.name?.[0]" class="mt-0.5 text-[11px] text-rose-600"></p>
                            </div>

                            <div class="grid grid-cols-2 sm:col-span-3 gap-2">
                                <div>
                                    <label for="mat_qty" class="block text-[11px] font-semibold text-slate-700 mb-1">Qty</label>
                                    <input
                                        id="mat_qty"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        x-model="materialForm.quantity"
                                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                    >
                                    <p x-show="materialErrors.quantity" x-text="materialErrors.quantity?.[0]" class="mt-0.5 text-[11px] text-rose-600"></p>
                                </div>
                                <div>
                                    <label for="mat_unit" class="block text-[11px] font-semibold text-slate-700 mb-1">Satuan</label>
                                    <select
                                        id="mat_unit"
                                        x-model="materialForm.unit"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-blue-500 focus:outline-none"
                                    >
                                        <option value="pcs">pcs</option>
                                        <option value="unit">unit</option>
                                        <option value="meter">meter</option>
                                        <option value="liter">liter</option>
                                        <option value="set">set</option>
                                        <option value="paket">paket</option>
                                    </select>
                                </div>
                            </div>

                            <div class="sm:col-span-3">
                                <label for="mat_cost" class="block text-[11px] font-semibold text-slate-700 mb-1">Harga Satuan (Rp)</label>
                                <input
                                    id="mat_cost"
                                    type="number"
                                    min="0"
                                    step="100"
                                    x-model="materialForm.unit_cost"
                                    placeholder="0"
                                    class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                                <p x-show="materialErrors.unit_cost" x-text="materialErrors.unit_cost?.[0]" class="mt-0.5 text-[11px] text-rose-600"></p>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <input
                                type="text"
                                x-model="materialForm.notes"
                                placeholder="Catatan material (opsional, misal: merk/ukuran)"
                                class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            >
                            <button
                                type="button"
                                @click="addMaterial()"
                                :disabled="addingMaterial"
                                class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition-colors cursor-pointer disabled:opacity-50 shrink-0"
                            >
                                <span x-text="addingMaterial ? 'Menyimpan...' : '+ Tambah Material'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Catatan Tambahan & Tombol Submit Selesai --}}
                <div class="space-y-3 pt-1">
                    <div>
                        <label for="submit_notes" class="block text-xs font-semibold text-slate-700 mb-1">
                            Catatan Tambahan Pekerjaan (Opsional)
                        </label>
                        <textarea
                            id="submit_notes"
                            x-model="submitNotes"
                            rows="2"
                            placeholder="Contoh: Area sudah bersih, lampu ruang rapat sudah diganti baru..."
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        ></textarea>
                    </div>

                    <div
                        x-show="activeTask.checklists && activeTask.checklists.length > 0 && hasUncheckedActiveChecklists"
                        class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800 flex items-start gap-2"
                    >
                        <svg class="h-4 w-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <span>
                            Masih ada item checklist yang belum dicentang (<strong x-text="`${activeChecklistSummary.checked}/${activeChecklistSummary.total}`"></strong> selesai). Pastikan seluruh langkah SOP sudah dikerjakan sebelum submit.
                        </span>
                    </div>

                    <button
                        type="button"
                        @click="submitActiveTask()"
                        :disabled="submittingTask || !canSubmitActiveTask"
                        class="w-full flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-3.5 text-sm sm:text-base font-bold text-white shadow-sm transition-colors cursor-pointer disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span x-text="submittingTask ? 'Mengirim ke Atasan...' : 'Submit Selesai (Minta Approval)'"></span>
                    </button>
                    <p x-show="!canSubmitActiveTask" class="text-center text-[11px] text-amber-700">
                        Lengkapi minimal 1 foto Before dan 1 foto After untuk mengirim approval.
                    </p>
                </div>
            </div>
        </section>
    </template>

    {{-- DAFTAR TUGAS PERLU PERBAIKAN (REVISION) --}}
    <section x-show="revisionTasks.length > 0" class="space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold uppercase tracking-wider text-orange-700 flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full bg-orange-500"></span>
                Perlu Perbaikan (<span x-text="revisionTasks.length"></span>)
            </h3>
        </div>

        <template x-for="task in revisionTasks" :key="task.id">
            <div class="rounded-2xl border-2 border-orange-300 bg-white p-4 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-[11px] font-bold text-orange-800">
                                Perlu Perbaikan
                            </span>
                            <span
                                class="text-[11px] font-medium text-slate-600"
                                x-show="task.scheduled_date_label || task.scheduled_date"
                                x-text="task.scheduled_date_label || formatDateDayLabel(task.scheduled_date)"
                            ></span>
                        </div>
                        <h4 class="mt-1.5 text-base font-bold text-slate-900" x-text="task.title"></h4>
                        <p class="text-xs text-slate-500 mt-0.5" x-show="task.location_name" x-text="task.location_name"></p>
                        <p class="mt-1 inline-flex items-center gap-1 rounded bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700" x-show="task.asset_name">
                            <svg class="h-3 w-3 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                            </svg>
                            <span x-text="task.asset_code ? `${task.asset_code} - ${task.asset_name}` : task.asset_name"></span>
                        </p>
                    </div>
                    <span class="shrink-0 text-xs font-semibold text-slate-600" x-text="`${task.estimated_minutes} mnt`"></span>
                </div>

                {{-- Banner Alasan Penolakan Atasan --}}
                <div class="rounded-xl border border-orange-200 bg-orange-50 p-3 text-xs sm:text-sm text-orange-950">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-orange-700 mb-0.5">Alasan Penolakan Atasan:</p>
                    <p class="whitespace-pre-line" x-text="task.rejection_reason || 'Mohon periksa kembali hasil pekerjaan.'"></p>
                </div>

                {{-- Checklist Read-Only (Revision) --}}
                <div
                    x-show="task.checklists && task.checklists.length > 0"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Checklist Pengerjaan</span>
                        <span
                            class="rounded-full bg-slate-200/80 px-2 py-0.5 text-[11px] font-bold text-slate-700 tabular-nums"
                            x-text="`${getChecklistSummary(task).checked} / ${getChecklistSummary(task).total}`"
                        ></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="item in (task.checklists || [])" :key="`rev-cl-${task.id}-${item.id}`">
                            <li class="flex items-start gap-2 text-xs">
                                <span
                                    class="mt-0.5 h-4 w-4 rounded border flex items-center justify-center shrink-0"
                                    :class="item.is_checked ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent'"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                </span>
                                <span :class="item.is_checked ? 'line-through text-slate-400' : 'text-slate-700'" x-text="item.label"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Material & Biaya Read-Only (Revision) --}}
                <div
                    x-show="task.materials && task.materials.length > 0"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Material &amp; Biaya</span>
                        <span class="text-xs font-bold text-indigo-700 tabular-nums" x-text="formatRupiah(getTotalMaterialCost(task))"></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="mat in (task.materials || [])" :key="`rev-mat-${task.id}-${mat.id}`">
                            <li class="flex items-center justify-between gap-2 text-xs text-slate-700 border-b border-slate-200/70 pb-1 last:border-b-0 last:pb-0">
                                <span class="truncate">
                                    <span class="font-medium" x-text="mat.name"></span>
                                    <span class="text-slate-500" x-text="`(${Number(mat.quantity)} ${mat.unit})`"></span>
                                </span>
                                <span class="shrink-0 font-semibold tabular-nums" x-text="formatRupiah(getMaterialSubtotal(mat))"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Pasangan Foto Apple-to-Apple (jika ada) --}}
                <div class="space-y-2" x-show="getEvidencePairs(task).length > 0">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Dokumentasi Foto Before &amp; After</p>
                    <template x-for="pair in getEvidencePairs(task)" :key="`rev-pair-${task.id}-${pair.index}`">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-2.5 space-y-2">
                            <span class="block text-[11px] font-bold text-slate-700" x-text="pair.label || `Pasangan #${pair.index}`"></span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div class="space-y-1">
                                    <span class="inline-flex rounded-full bg-slate-200/80 px-2 py-0.5 text-[10px] font-bold text-slate-700" x-text="`Sebelum #${pair.index}`"></span>
                                    <template x-if="pair.before">
                                        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                            <button type="button" @click="openPreview(pair.before.image_url, `Foto Sebelum #${pair.index} — ${task.title}`, pair.before.description)" class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in">
                                                <img :src="pair.before.image_url" :alt="pair.before.description || 'Foto Before'" class="h-full w-full object-cover">
                                            </button>
                                            <div class="px-2.5 py-1.5 bg-slate-50 border-t border-slate-100 space-y-1">
                                                <p class="text-[11px] text-slate-700" x-text="pair.before.description || 'Tanpa keterangan'"></p>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-500" x-show="(pair.before.latitude && pair.before.longitude) || pair.before.captured_at_formatted">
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
                                        <div class="aspect-video rounded-lg border border-dashed border-slate-300 bg-white flex items-center justify-center p-2 text-center">
                                            <span class="text-[11px] italic text-slate-400">Tidak ada foto sebelum</span>
                                        </div>
                                    </template>
                                </div>
                                <div class="space-y-1">
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700" x-text="`Sesudah #${pair.index}`"></span>
                                    <template x-if="pair.after">
                                        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                            <button type="button" @click="openPreview(pair.after.image_url, `Foto Sesudah #${pair.index} — ${task.title}`, pair.after.description)" class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in">
                                                <img :src="pair.after.image_url" :alt="pair.after.description || 'Foto After'" class="h-full w-full object-cover">
                                            </button>
                                            <div class="px-2.5 py-1.5 bg-slate-50 border-t border-slate-100 space-y-1">
                                                <p class="text-[11px] text-slate-700" x-text="pair.after.description || 'Tanpa keterangan'"></p>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-500" x-show="(pair.after.latitude && pair.after.longitude) || pair.after.captured_at_formatted">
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
                                        <div class="aspect-video rounded-lg border border-dashed border-slate-300 bg-white flex items-center justify-center p-2 text-center">
                                            <span class="text-[11px] italic text-slate-400">Tidak ada foto sesudah</span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <button
                    type="button"
                    @click="startTask(task.id)"
                    :disabled="Boolean(activeTask) || startingTaskId === task.id"
                    class="w-full rounded-xl bg-orange-600 hover:bg-orange-700 px-4 py-3 text-sm font-bold text-white shadow-xs transition-colors cursor-pointer disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed"
                >
                    <span x-text="startingTaskId === task.id ? 'Memulai...' : (activeTask ? 'Selesaikan Tugas Aktif Dahulu' : 'Mulai Kerja Ulang')"></span>
                </button>
            </div>
        </template>
    </section>

    {{-- DAFTAR TUGAS HARI INI (PENDING) --}}
    <section class="space-y-3">
        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-600">
            Tugas Menunggu (<span x-text="pendingTasks.length"></span>)
        </h3>

        <template x-if="pendingTasks.length === 0 && !activeTask && revisionTasks.length === 0">
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
                <p class="text-sm font-semibold text-slate-700">Tidak ada tugas menunggu saat ini.</p>
                <p class="mt-1 text-xs">Semua tugas hari ini sudah dikerjakan atau menunggu approval.</p>
            </div>
        </template>

        <template x-for="task in pendingTasks" :key="task.id">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                Pending
                            </span>
                            <span
                                class="inline-flex items-center gap-1 rounded-md bg-blue-50 border border-blue-100 px-2 py-0.5 text-[11px] font-medium text-blue-800"
                                x-show="task.scheduled_date_label || task.scheduled_date"
                                x-text="task.scheduled_date_label || formatDateDayLabel(task.scheduled_date)"
                            ></span>
                            <span
                                class="text-[11px] font-medium text-slate-500"
                                x-show="task.scheduled_start_time"
                                x-text="`Jam ${String(task.scheduled_start_time).slice(0, 5)} WIB`"
                            ></span>
                        </div>
                        <h4 class="text-base font-bold text-slate-900" x-text="task.title"></h4>
                        <p class="mt-0.5 text-xs text-slate-600 line-clamp-2" x-show="task.description" x-text="task.description"></p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700" x-text="`${task.estimated_minutes} mnt`"></span>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600" x-show="task.location_name || task.asset_name">
                    <span class="inline-flex items-center gap-1.5" x-show="task.location_name">
                        <svg class="h-4 w-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span x-text="task.location_name"></span>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-medium text-indigo-700" x-show="task.asset_name">
                        <svg class="h-3.5 w-3.5 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                        </svg>
                        <span x-text="task.asset_code ? `${task.asset_code} - ${task.asset_name}` : task.asset_name"></span>
                    </span>
                </div>

                {{-- Checklist Read-Only (Pending) --}}
                <div
                    x-show="task.checklists && task.checklists.length > 0"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Checklist Pengerjaan</span>
                        <span
                            class="rounded-full bg-slate-200/80 px-2 py-0.5 text-[11px] font-bold text-slate-700 tabular-nums"
                            x-text="`${getChecklistSummary(task).checked} / ${getChecklistSummary(task).total}`"
                        ></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="item in (task.checklists || [])" :key="`pend-cl-${task.id}-${item.id}`">
                            <li class="flex items-start gap-2 text-xs">
                                <span
                                    class="mt-0.5 h-4 w-4 rounded border flex items-center justify-center shrink-0"
                                    :class="item.is_checked ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent'"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                </span>
                                <span :class="item.is_checked ? 'line-through text-slate-400' : 'text-slate-700'" x-text="item.label"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                <button
                    type="button"
                    @click="startTask(task.id)"
                    :disabled="Boolean(activeTask) || startingTaskId === task.id"
                    class="w-full flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-3 text-sm font-bold text-white shadow-xs transition-colors cursor-pointer disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                    </svg>
                    <span x-text="startingTaskId === task.id ? 'Memulai...' : (activeTask ? 'Selesaikan Tugas Aktif Dahulu' : 'Mulai Kerja')"></span>
                </button>
            </div>
        </template>
    </section>

    {{-- MENUNGGU APPROVAL ATASAN --}}
    <section x-show="waitingApprovalTasks.length > 0" class="space-y-2.5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700">
            Menunggu Approval Atasan (<span x-text="waitingApprovalTasks.length"></span>)
        </h3>
        <template x-for="task in waitingApprovalTasks" :key="task.id">
            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <p class="text-sm font-semibold text-slate-900 truncate" x-text="task.title"></p>
                            <span
                                x-show="task.is_qr_verified || task.start_qr_verified"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-700"
                            >
                                QR Terverifikasi
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 truncate" x-text="task.location_name || '-'"></p>
                    </div>
                    <span class="shrink-0 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                        Menunggu Approval
                    </span>
                </div>

                {{-- Checklist Read-Only (Waiting Approval) --}}
                <div
                    x-show="task.checklists && task.checklists.length > 0"
                    class="rounded-xl border border-amber-200/80 bg-white p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Checklist Pengerjaan</span>
                        <span
                            class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800 tabular-nums"
                            x-text="`${getChecklistSummary(task).checked} / ${getChecklistSummary(task).total}`"
                        ></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="item in (task.checklists || [])" :key="`wait-cl-${task.id}-${item.id}`">
                            <li class="flex items-start gap-2 text-xs">
                                <span
                                    class="mt-0.5 h-4 w-4 rounded border flex items-center justify-center shrink-0"
                                    :class="item.is_checked ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent'"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                </span>
                                <span :class="item.is_checked ? 'line-through text-slate-400' : 'text-slate-700'" x-text="item.label"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Material & Biaya Read-Only (Waiting Approval) --}}
                <div
                    x-show="task.materials && task.materials.length > 0"
                    class="rounded-xl border border-amber-200/80 bg-white p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Material &amp; Biaya</span>
                        <span class="text-xs font-bold text-indigo-700 tabular-nums" x-text="formatRupiah(getTotalMaterialCost(task))"></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="mat in (task.materials || [])" :key="`wait-mat-${task.id}-${mat.id}`">
                            <li class="flex items-center justify-between gap-2 text-xs text-slate-700 border-b border-slate-100 pb-1 last:border-b-0 last:pb-0">
                                <span class="truncate">
                                    <span class="font-medium" x-text="mat.name"></span>
                                    <span class="text-slate-500" x-text="`(${Number(mat.quantity)} ${mat.unit})`"></span>
                                </span>
                                <span class="shrink-0 font-semibold tabular-nums" x-text="formatRupiah(getMaterialSubtotal(mat))"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Pasangan Foto Apple-to-Apple --}}
                <div class="space-y-2" x-show="getEvidencePairs(task).length > 0">
                    <template x-for="pair in getEvidencePairs(task)" :key="`wait-pair-${task.id}-${pair.index}`">
                        <div class="rounded-xl border border-amber-200/80 bg-white p-2.5 space-y-2">
                            <span class="block text-[11px] font-bold text-slate-700" x-text="pair.label || `Pasangan #${pair.index}`"></span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div class="space-y-1">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700" x-text="`Sebelum #${pair.index}`"></span>
                                    <template x-if="pair.before">
                                        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                            <button type="button" @click="openPreview(pair.before.image_url, `Foto Sebelum #${pair.index} — ${task.title}`, pair.before.description)" class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in">
                                                <img :src="pair.before.image_url" :alt="pair.before.description || 'Foto Before'" class="h-full w-full object-cover">
                                            </button>
                                            <div class="px-2.5 py-1.5 bg-slate-50 border-t border-slate-100 space-y-1">
                                                <p class="text-[11px] text-slate-700" x-text="pair.before.description || 'Tanpa keterangan'"></p>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-500" x-show="(pair.before.latitude && pair.before.longitude) || pair.before.captured_at_formatted">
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
                                        <div class="aspect-video rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-2 text-center">
                                            <span class="text-[11px] italic text-slate-400">Tidak ada foto sebelum</span>
                                        </div>
                                    </template>
                                </div>
                                <div class="space-y-1">
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700" x-text="`Sesudah #${pair.index}`"></span>
                                    <template x-if="pair.after">
                                        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                            <button type="button" @click="openPreview(pair.after.image_url, `Foto Sesudah #${pair.index} — ${task.title}`, pair.after.description)" class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in">
                                                <img :src="pair.after.image_url" :alt="pair.after.description || 'Foto After'" class="h-full w-full object-cover">
                                            </button>
                                            <div class="px-2.5 py-1.5 bg-slate-50 border-t border-slate-100 space-y-1">
                                                <p class="text-[11px] text-slate-700" x-text="pair.after.description || 'Tanpa keterangan'"></p>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-500" x-show="(pair.after.latitude && pair.after.longitude) || pair.after.captured_at_formatted">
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
                                        <div class="aspect-video rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-2 text-center">
                                            <span class="text-[11px] italic text-slate-400">Tidak ada foto sesudah</span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </section>

    {{-- SELESAI HARI INI --}}
    <section x-show="completedTodayTasks.length > 0" class="space-y-2.5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-700">
            Selesai Hari Ini (<span x-text="completedTodayTasks.length"></span>)
        </h3>
        <template x-for="task in completedTodayTasks" :key="task.id">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <p class="text-sm font-semibold text-slate-900 truncate" x-text="task.title"></p>
                            <span
                                x-show="task.is_qr_verified || task.start_qr_verified"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-100 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-800"
                            >
                                QR Terverifikasi
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 truncate" x-text="task.location_name || '-'"></p>
                    </div>
                    <span class="shrink-0 inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">
                        Selesai
                    </span>
                </div>

                {{-- Checklist Read-Only (Completed) --}}
                <div
                    x-show="task.checklists && task.checklists.length > 0"
                    class="rounded-xl border border-emerald-200/80 bg-white p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Checklist Pengerjaan</span>
                        <span
                            class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-800 tabular-nums"
                            x-text="`${getChecklistSummary(task).checked} / ${getChecklistSummary(task).total}`"
                        ></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="item in (task.checklists || [])" :key="`done-cl-${task.id}-${item.id}`">
                            <li class="flex items-start gap-2 text-xs">
                                <span
                                    class="mt-0.5 h-4 w-4 rounded border flex items-center justify-center shrink-0"
                                    :class="item.is_checked ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent'"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                </span>
                                <span :class="item.is_checked ? 'line-through text-slate-400' : 'text-slate-700'" x-text="item.label"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Material & Biaya Read-Only (Completed) --}}
                <div
                    x-show="task.materials && task.materials.length > 0"
                    class="rounded-xl border border-emerald-200/80 bg-white p-3 space-y-2"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Material &amp; Biaya</span>
                        <span class="text-xs font-bold text-indigo-700 tabular-nums" x-text="formatRupiah(getTotalMaterialCost(task))"></span>
                    </div>
                    <ul class="space-y-1.5">
                        <template x-for="mat in (task.materials || [])" :key="`done-mat-${task.id}-${mat.id}`">
                            <li class="flex items-center justify-between gap-2 text-xs text-slate-700 border-b border-slate-100 pb-1 last:border-b-0 last:pb-0">
                                <span class="truncate">
                                    <span class="font-medium" x-text="mat.name"></span>
                                    <span class="text-slate-500" x-text="`(${Number(mat.quantity)} ${mat.unit})`"></span>
                                </span>
                                <span class="shrink-0 font-semibold tabular-nums" x-text="formatRupiah(getMaterialSubtotal(mat))"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Pasangan Foto Apple-to-Apple --}}
                <div class="space-y-2" x-show="getEvidencePairs(task).length > 0">
                    <template x-for="pair in getEvidencePairs(task)" :key="`done-pair-${task.id}-${pair.index}`">
                        <div class="rounded-xl border border-emerald-200/80 bg-white p-2.5 space-y-2">
                            <span class="block text-[11px] font-bold text-slate-700" x-text="pair.label || `Pasangan #${pair.index}`"></span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div class="space-y-1">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700" x-text="`Sebelum #${pair.index}`"></span>
                                    <template x-if="pair.before">
                                        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                            <button type="button" @click="openPreview(pair.before.image_url, `Foto Sebelum #${pair.index} — ${task.title}`, pair.before.description)" class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in">
                                                <img :src="pair.before.image_url" :alt="pair.before.description || 'Foto Before'" class="h-full w-full object-cover">
                                            </button>
                                            <div class="px-2.5 py-1.5 bg-slate-50 border-t border-slate-100 space-y-1">
                                                <p class="text-[11px] text-slate-700" x-text="pair.before.description || 'Tanpa keterangan'"></p>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-500" x-show="(pair.before.latitude && pair.before.longitude) || pair.before.captured_at_formatted">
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
                                        <div class="aspect-video rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-2 text-center">
                                            <span class="text-[11px] italic text-slate-400">Tidak ada foto sebelum</span>
                                        </div>
                                    </template>
                                </div>
                                <div class="space-y-1">
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700" x-text="`Sesudah #${pair.index}`"></span>
                                    <template x-if="pair.after">
                                        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                            <button type="button" @click="openPreview(pair.after.image_url, `Foto Sesudah #${pair.index} — ${task.title}`, pair.after.description)" class="block w-full aspect-video bg-slate-100 overflow-hidden cursor-zoom-in">
                                                <img :src="pair.after.image_url" :alt="pair.after.description || 'Foto After'" class="h-full w-full object-cover">
                                            </button>
                                            <div class="px-2.5 py-1.5 bg-slate-50 border-t border-slate-100 space-y-1">
                                                <p class="text-[11px] text-slate-700" x-text="pair.after.description || 'Tanpa keterangan'"></p>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-500" x-show="(pair.after.latitude && pair.after.longitude) || pair.after.captured_at_formatted">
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
                                        <div class="aspect-video rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-2 text-center">
                                            <span class="text-[11px] italic text-slate-400">Tidak ada foto sesudah</span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </section>

    {{-- Lightbox Preview Foto --}}
    <div
        x-show="previewUrl"
        x-cloak
        x-transition.opacity
        @click="previewUrl = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 backdrop-blur-xs p-4"
    >
        <div @click.stop class="relative max-w-3xl w-full rounded-2xl bg-slate-900 overflow-hidden shadow-2xl border border-slate-700">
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

    {{-- Modal Pemindai QR Kamera HP & Input Manual --}}
    <div
        x-show="qrModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 backdrop-blur-xs p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="qr-scanner-modal-title"
    >
        <div
            @click.outside="closeQrScanner()"
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden max-h-[92vh] flex flex-col"
        >
            {{-- Header Modal --}}
            <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 bg-slate-50">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 shrink-0">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="qr-scanner-modal-title" class="text-sm font-bold text-slate-900">Scan QR Lokasi / Aset</h3>
                        <p class="text-[11px] text-slate-500 truncate">Arahkan kamera ke stiker QR di lokasi atau aset</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeQrScanner()"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 cursor-pointer"
                    aria-label="Tutup pemindai QR"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Isi Modal --}}
            <div class="p-4 space-y-4 overflow-y-auto">
                {{-- Viewport Kamera (sembunyi jika sudah ada hasil lookup) --}}
                <div x-show="!qrLookupResult" class="space-y-3">
                    <div class="relative rounded-xl overflow-hidden bg-slate-900 border border-slate-200 min-h-[220px] flex items-center justify-center">
                        <div id="my-tasks-qr-reader" class="w-full"></div>

                        <div
                            x-show="qrScannerStarting"
                            class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900/80 text-white text-xs gap-2 p-4 text-center"
                        >
                            <svg class="h-6 w-6 animate-spin text-indigo-400" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span>Mengaktifkan kamera belakang...</span>
                        </div>

                        <div
                            x-show="!qrScannerStarting && qrCameraError"
                            class="p-4 text-center space-y-2"
                        >
                            <p class="text-xs text-amber-200 leading-relaxed" x-text="qrCameraError"></p>
                            <button
                                type="button"
                                @click="startQrCamera()"
                                class="inline-flex items-center gap-1 rounded-lg bg-white/10 hover:bg-white/20 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer"
                            >
                                Coba Kamera Lagi
                            </button>
                        </div>
                    </div>

                    {{-- Fallback Input Manual Kode QR --}}
                    <form @submit.prevent="submitManualQr()" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                        <label for="qr_manual_input" class="block text-xs font-semibold text-slate-700">
                            Input Manual Kode QR (Fallback Desktop / Tanpa Kamera)
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                id="qr_manual_input"
                                type="text"
                                x-model="qrManualCode"
                                placeholder="Contoh: LOC-1 atau AST-001"
                                class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            >
                            <button
                                type="submit"
                                :disabled="qrLookupLoading"
                                class="shrink-0 rounded-lg bg-slate-800 hover:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer disabled:opacity-50"
                            >
                                <span x-text="qrLookupLoading ? 'Cek...' : 'Verifikasi'"></span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Loading Lookup --}}
                <div x-show="qrLookupLoading" class="rounded-xl border border-indigo-200 bg-indigo-50 p-3 text-xs font-medium text-indigo-800 text-center">
                    Memeriksa kode QR...
                </div>

                {{-- Error Lookup --}}
                <div x-show="qrLookupError" class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 flex items-start justify-between gap-2">
                    <span x-text="qrLookupError"></span>
                    <button
                        type="button"
                        @click="resetQrScan()"
                        class="shrink-0 font-semibold underline hover:text-rose-900 cursor-pointer"
                    >
                        Scan Ulang
                    </button>
                </div>

                {{-- Hasil Lookup: ASET --}}
                <template x-if="qrLookupResult && qrLookupResult.type === 'asset'">
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-bold text-indigo-800">
                                    Aset Terdeteksi
                                </span>
                                <h4 class="mt-1.5 text-base font-bold text-slate-900" x-text="qrLookupResult.asset?.name || '-'"></h4>
                                <p class="text-xs font-mono font-semibold text-indigo-700" x-text="qrLookupResult.asset?.code || ''"></p>
                            </div>
                        </div>

                        <div class="text-xs text-slate-600 space-y-1">
                            <p x-show="qrLookupResult.asset?.location_name">
                                Lokasi: <strong class="text-slate-800" x-text="qrLookupResult.asset?.location_name"></strong>
                            </p>
                            <p x-show="qrLookupResult.asset?.category">
                                Kategori: <strong class="text-slate-800" x-text="qrLookupResult.asset?.category"></strong>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <a
                                :href="qrLookupResult.asset?.url || `/assets/${qrLookupResult.asset?.id}`"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors"
                            >
                                <span>Buka Riwayat Aset</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                            <button
                                type="button"
                                @click="resetQrScan()"
                                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                            >
                                Scan Ulang
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Hasil Lookup: LOKASI --}}
                <template x-if="qrLookupResult && qrLookupResult.type === 'location'">
                    <div class="space-y-3">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Lokasi Terverifikasi</span>
                                </span>
                                <h4 class="mt-1 text-base font-bold text-slate-900 truncate" x-text="qrLookupResult.location?.name || 'Lokasi'"></h4>
                            </div>
                            <button
                                type="button"
                                @click="resetQrScan()"
                                class="shrink-0 rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 cursor-pointer"
                            >
                                Scan Ulang
                            </button>
                        </div>

                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                Tugas Pending di Lokasi Ini (<span x-text="qrLocationTasks.length"></span>)
                            </p>

                            <template x-if="qrLocationTasks.length === 0">
                                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-xs text-slate-500">
                                    Tidak ada tugas pending untuk Anda di lokasi ini saat ini.
                                </div>
                            </template>

                            <template x-for="task in qrLocationTasks" :key="`qr-loc-task-${task.id}`">
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2.5 shadow-2xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h5 class="text-sm font-bold text-slate-900" x-text="task.title"></h5>
                                            <p class="text-xs text-slate-500 mt-0.5" x-show="task.scheduled_start_time" x-text="`Jam ${String(task.scheduled_start_time).slice(0, 5)} WIB`"></p>
                                        </div>
                                        <span class="shrink-0 rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700" x-text="`${task.estimated_minutes} mnt`"></span>
                                    </div>

                                    <button
                                        type="button"
                                        @click="startTask(task.id, qrScannedCode)"
                                        :disabled="Boolean(activeTask) || startingTaskId === task.id"
                                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors cursor-pointer disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span x-text="startingTaskId === task.id ? 'Memulai...' : (activeTask ? 'Selesaikan Tugas Aktif Dahulu' : 'Mulai Kerja (QR Terverifikasi)')"></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
