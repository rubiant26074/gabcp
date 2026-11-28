@extends('layouts.app')

@section('title', 'Dashboard Monitoring')
@section('header', 'Dashboard Monitoring Manpower')

@section('content')
<div
    x-data="dashboardBoard(@js($dashboardPayload ?? $initialPayload ?? null))"
    x-cloak
    class="space-y-6"
>
    {{-- Header Aksi Cepat & Status Sinkronisasi --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-slate-200 px-2.5 py-1.5 font-medium text-slate-700">
                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Live Auto-Sync (20 dtk)
            </span>
            <span x-show="lastSyncedAt">
                Terakhir diperbarui: <strong class="text-slate-700" x-text="lastSyncedAt"></strong>
            </span>
            <button
                type="button"
                @click="fetchSummary(false)"
                :disabled="isLoading"
                class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 font-medium text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 transition-colors cursor-pointer disabled:opacity-50"
                title="Segarkan data sekarang"
            >
                <svg class="h-3.5 w-3.5" :class="{ 'animate-spin': isLoading }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Refresh</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="generateTodaySchedules()"
                :disabled="isSyncingSchedules"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-colors cursor-pointer disabled:opacity-60"
            >
                <svg class="h-4 w-4 text-indigo-600" :class="{ 'animate-spin': isSyncingSchedules }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span x-text="isSyncingSchedules ? 'Menyinkronkan...' : 'Sinkronkan Jadwal Tetap Hari Ini'"></span>
            </button>

            <button
                type="button"
                @click="openAdhocModal()"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>+ Tugas Tidak Tetap (Ad-Hoc)</span>
            </button>
        </div>
    </div>

    {{-- KPI Summary Bar --}}
    <section aria-label="Ringkasan KPI" class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-3">
        {{-- Total Manpower --}}
        <button
            type="button"
            @click="setStatusFilter('all')"
            :class="statusFilter === 'all' ? 'ring-2 ring-blue-500 border-blue-200' : 'border-slate-200 hover:border-slate-300'"
            class="text-left rounded-xl border bg-white p-4 shadow-2xs transition-all cursor-pointer"
        >
            <p class="text-xs font-medium text-slate-500">Total Manpower</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900" x-text="payload.kpi?.total_active_manpower ?? 0"></p>
            <p class="mt-1 text-[11px] text-slate-400">Aktif hari ini</p>
        </button>

        {{-- Sedang Bertugas --}}
        <button
            type="button"
            @click="setStatusFilter('busy')"
            :class="statusFilter === 'busy' ? 'ring-2 ring-blue-500 border-blue-200 bg-blue-50/30' : 'border-slate-200 hover:border-blue-200'"
            class="text-left rounded-xl border bg-white p-4 shadow-2xs transition-all cursor-pointer"
        >
            <p class="text-xs font-medium text-blue-600">Sedang Bertugas</p>
            <p class="mt-1.5 text-2xl font-bold text-blue-700" x-text="payload.kpi?.busy_manpower ?? 0"></p>
            <p class="mt-1 text-[11px] text-slate-400">Klik untuk filter</p>
        </button>

        {{-- Idle --}}
        <button
            type="button"
            @click="setStatusFilter('idle')"
            :class="statusFilter === 'idle' ? 'ring-2 ring-emerald-500 border-emerald-200 bg-emerald-50/30' : 'border-slate-200 hover:border-emerald-200'"
            class="text-left rounded-xl border bg-white p-4 shadow-2xs transition-all cursor-pointer"
        >
            <p class="text-xs font-medium text-emerald-600">Idle / Siap</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-700" x-text="payload.kpi?.idle_manpower ?? 0"></p>
            <p class="mt-1 text-[11px] text-slate-400">Klik untuk filter</p>
        </button>

        {{-- Cuti / Off --}}
        <button
            type="button"
            @click="setStatusFilter('off')"
            :class="statusFilter === 'off' ? 'ring-2 ring-slate-500 border-slate-300 bg-slate-100/70' : 'border-slate-200 hover:border-slate-300'"
            class="text-left rounded-xl border bg-white p-4 shadow-2xs transition-all cursor-pointer"
        >
            <p class="text-xs font-medium text-slate-600">Cuti / Off</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-700" x-text="payload.kpi?.off_manpower ?? 0"></p>
            <p class="mt-1 text-[11px] text-slate-400">Klik untuk filter</p>
        </button>

        {{-- Overdue --}}
        <button
            type="button"
            @click="setStatusFilter('overdue')"
            :class="statusFilter === 'overdue' ? 'ring-2 ring-rose-500 border-rose-200 bg-rose-50/40' : 'border-slate-200 hover:border-rose-200'"
            class="text-left rounded-xl border bg-white p-4 shadow-2xs transition-all cursor-pointer"
        >
            <p class="text-xs font-medium text-rose-600">Overdue</p>
            <p class="mt-1.5 text-2xl font-bold text-rose-600" x-text="realtimeOverdueCount"></p>
            <p class="mt-1 text-[11px] text-slate-400">Melewati target</p>
        </button>

        {{-- Tugas Pending --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
            <p class="text-xs font-medium text-amber-600">Tugas Pending</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900" x-text="payload.kpi?.tasks_pending ?? 0"></p>
            <p class="mt-1 text-[11px] text-slate-400">Menunggu dimulai</p>
        </div>

        {{-- Menunggu Approval --}}
        <a
            href="{{ \Illuminate\Support\Facades\Route::has('approvals.index') ? route('approvals.index') : url('/approvals') }}"
            class="block rounded-xl border border-amber-200 bg-amber-50/40 hover:bg-amber-50 hover:border-amber-300 p-4 shadow-2xs transition-all"
        >
            <p class="text-xs font-medium text-amber-700">Menunggu Approval</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-700" x-text="payload.kpi?.tasks_waiting_approval ?? 0"></p>
            <p class="mt-1 text-[11px] text-amber-600 font-medium">Buka antrean &rarr;</p>
        </a>

        {{-- Selesai Hari Ini --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Selesai Hari Ini</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-700" x-text="payload.kpi?.tasks_completed_today ?? 0"></p>
            <p class="mt-1 text-[11px] text-slate-400">Tugas tuntas</p>
        </div>
    </section>

    {{-- Quick Tracking & Filter Bar --}}
    <section aria-label="Filter dan Pencarian Cepat" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
        <div class="flex flex-col md:flex-row md:items-center gap-3">
            {{-- Pencarian Cepat --}}
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Cari nama manpower, kode/NIP, atau judul tugas..."
                    class="w-full rounded-lg border border-slate-300 bg-slate-50/50 pl-9 pr-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            {{-- Filter Status Pills --}}
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-lg">
                <button
                    type="button"
                    @click="statusFilter = 'all'"
                    :class="statusFilter === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer"
                >Semua</button>
                <button
                    type="button"
                    @click="statusFilter = 'busy'"
                    :class="statusFilter === 'busy' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer"
                >Bertugas</button>
                <button
                    type="button"
                    @click="statusFilter = 'idle'"
                    :class="statusFilter === 'idle' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer"
                >Idle</button>
                <button
                    type="button"
                    @click="statusFilter = 'overdue'"
                    :class="statusFilter === 'overdue' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer"
                >Overdue</button>
                <button
                    type="button"
                    @click="statusFilter = 'off'"
                    :class="statusFilter === 'off' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer"
                >Cuti / Off</button>
            </div>

            {{-- Filter Divisi / Keahlian --}}
            <div class="w-full md:w-48">
                <select
                    x-model="divisionFilter"
                    aria-label="Filter Divisi"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="all">Semua Divisi / Keahlian</option>
                    <template x-for="div in divisions" :key="div">
                        <option :value="div" x-text="div"></option>
                    </template>
                </select>
            </div>

            {{-- Filter Lokasi Tugas --}}
            <div class="w-full md:w-48">
                <select
                    x-model="locationFilter"
                    aria-label="Filter Lokasi Tugas"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="all">Semua Lokasi</option>
                    @foreach ($locations ?? [] as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    {{-- Grid Kartu Manpower --}}
    <section aria-label="Daftar Kartu Manpower">
        <template x-if="filteredManpowers.length === 0">
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <svg class="mx-auto h-10 w-10 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">Tidak ada manpower ditemukan</h3>
                <p class="mt-1 text-xs text-slate-500">Ubah kata kunci pencarian atau filter status/divisi untuk melihat data lainnya.</p>
                <button
                    type="button"
                    @click="search = ''; statusFilter = 'all'; divisionFilter = 'all'; locationFilter = 'all';"
                    class="mt-4 inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-200 cursor-pointer"
                >
                    Reset Filter
                </button>
            </div>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="mp in filteredManpowers" :key="mp.id">
                <article
                    class="rounded-2xl border bg-white shadow-2xs flex flex-col justify-between transition-all"
                    :class="{
                        'border-rose-300 ring-1 ring-rose-200 animate-overdue-pulse': getManpowerVisualStatus(mp) === 'overdue',
                        'border-amber-300 ring-1 ring-amber-100': getManpowerVisualStatus(mp) === 'warning',
                        'border-blue-200': getManpowerVisualStatus(mp) === 'busy',
                        'border-slate-300 bg-slate-50/40': getManpowerVisualStatus(mp) === 'off',
                        'border-slate-200': getManpowerVisualStatus(mp) === 'idle',
                    }"
                >
                    <div class="p-5 space-y-4">
                        {{-- Header Kartu: Avatar, Nama, Kode, Divisi, Badge Status --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="h-11 w-11 rounded-xl text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-xs"
                                    :style="`background-color: ${mp.avatar_color || '#3B82F6'}`"
                                    x-text="getInitials(mp.name)"
                                ></div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-slate-900 truncate" x-text="mp.name"></h3>
                                    <div class="flex items-center gap-1.5 text-xs text-slate-500 mt-0.5">
                                        <span class="font-mono text-[11px] bg-slate-100 px-1.5 py-0.5 rounded text-slate-700" x-text="mp.code"></span>
                                        <span class="truncate" x-text="mp.division"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Badge Status Dinamis --}}
                            <div class="shrink-0">
                                <template x-if="getManpowerVisualStatus(mp) === 'idle'">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        IDLE
                                    </span>
                                </template>
                                <template x-if="getManpowerVisualStatus(mp) === 'off' && mp.today_leave">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
                                        :class="getLeaveBadgeClasses(mp.today_leave.type)"
                                        x-text="getLeaveLabel(mp.today_leave.type)"
                                    ></span>
                                </template>
                                <template x-if="getManpowerVisualStatus(mp) === 'busy'">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                                        BERTUGAS
                                    </span>
                                </template>
                                <template x-if="getManpowerVisualStatus(mp) === 'warning'">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        MENDEKATI BATAS
                                    </span>
                                </template>
                                <template x-if="getManpowerVisualStatus(mp) === 'overdue'">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-bold text-rose-700 ring-1 ring-inset ring-rose-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600 animate-ping"></span>
                                        OVERDUE
                                    </span>
                                </template>
                            </div>
                        </div>

                        {{-- Grafik Loading Beban Pekerjaan per Kartu Manpower --}}
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-semibold text-slate-700">Beban Kerja</span>
                                <div class="flex items-center gap-1.5 tabular-nums">
                                    <span class="text-slate-500" x-text="`${mp.workload?.total_minutes ?? 0} / ${mp.workload?.capacity_minutes ?? 480} mnt`"></span>
                                    <span
                                        class="font-bold px-1.5 py-0.5 rounded text-[10px]"
                                        :class="(mp.workload?.raw_percent ?? 0) > 100
                                            ? 'bg-rose-100 text-rose-700'
                                            : ((mp.workload?.raw_percent ?? 0) >= 75 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700')"
                                        x-text="`${mp.workload?.raw_percent ?? 0}%`"
                                    ></span>
                                </div>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden flex ring-1 ring-inset ring-slate-200">
                                <div
                                    class="h-full bg-blue-600 transition-all duration-300"
                                    :style="`width: ${getWorkloadBarSegments(mp).active}%`"
                                    :title="`Sedang dikerjakan: ${mp.workload?.active_minutes ?? 0} mnt`"
                                ></div>
                                <div
                                    class="h-full bg-amber-400 transition-all duration-300"
                                    :style="`width: ${getWorkloadBarSegments(mp).pending}%`"
                                    :title="`Pending: ${mp.workload?.pending_minutes ?? 0} mnt`"
                                ></div>
                                <div
                                    class="h-full bg-emerald-500 transition-all duration-300"
                                    :style="`width: ${getWorkloadBarSegments(mp).completed}%`"
                                    :title="`Selesai: ${mp.workload?.completed_minutes ?? 0} mnt`"
                                ></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[10px] text-slate-500">
                                <span class="inline-flex items-center gap-1">
                                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                                    <span x-text="`Aktif ${mp.workload?.active_minutes ?? 0}m`"></span>
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                    <span x-text="`Pending ${mp.workload?.pending_minutes ?? 0}m`"></span>
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    <span x-text="`Selesai ${mp.workload?.completed_minutes ?? 0}m`"></span>
                                </span>
                            </div>
                        </div>

                        {{-- Area Tugas Aktif / Idle --}}
                        <template x-if="mp.active_task">
                            <div
                                class="rounded-xl p-3.5 border space-y-3"
                                :class="{
                                    'bg-rose-50/70 border-rose-200': getCountdownInfo(mp.active_task).state === 'overdue',
                                    'bg-amber-50/70 border-amber-200': getCountdownInfo(mp.active_task).state === 'warning',
                                    'bg-blue-50/50 border-blue-100': getCountdownInfo(mp.active_task).state === 'normal',
                                }"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            <span
                                                class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                                                :class="mp.active_task.schedule_type === 'fixed' ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-800'"
                                                x-text="mp.active_task.schedule_type === 'fixed' ? 'Jadwal Tetap' : 'Tidak Tetap'"
                                            ></span>
                                            <span
                                                x-show="mp.active_task.scheduled_date_label || mp.active_task.scheduled_date"
                                                class="inline-flex items-center gap-1 rounded bg-white/80 border border-slate-200/80 px-1.5 py-0.5 text-[10px] font-medium text-slate-700"
                                            >
                                                <svg class="h-3 w-3 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                                </svg>
                                                <span x-text="mp.active_task.scheduled_date_label || formatDateDayLabel(mp.active_task.scheduled_date)"></span>
                                            </span>
                                            <span class="text-[11px] text-slate-500" x-text="`Est. ${mp.active_task.estimated_minutes} mnt`"></span>
                                        </div>
                                        <p class="text-sm font-semibold text-slate-900 leading-snug" x-text="mp.active_task.title"></p>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                            <div
                                                x-show="mp.active_task.location_name"
                                                class="inline-flex items-center gap-1 rounded-md bg-white/80 border border-slate-200/80 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                            >
                                                <svg class="h-3 w-3 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                                </svg>
                                                <span class="truncate" x-text="mp.active_task.location_name"></span>
                                            </div>
                                            <div
                                                x-show="mp.active_task.asset_name"
                                                class="inline-flex items-center gap-1 rounded-md bg-indigo-50/90 border border-indigo-200/80 px-2 py-0.5 text-[11px] font-medium text-indigo-700"
                                            >
                                                <svg class="h-3 w-3 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                                </svg>
                                                <span class="truncate" x-text="mp.active_task.asset_code ? `${mp.active_task.asset_code} - ${mp.active_task.asset_name}` : mp.active_task.asset_name"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Live Countdown Display --}}
                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70">
                                    <div>
                                        <p class="text-[11px] text-slate-500">Target Selesai</p>
                                        <p class="text-xs font-semibold text-slate-800" x-text="`${getCountdownInfo(mp.active_task).targetTimeLabel} WIB`"></p>
                                    </div>
                                    <div class="text-right">
                                        <p
                                            class="text-[11px] font-medium"
                                            :class="{
                                                'text-rose-600': getCountdownInfo(mp.active_task).state === 'overdue',
                                                'text-amber-700': getCountdownInfo(mp.active_task).state === 'warning',
                                                'text-slate-500': getCountdownInfo(mp.active_task).state === 'normal',
                                            }"
                                            x-text="getCountdownInfo(mp.active_task).state === 'overdue' ? 'OVERDUE' : 'Sisa Waktu'"
                                        ></p>
                                        <p
                                            class="font-mono text-lg font-bold tracking-tight"
                                            :class="{
                                                'text-rose-600': getCountdownInfo(mp.active_task).state === 'overdue',
                                                'text-amber-700': getCountdownInfo(mp.active_task).state === 'warning',
                                                'text-blue-700': getCountdownInfo(mp.active_task).state === 'normal',
                                            }"
                                            x-text="getCountdownInfo(mp.active_task).formatted"
                                        ></p>
                                    </div>
                                </div>

                                {{-- Tombol Aksi Tugas Aktif --}}
                                <div class="flex items-center gap-2 pt-1">
                                    <button
                                        type="button"
                                        @click="openCompleteModal(mp.active_task, mp.name)"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition-colors cursor-pointer"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                        <span>Selesai</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="openCancelModal(mp.active_task, mp.name)"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition-colors cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>
                        </template>

                        <template x-if="!mp.active_task && mp.today_leave">
                            <div
                                class="rounded-xl border p-3.5 space-y-1.5"
                                :class="getLeaveBoxClasses(mp.today_leave.type)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold tracking-wide" x-text="`Status Hari Ini: ${getLeaveLabel(mp.today_leave.type)}`"></span>
                                </div>
                                <p
                                    x-show="mp.today_leave.notes"
                                    class="text-xs opacity-90 leading-snug"
                                    x-text="mp.today_leave.notes"
                                ></p>
                                <p
                                    x-show="!mp.today_leave.notes"
                                    class="text-[11px] opacity-75 italic"
                                >Tidak ada catatan tambahan.</p>
                            </div>
                        </template>

                        <template x-if="!mp.active_task && !mp.today_leave">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium text-slate-600">Tidak ada tugas aktif</p>
                                    <p class="text-[11px] text-slate-400">Siap menerima penugasan baru</p>
                                </div>
                                <button
                                    type="button"
                                    @click="openAdhocModal(mp.id)"
                                    class="shrink-0 rounded-lg bg-white border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200 transition-colors cursor-pointer"
                                >
                                    + Tugaskan
                                </button>
                            </div>
                        </template>

                        {{-- Daftar Tugas Pending Milik Manpower --}}
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold text-slate-700">
                                    Antrean Pending
                                    <span class="ml-1 inline-flex items-center justify-center rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600" x-text="(mp.pending_tasks || []).length"></span>
                                </p>
                            </div>

                            <template x-if="(mp.pending_tasks || []).length === 0">
                                <p class="text-xs text-slate-400 italic">Tidak ada antrean tugas pending.</p>
                            </template>

                            <ul class="space-y-1.5 max-h-40 overflow-y-auto pr-0.5" x-show="(mp.pending_tasks || []).length > 0">
                                <template x-for="task in (mp.pending_tasks || [])" :key="task.id">
                                    <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/60 px-2.5 py-2">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-medium text-slate-800 truncate" x-text="task.title"></p>
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 mt-0.5">
                                                <span x-text="task.schedule_type === 'fixed' ? 'Tetap' : 'Ad-Hoc'"></span>
                                                <template x-if="task.scheduled_date_label || task.scheduled_date">
                                                    <span class="inline-flex items-center gap-0.5 text-slate-600 font-medium">
                                                        &bull;
                                                        <span x-text="task.scheduled_date_label || formatDateDayLabel(task.scheduled_date)"></span>
                                                    </span>
                                                </template>
                                                <span>&bull;</span>
                                                <span x-text="`${task.estimated_minutes} mnt`"></span>
                                                <template x-if="task.scheduled_start_time">
                                                    <span>&bull; <span x-text="String(task.scheduled_start_time).slice(0, 5)"></span></span>
                                                </template>
                                                <template x-if="task.location_name">
                                                    <span class="inline-flex items-center gap-0.5 text-slate-600 font-medium">
                                                        &bull;
                                                        <svg class="h-3 w-3 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                                        </svg>
                                                        <span class="truncate" x-text="task.location_name"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="startTask(task.id)"
                                            :disabled="actionLoadingId === task.id"
                                            class="shrink-0 rounded-md bg-blue-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-blue-700 disabled:opacity-50 transition-colors cursor-pointer"
                                            :title="mp.active_task ? 'Manpower sedang bertugas (akan memunculkan peringatan konflik)' : 'Mulai tugas ini sekarang'"
                                        >
                                            <span x-text="actionLoadingId === task.id ? '...' : 'Mulai'"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    {{-- Footer Kartu --}}
                    <div class="px-5 py-2.5 border-t border-slate-100 bg-slate-50/50 rounded-b-2xl flex items-center justify-between text-[11px] text-slate-500">
                        <span>Selesai hari ini: <strong class="text-slate-700" x-text="mp.completed_today_count ?? 0"></strong></span>
                        <span x-show="mp.phone" x-text="mp.phone"></span>
                    </div>
                </article>
            </template>
        </div>
    </section>

    {{-- Modal: Tambah Tugas Tidak Tetap (Ad-Hoc Quick Assign) --}}
    <div
        x-show="adhocModalOpen"
        x-cloak
        @keydown.escape.window="adhocModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="adhoc-modal-title"
    >
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="adhocModalOpen = false"></div>

        <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-xl ring-1 ring-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                <h2 id="adhoc-modal-title" class="text-base font-semibold text-slate-900">
                    Tambah Tugas Tidak Tetap (Ad-Hoc)
                </h2>
                <button type="button" @click="adhocModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form @submit.prevent="submitAdhocTask()" class="p-6 space-y-4 overflow-y-auto">
                <div>
                    <label for="adhoc-manpower" class="block text-sm font-medium text-slate-700 mb-1">
                        Pilih Manpower <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="adhoc-manpower"
                        x-model="adhocForm.manpower_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="">-- Pilih Staff GA --</option>
                        <template x-for="mp in (payload.manpowers || [])" :key="mp.id">
                            <option :value="String(mp.id)" x-text="`${mp.name} (${mp.code}) - ${mp.division}${mp.active_task ? ' [Sedang Bertugas]' : (mp.today_leave ? ' [' + getLeaveLabel(mp.today_leave.type) + ']' : ' [Idle]')}`"></option>
                        </template>
                    </select>
                    <p x-show="adhocErrors.manpower_id" x-text="adhocErrors.manpower_id?.[0]" class="mt-1 text-xs text-rose-600"></p>

                    {{-- Banner Peringatan jika Manpower sedang Cuti/Izin/Sakit/Off hari ini --}}
                    <template x-if="selectedAdhocManpower?.today_leave">
                        <div class="mt-2.5 flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                            <svg class="h-4 w-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            <div class="space-y-0.5">
                                <p class="font-semibold">
                                    Perhatian: Staff sedang berstatus <span x-text="getLeaveLabel(selectedAdhocManpower.today_leave.type)"></span> hari ini.
                                </p>
                                <p x-show="selectedAdhocManpower.today_leave.notes" class="text-[11px] text-amber-800" x-text="`Catatan: ${selectedAdhocManpower.today_leave.notes}`"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label for="adhoc-title" class="block text-sm font-medium text-slate-700 mb-1">
                        Judul Tugas <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="adhoc-title"
                        type="text"
                        x-model="adhocForm.title"
                        required
                        maxlength="150"
                        placeholder="Contoh: Perbaikan AC Ruang Meeting Utama"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                    <p x-show="adhocErrors.title" x-text="adhocErrors.title?.[0]" class="mt-1 text-xs text-rose-600"></p>
                </div>

                <div>
                    <label for="adhoc-location" class="block text-sm font-medium text-slate-700 mb-1">
                        Lokasi Tugas (Opsional)
                    </label>
                    <select
                        id="adhoc-location"
                        name="location_id"
                        x-model="adhocForm.location_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="">-- Pilih Lokasi Tugas --</option>
                        @foreach ($locations ?? [] as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    <p x-show="adhocErrors.location_id" x-text="adhocErrors.location_id?.[0]" class="mt-1 text-xs text-rose-600"></p>
                </div>

                <div>
                    <label for="adhoc-asset" class="block text-sm font-medium text-slate-700 mb-1">
                        Aset / Mesin (Opsional)
                    </label>
                    <select
                        id="adhoc-asset"
                        name="asset_id"
                        x-model="adhocForm.asset_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="">-- Pilih Aset / Mesin --</option>
                        @foreach ($assets ?? [] as $ast)
                            <option value="{{ $ast->id }}">{{ $ast->code }} — {{ $ast->name }}@if ($ast->location) ({{ $ast->location->name }})@endif</option>
                        @endforeach
                    </select>
                    <p x-show="adhocErrors.asset_id" x-text="adhocErrors.asset_id?.[0]" class="mt-1 text-xs text-rose-600"></p>
                </div>

                <div>
                    <label for="adhoc-description" class="block text-sm font-medium text-slate-700 mb-1">
                        Deskripsi / Catatan (Opsional)
                    </label>
                    <textarea
                        id="adhoc-description"
                        rows="2"
                        x-model="adhocForm.description"
                        placeholder="Detail instruksi atau lokasi penanganan..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    ></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="adhoc-minutes" class="block text-sm font-medium text-slate-700 mb-1">
                            Estimasi Durasi (Menit) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="adhoc-minutes"
                            type="number"
                            min="1"
                            max="1440"
                            required
                            x-model="adhocForm.estimated_minutes"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                        <p x-show="adhocErrors.estimated_minutes" x-text="adhocErrors.estimated_minutes?.[0]" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div>
                        <label for="adhoc-date" class="block text-sm font-medium text-slate-700 mb-1">
                            Tanggal Tugas
                        </label>
                        <input
                            id="adhoc-date"
                            type="date"
                            x-model="adhocForm.scheduled_date"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-xs font-semibold text-slate-700">Checklist Pengerjaan (Opsional)</span>
                            <span class="text-[11px] text-slate-500">Sub-tugas yang harus dicentang staff.</span>
                        </div>
                        <button
                            type="button"
                            @click="addAdhocChecklistItem()"
                            class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100 transition-colors cursor-pointer shrink-0"
                        >
                            <span>+ Tambah Item</span>
                        </button>
                    </div>

                    <div class="space-y-2" x-show="(adhocForm.checklists || []).length > 0">
                        <template x-for="(item, idx) in (adhocForm.checklists || [])" :key="`adhoc-cl-${idx}`">
                            <div class="flex items-center gap-2">
                                <span class="w-5 text-right text-xs font-semibold text-slate-400 tabular-nums shrink-0" x-text="`${idx + 1}.`"></span>
                                <input
                                    type="text"
                                    x-model="adhocForm.checklists[idx]"
                                    maxlength="255"
                                    placeholder="Contoh: Matikan daya sebelum perbaikan"
                                    class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    @click="removeAdhocChecklistItem(idx)"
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
                    <p x-show="adhocErrors.checklists" x-text="adhocErrors.checklists?.[0]" class="text-xs text-rose-600"></p>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl bg-slate-50 border border-slate-200 p-3 cursor-pointer">
                    <input
                        type="checkbox"
                        x-model="adhocForm.auto_start"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                    >
                    <span class="text-xs text-slate-700 leading-relaxed">
                        <strong class="block text-slate-900">Mulai Sekarang (Auto-Start Countdown)</strong>
                        Jika manpower sedang bertugas, tugas otomatis masuk ke antrean pending.
                    </span>
                </label>

                <div class="pt-2 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="adhocModalOpen = false"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="adhocSubmitting"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
                    >
                        <span x-text="adhocSubmitting ? 'Menyimpan...' : 'Simpan Tugas'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Selesaikan Tugas --}}
    <div
        x-show="completeModalOpen"
        x-cloak
        @keydown.escape.window="completeModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="completeModalOpen = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-xl ring-1 ring-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Selesaikan Tugas</h2>
                <button type="button" @click="completeModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form @submit.prevent="submitCompleteTask()" class="p-6 space-y-4">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-1">
                    <p class="text-slate-500">Manpower: <strong class="text-slate-800" x-text="completeTaskTarget?.manpowerName"></strong></p>
                    <p class="text-slate-900 font-semibold text-sm" x-text="completeTaskTarget?.title"></p>
                </div>
                <div>
                    <label for="complete-notes" class="block text-sm font-medium text-slate-700 mb-1">
                        Catatan Penyelesaian (Opsional)
                    </label>
                    <textarea
                        id="complete-notes"
                        rows="3"
                        x-model="completeNotes"
                        placeholder="Contoh: Pekerjaan selesai normal, komponen telah diganti."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="completeModalOpen = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="completeSubmitting" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 cursor-pointer">
                        <span x-text="completeSubmitting ? 'Menyimpan...' : 'Tandai Selesai'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Batalkan Tugas --}}
    <div
        x-show="cancelModalOpen"
        x-cloak
        @keydown.escape.window="cancelModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="cancelModalOpen = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-xl ring-1 ring-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Batalkan Tugas</h2>
                <button type="button" @click="cancelModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form @submit.prevent="submitCancelTask()" class="p-6 space-y-4">
                <div class="rounded-xl bg-rose-50/70 border border-rose-200 p-3 text-xs space-y-1">
                    <p class="text-rose-700">Manpower: <strong x-text="cancelTaskTarget?.manpowerName"></strong></p>
                    <p class="text-slate-900 font-semibold text-sm" x-text="cancelTaskTarget?.title"></p>
                </div>
                <div>
                    <label for="cancel-notes" class="block text-sm font-medium text-slate-700 mb-1">
                        Alasan Pembatalan (Opsional)
                    </label>
                    <textarea
                        id="cancel-notes"
                        rows="3"
                        x-model="cancelNotes"
                        placeholder="Contoh: Ruangan sedang dipakai rapat mendadak."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="cancelModalOpen = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Tutup
                    </button>
                    <button type="submit" :disabled="cancelSubmitting" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60 cursor-pointer">
                        <span x-text="cancelSubmitting ? 'Membatalkan...' : 'Ya, Batalkan Tugas'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
