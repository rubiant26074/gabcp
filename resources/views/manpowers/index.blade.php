@extends('layouts.app')

@section('title', 'Data Manpower')
@section('header', 'Data Manpower General Affair')

@section('header-actions')
    <a
        href="{{ route('manpowers.create') }}"
        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        <span>Tambah Manpower</span>
    </a>
@endsection

@section('content')
<div class="space-y-4">
    {{-- Filter Pencarian --}}
    <form method="GET" action="{{ route('manpowers.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama, kode/NIP, atau divisi..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>
        <select
            name="status"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
        >
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Non-Aktif</option>
        </select>
        <div class="flex items-center gap-2">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status']))
                <a href="{{ route('manpowers.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Manpower --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Manpower</th>
                        <th class="px-5 py-3.5">Kode / NIP</th>
                        <th class="px-5 py-3.5">Divisi / Keahlian</th>
                        <th class="px-5 py-3.5">No. HP</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($manpowers as $mp)
                        @php
                            $parts = preg_split('/\s+/', trim($mp->name));
                            $initials = count($parts) > 1
                                ? strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1))
                                : strtoupper(substr($mp->name, 0, 2));
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="h-9 w-9 rounded-lg text-white text-xs font-bold flex items-center justify-center shrink-0"
                                        style="background-color: {{ $mp->avatar_color ?: '#3B82F6' }}"
                                    >
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $mp->name }}</p>
                                        @if ($mp->user)
                                            <p class="text-[11px] text-teal-700 font-medium">Akun: {{ $mp->user->email }}</p>
                                        @endif
                                        @if ($mp->notes)
                                            <p class="text-xs text-slate-500 truncate max-w-xs">{{ $mp->notes }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-slate-700">
                                {{ $mp->code }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">
                                {{ $mp->division }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">
                                {{ $mp->phone ?: '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($mp->is_active)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-200">
                                        Non-Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="{{ route('manpowers.edit', $mp) }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Edit
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('manpowers.destroy', $mp) }}"
                                        onsubmit="return confirm('Hapus manpower {{ $mp->name }}? Riwayat tugas tetap aman.');"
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
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data manpower.</p>
                                <p class="mt-1 text-xs">Tambahkan staff GA terlebih dahulu untuk mulai memantau tugas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($manpowers instanceof \Illuminate\Pagination\AbstractPaginator && $manpowers->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $manpowers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
