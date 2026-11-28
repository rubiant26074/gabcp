@extends('layouts.app')

@section('title', 'Tiket / Request GA')
@section('header', 'Portal Request & Tiket Internal GA')

@section('header-actions')
    <a
        href="{{ route('tickets.create') }}"
        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span>+ Ajukan Permintaan / Tiket</span>
    </a>
@endsection

@section('content')
@php
    $resolveOption = static function ($item, $key = null): array {
        if ($item instanceof \BackedEnum) {
            $val = (string) $item->value;
            $label = method_exists($item, 'label') ? $item->label() : ucfirst(str_replace(['_', '-'], ' ', $val));
            return [$val, $label];
        }
        $val = is_string($key) ? $key : (string) $item;
        $label = is_string($item) ? $item : ucfirst(str_replace(['_', '-'], ' ', $val));
        return [$val, $label];
    };
@endphp

<div class="space-y-4">
    {{-- Filter Pencarian --}}
    <form method="GET" action="{{ route('tickets.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-4">
            <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Tiket</label>
            <input
                id="search"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Kode tiket, judul, pelapor, atau departemen..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>

        <div class="lg:col-span-2">
            <label for="status" class="block text-xs font-medium text-slate-600 mb-1">Status</label>
            <select
                id="status"
                name="status"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">Semua Status</option>
                @foreach ($statuses ?? [] as $key => $item)
                    @php [$optVal, $optLabel] = $resolveOption($item, $key); @endphp
                    <option value="{{ $optVal }}" @selected((string) request('status') === $optVal)>
                        {{ $optLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="priority" class="block text-xs font-medium text-slate-600 mb-1">Prioritas</label>
            <select
                id="priority"
                name="priority"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">Semua Prioritas</option>
                @foreach ($priorities ?? [] as $key => $item)
                    @php [$optVal, $optLabel] = $resolveOption($item, $key); @endphp
                    <option value="{{ $optVal }}" @selected((string) request('priority') === $optVal)>
                        {{ $optLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="location_id" class="block text-xs font-medium text-slate-600 mb-1">Lokasi</label>
            <select
                id="location_id"
                name="location_id"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">Semua Lokasi</option>
                @foreach ($locations ?? [] as $loc)
                    <option value="{{ $loc->id }}" @selected((string) request('location_id') === (string) $loc->id)>
                        {{ $loc->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->filled('search') || request()->filled('status') || request()->filled('priority') || request()->filled('location_id'))
                <a href="{{ route('tickets.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Daftar Tiket --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Kode Tiket</th>
                        <th scope="col" class="px-5 py-3.5">Judul &amp; Lokasi/Aset</th>
                        <th scope="col" class="px-5 py-3.5">Pelapor / Departemen</th>
                        <th scope="col" class="px-5 py-3.5">Prioritas</th>
                        <th scope="col" class="px-5 py-3.5">Status</th>
                        <th scope="col" class="px-5 py-3.5">Tugas Terkait</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($tickets as $ticket)
                        @php
                            $ticketCode = $ticket->ticket_code ?? $ticket->code ?? ('TKT-' . str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT));
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2 py-1 rounded">
                                    {{ $ticketCode }}
                                </span>
                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $ticket->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                </p>
                            </td>

                            <td class="px-5 py-3.5">
                                <a href="{{ route('tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-blue-600 transition-colors">
                                    {{ $ticket->title }}
                                </a>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                    @if ($ticket->location)
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                            </svg>
                                            <span>{{ $ticket->location->name }}</span>
                                        </span>
                                    @endif
                                    @if ($ticket->asset)
                                        <span class="inline-flex items-center gap-1 text-indigo-600">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                            </svg>
                                            <span>{{ $ticket->asset->code }} - {{ $ticket->asset->name }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-medium text-slate-800">{{ $ticket->requester?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $ticket->requester_department ?: '-' }}</p>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :value="$ticket->priority" />
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :value="$ticket->status" />
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($ticket->task_id && $ticket->task)
                                    <a
                                        href="{{ route('tasks.show', $ticket->task_id) }}"
                                        class="inline-flex flex-col gap-0.5 rounded-lg border border-blue-200 bg-blue-50/60 px-2.5 py-1 text-xs hover:bg-blue-100/70 transition-colors"
                                    >
                                        <span class="font-semibold text-blue-700">Tugas #{{ $ticket->task_id }}</span>
                                        <span class="text-[11px] text-slate-600">
                                            {{ $ticket->task->manpower?->name ?? 'Belum ditugaskan' }}
                                        </span>
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada tugas</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <a
                                    href="{{ route('tickets.show', $ticket) }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors"
                                >
                                    <span>Lihat</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada tiket atau permintaan layanan GA.</p>
                                <p class="mt-1 text-xs">
                                    {{ ($canManage ?? false) ? 'Tiket yang diajukan karyawan akan muncul di sini untuk ditinjau dan dikonversi menjadi tugas.' : 'Klik tombol "+ Ajukan Permintaan / Tiket" di kanan atas untuk membuat permintaan baru.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets instanceof \Illuminate\Pagination\AbstractPaginator && $tickets->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
