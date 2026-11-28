@extends('layouts.app')

@section('title', 'Matriks Jadwal Tetap')
@section('header', 'Matriks Jadwal Tetap per Tanggal')

@section('header-actions')
    <a
        href="{{ route('fixed-schedules.index') }}"
        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors"
    >
        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        <span>Template Jadwal Rutin</span>
    </a>
@endsection

@section('content')
<div
    x-data="scheduleMatrix(@js($initialMatrix ?? null))"
    x-cloak
    @keydown.escape.window="createModalOpen = false; editModalOpen = false"
    class="space-y-4"
>
    {{-- Tab Navigasi Mode Tampilan --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-2xs self-start">
            <a
                href="{{ route('fixed-schedules.index') }}"
                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs sm:text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors"
            >
                <span>Template Jadwal Rutin</span>
            </a>
            <a
                href="{{ \Illuminate\Support\Facades\Route::has('fixed-schedules.matrix') ? route('fixed-schedules.matrix') : url('/fixed-schedules/matrix') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-white shadow-xs"
            >
                <span>Tampilan Matriks per Tanggal</span>
            </a>
        </div>

        {{-- Legenda Status --}}
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                Pending
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                Berjalan
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                Selesai
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-slate-400"></span>
                Dibatalkan
            </span>
        </div>
    </div>

    {{-- Toolbar Kontrol Matriks --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            {{-- Navigasi Tanggal & Rentang Hari --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-lg border border-slate-300 bg-white overflow-hidden shadow-2xs">
                    <button
                        type="button"
                        @click="shiftDate(-days)"
                        :disabled="isLoading"
                        class="px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 border-r border-slate-200 transition-colors cursor-pointer disabled:opacity-50"
                        title="Periode sebelumnya"
                    >
                        &lsaquo; Sebelumnya
                    </button>
                    <button
                        type="button"
                        @click="goToday()"
                        :disabled="isLoading"
                        class="px-3 py-2 text-xs sm:text-sm font-semibold text-blue-700 bg-blue-50/60 hover:bg-blue-100/70 border-r border-slate-200 transition-colors cursor-pointer disabled:opacity-50"
                    >
                        Hari Ini
                    </button>
                    <button
                        type="button"
                        @click="shiftDate(days)"
                        :disabled="isLoading"
                        class="px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-50"
                        title="Periode berikutnya"
                    >
                        Berikutnya &rsaquo;
                    </button>
                </div>

                {{-- Pilih Rentang 7 Hari s.d. 1 Tahun --}}
                <div class="inline-flex flex-wrap items-center gap-0.5 rounded-lg border border-slate-200 bg-slate-100 p-0.5" role="group" aria-label="Rentang tampilan">
                    <template x-for="opt in [
                        { days: 7, label: '7 Hari' },
                        { days: 14, label: '14 Hari' },
                        { days: 30, label: '30 Hari' },
                        { days: 90, label: '3 Bulan' },
                        { days: 180, label: '6 Bulan' },
                        { days: 365, label: '1 Tahun' },
                    ]" :key="opt.days">
                        <button
                            type="button"
                            @click="setRange(opt.days)"
                            :disabled="isLoading"
                            :class="days === opt.days ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                            class="rounded-md px-2.5 py-1.5 text-xs whitespace-nowrap transition-all cursor-pointer disabled:opacity-50"
                            x-text="opt.label"
                        ></button>
                    </template>
                </div>

                <span
                    x-show="rangeLabel"
                    class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700"
                    x-text="rangeLabel"
                ></span>
            </div>

            {{-- Filter Divisi, Search & Sync Template --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <div class="relative flex-1 sm:w-52">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        type="search"
                        x-model="search"
                        @input.debounce.350ms="fetchMatrix(false)"
                        placeholder="Cari manpower..."
                        aria-label="Cari Manpower"
                        class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                <select
                    x-model="division"
                    @change="fetchMatrix(false)"
                    aria-label="Filter Divisi"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                    <option value="">Semua Divisi</option>
                    <template x-for="div in divisions" :key="div">
                        <option :value="div" x-text="div"></option>
                    </template>
                </select>

                <select
                    x-model="locationId"
                    @change="fetchMatrix(false)"
                    aria-label="Filter Lokasi"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                    <option value="">Semua Lokasi</option>
                    @foreach ($locations ?? [] as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                    @endforeach
                </select>

                <button
                    type="button"
                    @click="syncTemplates()"
                    :disabled="isSyncing || isLoading"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 transition-colors cursor-pointer disabled:opacity-60"
                >
                    <svg class="h-4 w-4" :class="{ 'animate-spin': isSyncing }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span x-text="isSyncing ? 'Menyinkronkan...' : 'Sinkronkan Template Rutin'"></span>
                </button>
            </div>
        </div>

        <p class="text-xs text-slate-500">
            Tip: Klik langsung pada kolom tanggal di baris manpower mana saja untuk mengisi tugas tetap baru, atau klik tugas yang sudah ada untuk mengubah/memindahkan jadwal.
        </p>
    </div>

    {{-- Error State --}}
    <div
        x-show="errorMessage"
        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-center justify-between gap-3"
    >
        <span x-text="errorMessage"></span>
        <button
            type="button"
            @click="fetchMatrix(false)"
            class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer"
        >
            Coba Lagi
        </button>
    </div>

    {{-- Tabel Matriks Jadwal Tetap --}}
    <div class="relative rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        {{-- Loading Overlay --}}
        <div
            x-show="isLoading"
            class="absolute inset-0 z-40 bg-white/70 backdrop-blur-[1px] flex items-center justify-center"
        >
            <div class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm">
                <svg class="h-4 w-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span>Memuat matriks jadwal...</span>
            </div>
        </div>

        <div class="overflow-auto max-h-[calc(100vh-13.5rem)]">
            <table class="min-w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th
                            scope="col"
                            class="sticky top-0 left-0 z-30 min-w-[220px] max-w-[240px] bg-slate-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-600 border-b border-r border-slate-200 shadow-[2px_2px_6px_-2px_rgba(15,23,42,0.08)]"
                        >
                            Manpower
                        </th>
                        <template x-for="dateObj in dates" :key="dateObj.date">
                            <th
                                scope="col"
                                class="sticky top-0 z-20 text-center border-b border-r border-slate-200 last:border-r-0 shadow-[0_2px_6px_-2px_rgba(15,23,42,0.06)] transition-colors"
                                :class="{
                                    'min-w-[136px] sm:min-w-[144px] px-2 py-2': days >= 90,
                                    'min-w-[155px] sm:min-w-[175px] px-3 py-2.5': days < 90,
                                    'bg-blue-50 text-blue-800': dateObj.is_today,
                                    'bg-slate-100 text-slate-500': !dateObj.is_today && dateObj.is_weekend,
                                    'bg-slate-50 text-slate-700': !dateObj.is_today && !dateObj.is_weekend,
                                }"
                            >
                                <div class="flex flex-col items-center leading-tight">
                                    <span
                                        class="text-[11px] font-semibold uppercase tracking-wide"
                                        :class="dateObj.is_today ? 'text-blue-600' : 'text-slate-400'"
                                        x-text="dateObj.day_short ?? dateObj.day_name ?? ''"
                                    ></span>
                                    <span
                                        class="mt-0.5 text-sm font-bold whitespace-nowrap"
                                        x-text="`${dateObj.day_num ?? dateObj.day_number ?? ''} ${dateObj.month_short ?? dateObj.month_name ?? ''}${days >= 90 && dateObj.date ? ' ' + String(dateObj.date).slice(0, 4) : ''}`.trim()"
                                    ></span>
                                    <span
                                        x-show="dateObj.is_today"
                                        class="mt-1 inline-flex items-center rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-semibold text-white"
                                    >
                                        Hari Ini
                                    </span>
                                </div>
                            </th>
                        </template>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    <template x-for="mp in manpowers" :key="mp.id">
                        <tr class="group/row">
                            {{-- Kolom Sticky Manpower --}}
                            <td class="sticky left-0 z-10 bg-white group-hover/row:bg-slate-50 px-4 py-3 align-top border-r border-slate-200 shadow-[2px_0_6px_-2px_rgba(15,23,42,0.06)] transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-8 w-8 rounded-full bg-slate-800 text-white flex items-center justify-center text-xs font-semibold shrink-0" x-text="getInitials(mp.name)"></div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 truncate" x-text="mp.name"></p>
                                        <p class="text-xs text-slate-500 truncate" x-text="[mp.code, mp.division].filter(Boolean).join(' • ') || '-'"></p>
                                    </div>
                                </div>
                            </td>

                            {{-- Sel Kolom per Tanggal --}}
                            <template x-for="dateObj in dates" :key="`${mp.id}-${dateObj.date}`">
                                <td
                                    @click="openCreateModal(mp, dateObj)"
                                    class="group/cell relative align-top p-2 border-r border-slate-200 last:border-r-0 min-h-[96px] cursor-pointer transition-colors"
                                    :class="getLeaveCellClasses(mp, dateObj)"
                                >
                                    <div class="flex flex-col gap-1.5 min-h-[76px]">
                                        {{-- Badge Status Cuti / Izin / Sakit / Off --}}
                                        <template x-if="getCellLeave(mp, dateObj.date)">
                                            <div class="rounded-lg border px-2 py-1 text-[11px] leading-tight shadow-2xs" :class="getLeaveBadgeClasses(getCellLeave(mp, dateObj.date).type)">
                                                <div class="flex items-center justify-between gap-1 font-bold tracking-wide text-[10px]">
                                                    <span x-text="getLeaveLabel(getCellLeave(mp, dateObj.date).type)"></span>
                                                </div>
                                                <p
                                                    x-show="getCellLeave(mp, dateObj.date).notes"
                                                    class="mt-0.5 text-[10px] font-medium opacity-90 line-clamp-2"
                                                    x-text="getCellLeave(mp, dateObj.date).notes"
                                                ></p>
                                            </div>
                                        </template>

                                        {{-- Daftar Chip Tugas Tetap --}}
                                        <template x-for="task in getTasksForCell(mp, dateObj.date)" :key="task.id">
                                            <button
                                                type="button"
                                                @click.stop="openEditModal(task, mp)"
                                                :class="getChipClasses(task.status)"
                                                class="w-full text-left rounded-lg border px-2 py-1.5 text-xs transition-all cursor-pointer shadow-2xs"
                                                :title="`${task.title} (${formatTimeShort(task.scheduled_start_time)} • ${task.estimated_minutes}m${task.location_name ? ' • ' + task.location_name : ''})`"
                                            >
                                                <div class="flex items-center justify-between gap-1.5 mb-0.5">
                                                    <span class="inline-flex items-center gap-1 font-mono text-[10px] font-semibold">
                                                        <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStatusDotClass(task.status)"></span>
                                                        <span x-text="`${formatTimeShort(task.scheduled_start_time)} · ${task.estimated_minutes}m`"></span>
                                                    </span>
                                                </div>
                                                <p class="font-medium leading-snug line-clamp-2" x-text="task.title"></p>
                                                <div
                                                    x-show="task.location_name"
                                                    class="mt-1 inline-flex items-center gap-1 rounded bg-white/75 px-1.5 py-0.5 text-[10px] font-medium text-slate-700 max-w-full"
                                                >
                                                    <svg class="h-2.5 w-2.5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                                    </svg>
                                                    <span class="truncate" x-text="task.location_name"></span>
                                                </div>
                                            </button>
                                        </template>

                                        {{-- Tombol + Isi Tugas (muncul saat kosong atau hover) --}}
                                        <div
                                            class="mt-auto pt-1 flex items-center justify-center transition-opacity"
                                            :class="getTasksForCell(mp, dateObj.date).length === 0 ? 'opacity-65 group-hover/cell:opacity-100' : 'opacity-0 group-hover/cell:opacity-100'"
                                        >
                                            <span class="inline-flex items-center gap-1 rounded-md border border-dashed border-slate-300 bg-white/80 px-2 py-1 text-[11px] font-medium text-slate-500 group-hover/cell:border-blue-400 group-hover/cell:text-blue-600">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                                </svg>
                                                <span>Isi Tugas</span>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                            </template>
                        </tr>
                    </template>

                    {{-- Empty State --}}
                    <template x-if="!isLoading && manpowers.length === 0">
                        <tr>
                            <td :colspan="Math.max(dates.length + 1, 2)" class="px-6 py-14 text-center">
                                <div class="mx-auto max-w-sm space-y-2">
                                    <p class="text-sm font-semibold text-slate-800">Tidak ada manpower ditemukan</p>
                                    <p class="text-xs text-slate-500">
                                        Coba ubah filter divisi atau kata kunci pencarian untuk menampilkan baris manpower pada matriks.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah Tugas Cepat di Sel --}}
    <div
        x-show="createModalOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-task-modal-title"
        @click.self="createModalOpen = false"
    >
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 shrink-0 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 id="create-task-modal-title" class="text-base font-semibold text-slate-900" x-text="createModalTab === 'task' ? 'Isi Tugas Jadwal Tetap' : 'Set Status Cuti / Izin / Off'"></h2>
                        <p class="text-xs text-slate-500 mt-0.5" x-text="createModalTab === 'task' ? 'Langsung terjadwal pada kolom tanggal yang dipilih.' : 'Atur ketidakhadiran atau jadwal libur manpower pada tanggal ini.'"></p>
                    </div>
                    <button
                        type="button"
                        @click="createModalOpen = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 cursor-pointer"
                        aria-label="Tutup modal"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                {{-- Tab Switcher: Isi Tugas | Set Cuti / Izin / Off --}}
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5" role="tablist" aria-label="Mode Pengisian Sel">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="createModalTab === 'task'"
                        @click="createModalTab = 'task'"
                        :class="createModalTab === 'task' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="rounded-md px-3 py-1.5 text-xs transition-all cursor-pointer"
                    >
                        Isi Tugas
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="createModalTab === 'leave'"
                        @click="createModalTab = 'leave'"
                        :class="createModalTab === 'leave' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs transition-all cursor-pointer"
                    >
                        <span>Set Cuti / Izin / Off</span>
                        <span
                            x-show="leaveForm.id"
                            class="h-1.5 w-1.5 rounded-full bg-amber-500"
                            title="Tanggal ini sudah memiliki status izin/off"
                        ></span>
                    </button>
                </div>
            </div>

            <form x-show="createModalTab === 'task'" @submit.prevent="submitCreateTask()" class="p-5 space-y-4 overflow-y-auto">
                {{-- Info Manpower & Tanggal Terisi Otomatis --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-blue-100 bg-blue-50/60 p-3 text-xs">
                    <div>
                        <span class="block text-slate-500">Manpower</span>
                        <span class="font-semibold text-slate-900" x-text="createForm.manpower_name"></span>
                        <span x-show="createForm.manpower_division" class="text-slate-500" x-text="` (${createForm.manpower_division})`"></span>
                    </div>
                    <div>
                        <span class="block text-slate-500">Tanggal</span>
                        <span class="font-semibold text-blue-800" x-text="createForm.scheduled_date_label"></span>
                    </div>
                </div>

                {{-- Judul Tugas --}}
                <div>
                    <label for="create-title" class="block text-xs font-semibold text-slate-700 mb-1">
                        Judul Tugas <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="create-title"
                        x-ref="createTitleInput"
                        type="text"
                        x-model="createForm.title"
                        required
                        placeholder="Contoh: Pengecekan Panel Listrik Lantai 2"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                    <template x-if="createErrors.title">
                        <p class="mt-1 text-xs text-rose-600" x-text="createErrors.title[0]"></p>
                    </template>
                </div>

                {{-- Lokasi Tugas --}}
                <div>
                    <label for="create-location" class="block text-xs font-semibold text-slate-700 mb-1">
                        Lokasi Tugas (Opsional)
                    </label>
                    <select
                        id="create-location"
                        name="location_id"
                        x-model="createForm.location_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="">-- Pilih Lokasi Tugas --</option>
                        @foreach ($locations ?? [] as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    <template x-if="createErrors.location_id">
                        <p class="mt-1 text-xs text-rose-600" x-text="createErrors.location_id[0]"></p>
                    </template>
                </div>

                {{-- Aset / Mesin --}}
                <div>
                    <label for="create-asset" class="block text-xs font-semibold text-slate-700 mb-1">
                        Aset / Mesin (Opsional)
                    </label>
                    <select
                        id="create-asset"
                        name="asset_id"
                        x-model="createForm.asset_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="">-- Pilih Aset / Mesin --</option>
                        @foreach ($assets ?? [] as $ast)
                            <option value="{{ $ast->id }}">{{ $ast->code }} — {{ $ast->name }}@if ($ast->location) ({{ $ast->location->name }})@endif</option>
                        @endforeach
                    </select>
                    <template x-if="createErrors.asset_id">
                        <p class="mt-1 text-xs text-rose-600" x-text="createErrors.asset_id[0]"></p>
                    </template>
                </div>

                {{-- Jam Mulai & Estimasi Menit --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="create-start-time" class="block text-xs font-semibold text-slate-700 mb-1">
                            Jam Mulai (WIB) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="create-start-time"
                            type="time"
                            x-model="createForm.scheduled_start_time"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                        <template x-if="createErrors.scheduled_start_time">
                            <p class="mt-1 text-xs text-rose-600" x-text="createErrors.scheduled_start_time[0]"></p>
                        </template>
                    </div>

                    <div>
                        <label for="create-estimated-minutes" class="block text-xs font-semibold text-slate-700 mb-1">
                            Estimasi (menit) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="create-estimated-minutes"
                            type="number"
                            min="1"
                            max="1440"
                            x-model="createForm.estimated_minutes"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <template x-for="preset in [15, 30, 60, 120]" :key="preset">
                                <button
                                    type="button"
                                    @click="createForm.estimated_minutes = preset"
                                    :class="Number(createForm.estimated_minutes) === preset ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200'"
                                    class="rounded-md border px-2 py-0.5 text-[11px] font-medium transition-colors cursor-pointer"
                                    x-text="`${preset}m`"
                                ></button>
                            </template>
                        </div>
                        <template x-if="createErrors.estimated_minutes">
                            <p class="mt-1 text-xs text-rose-600" x-text="createErrors.estimated_minutes[0]"></p>
                        </template>
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label for="create-description" class="block text-xs font-semibold text-slate-700 mb-1">
                        Deskripsi / Catatan
                    </label>
                    <textarea
                        id="create-description"
                        rows="2"
                        x-model="createForm.description"
                        placeholder="Detail lokasi atau instruksi tambahan (opsional)..."
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    ></textarea>
                    <template x-if="createErrors.description">
                        <p class="mt-1 text-xs text-rose-600" x-text="createErrors.description[0]"></p>
                    </template>
                </div>

                {{-- Checklist Pengerjaan (Opsional) --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-xs font-semibold text-slate-700">Checklist Pengerjaan (Opsional)</span>
                            <span class="text-[11px] text-slate-500">Sub-tugas yang harus dicentang staff.</span>
                        </div>
                        <button
                            type="button"
                            @click="addCreateChecklistItem()"
                            class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100 transition-colors cursor-pointer shrink-0"
                        >
                            <span>+ Tambah Item</span>
                        </button>
                    </div>

                    <div class="space-y-2" x-show="(createForm.checklists || []).length > 0">
                        <template x-for="(item, idx) in (createForm.checklists || [])" :key="`matrix-cl-${idx}`">
                            <div class="flex items-center gap-2">
                                <span class="w-5 text-right text-xs font-semibold text-slate-400 tabular-nums shrink-0" x-text="`${idx + 1}.`"></span>
                                <input
                                    type="text"
                                    x-model="createForm.checklists[idx]"
                                    maxlength="255"
                                    placeholder="Contoh: Cek tekanan air & katup"
                                    class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                >
                                <button
                                    type="button"
                                    @click="removeCreateChecklistItem(idx)"
                                    title="Hapus item"
                                    aria-label="Hapus item checklist"
                                    class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-600 hover:bg-rose-100 cursor-pointer shrink-0"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </template>
                    </div>
                    <template x-if="createErrors.checklists">
                        <p class="text-xs text-rose-600" x-text="createErrors.checklists[0]"></p>
                    </template>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        @click="createModalOpen = false"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="createSubmitting"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
                    >
                        <span x-text="createSubmitting ? 'Menyimpan...' : 'Simpan ke Tanggal'"></span>
                    </button>
                </div>
            </form>

            {{-- Form Set Cuti / Izin / Sakit / Off --}}
            <form x-show="createModalTab === 'leave'" @submit.prevent="submitLeave()" class="p-5 space-y-4 overflow-y-auto">
                {{-- Info Manpower & Tanggal Terisi Otomatis --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-amber-100 bg-amber-50/60 p-3 text-xs">
                    <div>
                        <span class="block text-slate-500">Manpower</span>
                        <span class="font-semibold text-slate-900" x-text="createForm.manpower_name"></span>
                        <span x-show="createForm.manpower_division" class="text-slate-500" x-text="` (${createForm.manpower_division})`"></span>
                    </div>
                    <div>
                        <span class="block text-slate-500">Tanggal</span>
                        <span class="font-semibold text-amber-900" x-text="createForm.scheduled_date_label"></span>
                    </div>
                </div>

                {{-- Pilih Tipe Status --}}
                <div>
                    <label for="leave-type" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Status Ketersediaan <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" role="radiogroup" aria-label="Status Ketersediaan">
                        <template x-for="opt in [
                            { value: 'cuti', label: 'Cuti', activeClass: 'border-amber-500 bg-amber-50 text-amber-900 ring-1 ring-amber-500' },
                            { value: 'izin', label: 'Izin', activeClass: 'border-sky-500 bg-sky-50 text-sky-900 ring-1 ring-sky-500' },
                            { value: 'sakit', label: 'Sakit', activeClass: 'border-rose-500 bg-rose-50 text-rose-900 ring-1 ring-rose-500' },
                            { value: 'off', label: 'Libur / Off', activeClass: 'border-slate-600 bg-slate-100 text-slate-900 ring-1 ring-slate-600' },
                        ]" :key="opt.value">
                            <button
                                type="button"
                                @click="leaveForm.type = opt.value"
                                :class="leaveForm.type === opt.value ? opt.activeClass : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                class="rounded-lg border px-3 py-2 text-xs font-semibold text-center transition-all cursor-pointer"
                                x-text="opt.label"
                            ></button>
                        </template>
                    </div>
                    <template x-if="leaveErrors.type">
                        <p class="mt-1 text-xs text-rose-600" x-text="leaveErrors.type[0]"></p>
                    </template>
                    <template x-if="leaveErrors.leave_date || leaveErrors.date">
                        <p class="mt-1 text-xs text-rose-600" x-text="(leaveErrors.leave_date || leaveErrors.date)[0]"></p>
                    </template>
                </div>

                {{-- Catatan Singkat --}}
                <div>
                    <label for="leave-notes" class="block text-xs font-semibold text-slate-700 mb-1">
                        Catatan (Opsional)
                    </label>
                    <textarea
                        id="leave-notes"
                        rows="3"
                        maxlength="255"
                        x-model="leaveForm.notes"
                        placeholder="Contoh: Cuti tahunan, izin urusan keluarga, atau libur shift mingguan..."
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    ></textarea>
                    <template x-if="leaveErrors.notes">
                        <p class="mt-1 text-xs text-rose-600" x-text="leaveErrors.notes[0]"></p>
                    </template>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 pt-2 border-t border-slate-100">
                    <div>
                        <button
                            type="button"
                            x-show="leaveForm.id"
                            @click="deleteLeave()"
                            :disabled="leaveDeleting || leaveSubmitting"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-60 cursor-pointer"
                        >
                            <span x-text="leaveDeleting ? 'Menghapus...' : 'Hapus Status Izin/Off'"></span>
                        </button>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            @click="createModalOpen = false"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="leaveSubmitting || leaveDeleting"
                            class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-amber-700 disabled:opacity-60 cursor-pointer"
                        >
                            <span x-text="leaveSubmitting ? 'Menyimpan...' : 'Simpan Status'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit / Pindah / Hapus Tugas Cepat --}}
    <div
        x-show="editModalOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="edit-task-modal-title"
        @click.self="editModalOpen = false"
    >
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 bg-slate-50/70">
                <div>
                    <h2 id="edit-task-modal-title" class="text-base font-semibold text-slate-900">Edit Tugas Jadwal Tetap</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Ubah detail, pindahkan tanggal/manpower, atau hapus tugas.</p>
                </div>
                <button
                    type="button"
                    @click="editModalOpen = false"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 cursor-pointer"
                    aria-label="Tutup modal"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form @submit.prevent="submitEditTask()" class="p-5 space-y-4">
                {{-- Judul Tugas --}}
                <div>
                    <label for="edit-title" class="block text-xs font-semibold text-slate-700 mb-1">
                        Judul Tugas <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="edit-title"
                        x-ref="editTitleInput"
                        type="text"
                        x-model="editForm.title"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                    <template x-if="editErrors.title">
                        <p class="mt-1 text-xs text-rose-600" x-text="editErrors.title[0]"></p>
                    </template>
                </div>

                {{-- Pindah Manpower & Pindah Tanggal --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit-manpower" class="block text-xs font-semibold text-slate-700 mb-1">
                            Manpower <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="edit-manpower"
                            x-model="editForm.manpower_id"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                            <template x-for="mp in manpowers" :key="mp.id">
                                <option :value="String(mp.id)" x-text="`${mp.name}${mp.division ? ' (' + mp.division + ')' : ''}`"></option>
                            </template>
                        </select>
                        <template x-if="editErrors.manpower_id">
                            <p class="mt-1 text-xs text-rose-600" x-text="editErrors.manpower_id[0]"></p>
                        </template>
                    </div>

                    <div>
                        <label for="edit-date" class="block text-xs font-semibold text-slate-700 mb-1">
                            Tanggal <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="edit-date"
                            type="date"
                            x-model="editForm.scheduled_date"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                        <template x-if="editErrors.scheduled_date">
                            <p class="mt-1 text-xs text-rose-600" x-text="editErrors.scheduled_date[0]"></p>
                        </template>
                    </div>
                </div>

                {{-- Lokasi Tugas --}}
                <div>
                    <label for="edit-location" class="block text-xs font-semibold text-slate-700 mb-1">
                        Lokasi Tugas (Opsional)
                    </label>
                    <select
                        id="edit-location"
                        name="location_id"
                        x-model="editForm.location_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="">-- Pilih Lokasi Tugas --</option>
                        @foreach ($locations ?? [] as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    <template x-if="editErrors.location_id">
                        <p class="mt-1 text-xs text-rose-600" x-text="editErrors.location_id[0]"></p>
                    </template>
                </div>

                {{-- Aset / Mesin --}}
                <div>
                    <label for="edit-asset" class="block text-xs font-semibold text-slate-700 mb-1">
                        Aset / Mesin (Opsional)
                    </label>
                    <select
                        id="edit-asset"
                        name="asset_id"
                        x-model="editForm.asset_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="">-- Pilih Aset / Mesin --</option>
                        @foreach ($assets ?? [] as $ast)
                            <option value="{{ $ast->id }}">{{ $ast->code }} — {{ $ast->name }}@if ($ast->location) ({{ $ast->location->name }})@endif</option>
                        @endforeach
                    </select>
                    <template x-if="editErrors.asset_id">
                        <p class="mt-1 text-xs text-rose-600" x-text="editErrors.asset_id[0]"></p>
                    </template>
                </div>

                {{-- Jam Mulai & Estimasi Menit --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit-start-time" class="block text-xs font-semibold text-slate-700 mb-1">
                            Jam Mulai (WIB) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="edit-start-time"
                            type="time"
                            x-model="editForm.scheduled_start_time"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                        <template x-if="editErrors.scheduled_start_time">
                            <p class="mt-1 text-xs text-rose-600" x-text="editErrors.scheduled_start_time[0]"></p>
                        </template>
                    </div>

                    <div>
                        <label for="edit-estimated-minutes" class="block text-xs font-semibold text-slate-700 mb-1">
                            Estimasi (menit) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="edit-estimated-minutes"
                            type="number"
                            min="1"
                            max="1440"
                            x-model="editForm.estimated_minutes"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <template x-for="preset in [15, 30, 60, 120]" :key="preset">
                                <button
                                    type="button"
                                    @click="editForm.estimated_minutes = preset"
                                    :class="Number(editForm.estimated_minutes) === preset ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200'"
                                    class="rounded-md border px-2 py-0.5 text-[11px] font-medium transition-colors cursor-pointer"
                                    x-text="`${preset}m`"
                                ></button>
                            </template>
                        </div>
                        <template x-if="editErrors.estimated_minutes">
                            <p class="mt-1 text-xs text-rose-600" x-text="editErrors.estimated_minutes[0]"></p>
                        </template>
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label for="edit-description" class="block text-xs font-semibold text-slate-700 mb-1">
                        Deskripsi / Catatan
                    </label>
                    <textarea
                        id="edit-description"
                        rows="2"
                        x-model="editForm.description"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    ></textarea>
                    <template x-if="editErrors.description">
                        <p class="mt-1 text-xs text-rose-600" x-text="editErrors.description[0]"></p>
                    </template>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 pt-2 border-t border-slate-100">
                    <div>
                        <button
                            x-show="canDeleteEditTask()"
                            type="button"
                            @click="deleteEditTask()"
                            :disabled="editDeleting || editSubmitting"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs sm:text-sm font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-60 cursor-pointer"
                        >
                            <span x-text="editDeleting ? 'Menghapus...' : 'Hapus Tugas'"></span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            @click="editModalOpen = false"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="editSubmitting || editDeleting"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
                        >
                            <span x-text="editSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
