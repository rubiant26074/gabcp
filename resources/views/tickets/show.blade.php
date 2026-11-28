@extends('layouts.app')

@section('title', 'Detail Tiket')
@section('header', 'Detail Tiket / Request GA')

@section('content')
@php
    $statusValue = $ticket->status instanceof \BackedEnum ? $ticket->status->value : (string) ($ticket->status ?? 'open');
    $priorityValue = $ticket->priority instanceof \BackedEnum ? $ticket->priority->value : (string) ($ticket->priority ?? 'normal');
    $ticketCode = $ticket->ticket_code ?? $ticket->code ?? ('TKT-' . str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT));
@endphp

<div class="max-w-5xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Daftar Tiket</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri: Detail Tiket --}}
        <div class="{{ ($canManage && $statusValue === 'open') ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-5">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded">
                                {{ $ticketCode }}
                            </span>
                            <x-status-badge :value="$priorityValue" />
                            <x-status-badge :value="$statusValue" />
                        </div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $ticket->title }}</h2>
                    </div>

                    <div class="text-left sm:text-right text-xs text-slate-500">
                        <p>Diajukan pada:</p>
                        <p class="font-semibold text-slate-800">
                            {{ $ticket->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }} WIB
                        </p>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Deskripsi Permintaan / Masalah</h3>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $ticket->description ?: '-' }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-sm">
                        <div>
                            <p class="text-xs text-slate-500">Pelapor</p>
                            <p class="font-semibold text-slate-900 mt-0.5">{{ $ticket->requester?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">{{ $ticket->requester?->email ?? '' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Departemen</p>
                            <p class="font-semibold text-slate-900 mt-0.5">{{ $ticket->requester_department ?: '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Lokasi</p>
                            <p class="font-semibold text-slate-900 mt-0.5">
                                @if ($ticket->location)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-4 w-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                        </svg>
                                        <span>{{ $ticket->location->name }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 font-normal">-</span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Aset / Mesin</p>
                            <p class="font-semibold text-slate-900 mt-0.5">
                                @if ($ticket->asset)
                                    <a href="{{ \Illuminate\Support\Facades\Route::has('assets.show') ? route('assets.show', $ticket->asset) : '#' }}" class="inline-flex items-center gap-1.5 text-indigo-700 hover:text-indigo-800 hover:underline">
                                        <svg class="h-4 w-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                        </svg>
                                        <span>{{ $ticket->asset->code }} - {{ $ticket->asset->name }}</span>
                                    </a>
                                @else
                                    <span class="text-slate-400 font-normal">-</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Tautan ke Tugas Terkait --}}
                    @if ($ticket->task_id)
                        <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1">
                                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Tugas Ad-Hoc Terkait</p>
                                <p class="text-sm font-bold text-slate-900">
                                    #{{ $ticket->task_id }} — {{ $ticket->task?->title ?? $ticket->title }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                    <span>Pelaksana: <strong>{{ $ticket->task?->manpower?->name ?? '-' }}</strong></span>
                                    @if ($ticket->task?->status)
                                        <span>&bull;</span>
                                        <x-status-badge :value="$ticket->task->status" />
                                    @endif
                                </div>
                            </div>
                            <a
                                href="{{ route('tasks.show', $ticket->task_id) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
                            >
                                <span>Lihat Detail Tugas</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        </div>
                    @endif

                    {{-- Catatan Penyelesaian / Penolakan --}}
                    @if (filled($ticket->resolution_notes))
                        <div class="rounded-xl border {{ $statusValue === 'rejected' ? 'border-rose-200 bg-rose-50/70' : 'border-emerald-200 bg-emerald-50/70' }} p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider {{ $statusValue === 'rejected' ? 'text-rose-700' : 'text-emerald-700' }} mb-1">
                                {{ $statusValue === 'rejected' ? 'Alasan Penolakan Tiket' : 'Catatan Penyelesaian' }}
                            </h3>
                            <p class="text-sm {{ $statusValue === 'rejected' ? 'text-rose-900' : 'text-emerald-900' }} whitespace-pre-line">{{ $ticket->resolution_notes }}</p>
                            @if ($ticket->resolved_at)
                                <p class="mt-2 text-[11px] {{ $statusValue === 'rejected' ? 'text-rose-700/80' : 'text-emerald-700/80' }}">
                                    Diperbarui pada {{ \Illuminate\Support\Carbon::parse($ticket->resolved_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Panel Aksi Supervisor/Admin untuk Tiket Open --}}
        @if ($canManage && $statusValue === 'open')
            <div class="lg:col-span-5 space-y-5">
                {{-- Panel Konversi ke Tugas Ad-Hoc --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/60">
                        <h3 class="text-sm font-bold text-slate-900">Konversi ke Tugas Ad-Hoc</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tugaskan tiket ini kepada manpower lapangan untuk segera ditangani.</p>
                    </div>

                    <form
                        method="POST"
                        action="{{ \Illuminate\Support\Facades\Route::has('tickets.convert') ? route('tickets.convert', $ticket) : url("/tickets/{$ticket->id}/convert") }}"
                        class="p-5 space-y-4"
                    >
                        @csrf

                        <div>
                            <label for="manpower_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Pilih Manpower Pelaksana <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="manpower_id"
                                name="manpower_id"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            >
                                <option value="">-- Pilih Manpower --</option>
                                @foreach ($manpowers ?? [] as $mp)
                                    <option value="{{ $mp->id }}" @selected((string) old('manpower_id') === (string) $mp->id)>
                                        {{ $mp->name }}{{ $mp->code ? " ({$mp->code})" : '' }}{{ $mp->division ? " - {$mp->division}" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('manpower_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="estimated_minutes" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Estimasi Durasi (Menit) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="estimated_minutes"
                                type="number"
                                name="estimated_minutes"
                                value="{{ old('estimated_minutes', 60) }}"
                                min="5"
                                max="1440"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            >
                            @error('estimated_minutes')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3 cursor-pointer">
                            <input
                                type="checkbox"
                                name="auto_start"
                                value="1"
                                @checked(old('auto_start'))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span class="text-xs text-slate-700 leading-relaxed">
                                <strong class="block text-slate-900">Langsung Mulai Kerjakan</strong>
                                Status tugas langsung menjadi <em>Dikerjakan (In Progress)</em> saat dikonversi.
                            </span>
                        </label>

                        <button
                            type="submit"
                            class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors cursor-pointer"
                        >
                            Konversi ke Tugas Ad-Hoc
                        </button>
                    </form>
                </div>

                {{-- Form Tolak Tiket --}}
                <div class="rounded-2xl border border-rose-200 bg-white shadow-2xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-rose-100 bg-rose-50/50">
                        <h3 class="text-sm font-bold text-rose-900">Tolak Tiket</h3>
                        <p class="text-xs text-rose-700/80 mt-0.5">Tolak permintaan jika duplikat, di luar cakupan GA, atau tidak valid.</p>
                    </div>

                    <form
                        method="POST"
                        action="{{ \Illuminate\Support\Facades\Route::has('tickets.reject') ? route('tickets.reject', $ticket) : url("/tickets/{$ticket->id}/reject") }}"
                        onsubmit="return confirm('Yakin ingin menolak tiket {{ addslashes($ticketCode) }}?');"
                        class="p-5 space-y-4"
                    >
                        @csrf

                        <div>
                            <label for="resolution_notes" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="resolution_notes"
                                name="resolution_notes"
                                rows="3"
                                required
                                placeholder="Tuliskan alasan penolakan tiket agar diketahui oleh pelapor..."
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 focus:outline-none"
                            >{{ old('resolution_notes') }}</textarea>
                            @error('resolution_notes')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="w-full rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-rose-700 transition-colors cursor-pointer"
                        >
                            Tolak Tiket
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
