@extends('layouts.app')

@section('title', 'Manajemen Aset')
@section('header', 'Manajemen Aset & Mesin')

@section('header-actions')
    <a
        href="{{ route('assets.create') }}"
        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span>Tambah Aset</span>
    </a>
@endsection

@section('content')
@php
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
@endphp

<div class="space-y-4">
    {{-- Filter Pencarian --}}
    <form method="GET" action="{{ route('assets.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-5">
            <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Aset</label>
            <input
                id="search"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Kode, nama, kategori, merk/model, atau serial number..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>

        <div class="lg:col-span-3">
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

        <div class="lg:col-span-2">
            <label for="status" class="block text-xs font-medium text-slate-600 mb-1">Status</label>
            <select
                id="status"
                name="status"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">Semua Status</option>
                @foreach ($statusLabels as $key => $label)
                    <option value="{{ $key }}" @selected((string) request('status') === (string) $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->filled('search') || request()->filled('location_id') || request()->filled('status'))
                <a href="{{ route('assets.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Daftar Aset --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Kode</th>
                        <th scope="col" class="px-5 py-3.5">Nama Aset</th>
                        <th scope="col" class="px-5 py-3.5">Kategori</th>
                        <th scope="col" class="px-5 py-3.5">Lokasi</th>
                        <th scope="col" class="px-5 py-3.5">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-center">Jumlah Tugas</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($assets as $asset)
                        @php
                            $rawStatus = $asset->status instanceof \BackedEnum ? $asset->status->value : (string) ($asset->status ?? 'operational');
                            $statusKey = strtolower($rawStatus);
                            $badgeClass = $statusStyles[$statusKey] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
                            $badgeLabel = $statusLabels[$statusKey] ?? ucfirst($rawStatus);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2 py-1 rounded">
                                    {{ $asset->code }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('assets.show', $asset) }}" class="font-semibold text-slate-900 hover:text-blue-600 transition-colors">
                                    {{ $asset->name }}
                                </a>
                                @if ($asset->brand_model)
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $asset->brand_model }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">
                                {{ $asset->category ?: '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">
                                @if ($asset->location)
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="h-3.5 w-3.5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                        </svg>
                                        <span>{{ $asset->location->name }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                    @if (! $asset->is_active)
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-200">
                                            Arsip
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                                    {{ number_format((int) ($asset->tasks_count ?? 0)) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('assets.show', $asset) }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Detail
                                    </a>
                                    <a
                                        href="{{ route('assets.qr', $asset) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100"
                                        title="Cetak Stiker QR Code"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                                        </svg>
                                        <span>QR</span>
                                    </a>
                                    <a
                                        href="{{ route('assets.edit', $asset) }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Edit
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('assets.destroy', $asset) }}"
                                        onsubmit="return confirm('Hapus aset {{ addslashes($asset->name) }} ({{ addslashes($asset->code) }})?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data aset / mesin.</p>
                                <p class="mt-1 text-xs">Tambahkan aset untuk melacak histori perawatan, jadwal tetap, dan mencetak stiker QR Code.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($assets instanceof \Illuminate\Pagination\AbstractPaginator && $assets->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $assets->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
