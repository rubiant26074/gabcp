@extends('layouts.app')

@section('title', 'Backup & Restore Database')
@section('header', 'Backup & Restore Database')

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="{ restoreConfirm: '', hasFile: false }">
    {{-- Ringkasan Data Saat Ini --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Ringkasan Data Database Saat Ini</h2>
            <p class="text-xs text-slate-500 mt-0.5">Jumlah baris data aktif di database sebelum Anda melakukan backup atau restore.</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            @php
                $cards = [
                    ['label' => 'User', 'count' => $summary['users'] ?? 0],
                    ['label' => 'Role (RBAC)', 'count' => $summary['roles'] ?? 0],
                    ['label' => 'Manpower', 'count' => $summary['manpowers'] ?? 0],
                    ['label' => 'Lokasi', 'count' => $summary['locations'] ?? 0],
                    ['label' => 'Aset', 'count' => $summary['assets'] ?? 0],
                    ['label' => 'Jadwal Tetap', 'count' => $summary['fixed_schedules'] ?? 0],
                    ['label' => 'Tugas', 'count' => $summary['tasks'] ?? 0],
                    ['label' => 'Foto Bukti', 'count' => $summary['task_evidences'] ?? 0],
                    ['label' => 'Tiket GA', 'count' => $summary['service_tickets'] ?? 0],
                    ['label' => 'Log Aktivitas', 'count' => $summary['activity_logs'] ?? 0],
                ];
            @endphp

            @foreach ($cards as $card)
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                    <p class="text-[11px] font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-1 text-xl font-bold text-slate-900 tabular-nums">{{ number_format($card['count']) }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Kartu Backup Database --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs flex flex-col justify-between space-y-5">
            <div class="space-y-3">
                <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Backup Database</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Unduh seluruh data aplikasi (User, Role, Manpower, Lokasi, Aset, Jadwal Tetap, Tugas, Checklist, Material, Tiket, dan Pengaturan) dalam satu file <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-mono text-slate-800">.json</code> terverifikasi checksum SHA-256.
                </p>
                <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-3 text-xs text-blue-900">
                    <strong>Tips:</strong> Simpan file backup secara berkala sebelum melakukan reset database atau perubahan besar.
                </div>
            </div>

            <form method="POST" action="{{ route('system.backup.download') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-3 text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download Backup Database (.json)</span>
                </button>
            </form>
        </section>

        {{-- Kartu Restore Database --}}
        <section class="rounded-2xl border border-amber-200 bg-white p-5 sm:p-6 shadow-2xs space-y-5">
            <div class="space-y-3">
                <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Restore Database</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Pulihkan seluruh data dari file backup <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-mono text-slate-800">.json</code> yang pernah diunduh. Data saat ini akan digantikan oleh data dari file backup.
                </p>
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3 text-xs text-rose-800">
                    <strong>Perhatian:</strong> Proses restore akan menimpa seluruh data saat ini. Pastikan Anda sudah memiliki backup terbaru sebelum melanjutkan.
                </div>
            </div>

            <form method="POST" action="{{ route('system.restore') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="backup_file" class="block text-xs font-semibold text-slate-700 mb-1">
                        Pilih File Backup (.json) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="backup_file"
                        type="file"
                        name="backup_file"
                        accept=".json,application/json"
                        required
                        @change="hasFile = $event.target.files.length > 0"
                        class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-900 cursor-pointer"
                    >
                    @error('backup_file')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="restore_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">
                        Ketik <span class="font-bold text-rose-600">RESTORE</span> untuk konfirmasi:
                    </label>
                    <input
                        id="restore_confirmation"
                        type="text"
                        name="confirmation"
                        x-model="restoreConfirm"
                        placeholder="RESTORE"
                        autocomplete="off"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                    >
                    @error('confirmation')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    :disabled="!hasFile || restoreConfirm !== 'RESTORE'"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-amber-600 hover:bg-amber-700 px-4 py-3 text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>Restore Database Sekarang</span>
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
