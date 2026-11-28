@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('header', 'Audit Trail & Log Aktivitas')

@section('content')
<div class="space-y-4">
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('activity-logs.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-4">
                <label for="filter-search" class="sr-only">Cari deskripsi atau pelaku</label>
                <input
                    id="filter-search"
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari deskripsi atau nama pelaku..."
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="filter-action" class="sr-only">Filter Aksi</label>
                <select
                    id="filter-action"
                    name="action"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Aksi</option>
                    @foreach ($actions as $actionOption)
                        <option value="{{ $actionOption }}" @selected(request('action') === $actionOption)>
                            {{ $actionOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="filter-user" class="sr-only">Filter Pelaku</label>
                <select
                    id="filter-user"
                    name="user_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Pelaku</option>
                    @foreach ($users as $userOption)
                        <option value="{{ $userOption->id }}" @selected((string) request('user_id') === (string) $userOption->id)>
                            {{ $userOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="filter-date" class="sr-only">Filter Tanggal</label>
                <input
                    id="filter-date"
                    type="date"
                    name="date"
                    value="{{ request('date') }}"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div class="lg:col-span-1 flex items-center gap-2 lg:justify-end">
                <button
                    type="submit"
                    class="flex-1 lg:flex-none rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 transition-colors cursor-pointer"
                >
                    Filter
                </button>
                @if (collect(['search', 'action', 'user_id', 'date'])->contains(fn ($key) => filled(request($key))))
                    <a
                        href="{{ route('activity-logs.index') }}"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition-colors"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Tabel Log Aktivitas --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Waktu (WIB)</th>
                        <th class="px-5 py-3.5">Pelaku</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5">IP Address</th>
                        <th class="px-5 py-3.5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($logs as $log)
                        @php
                            $actorName = $log->user?->name ?? $log->user_name ?? 'Sistem';
                            $actionStr = (string) ($log->action ?? '');
                            $badgeClass = match (true) {
                                str_starts_with($actionStr, 'task.') => 'bg-blue-50 text-blue-700 ring-blue-200',
                                str_starts_with($actionStr, 'role.') => 'bg-purple-50 text-purple-700 ring-purple-200',
                                str_starts_with($actionStr, 'user.') => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                str_starts_with($actionStr, 'system.') => 'bg-rose-50 text-rose-700 ring-rose-200',
                                default => 'bg-slate-100 text-slate-700 ring-slate-200',
                            };
                            $hasProperties = ! empty($log->properties);
                        @endphp
                        <tr x-data="{ open: false }" class="hover:bg-slate-50/70 align-top">
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">
                                @if ($log->created_at)
                                    <span class="font-medium text-slate-800">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                                    <span class="block text-xs text-slate-500">{{ $log->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-semibold text-slate-900">{{ $actorName }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset font-mono {{ $badgeClass }}">
                                    {{ $actionStr !== '' ? $actionStr : '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 min-w-[240px]">
                                <p>{{ $log->description }}</p>
                                @if ($hasProperties)
                                    <div x-show="open" x-cloak x-transition class="mt-2.5">
                                        <pre class="max-w-xl overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100 font-mono leading-relaxed">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-mono text-xs text-slate-600">{{ $log->ip_address ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                @if ($hasProperties)
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                    >
                                        <span x-text="open ? 'Tutup' : 'Properties'">Properties</span>
                                        <svg
                                            class="h-3.5 w-3.5 transition-transform duration-150"
                                            :class="open ? 'rotate-180' : ''"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada catatan log aktivitas.</p>
                                <p class="mt-1 text-xs">Aktivitas sistem akan tercatat di sini atau coba ubah filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs instanceof \Illuminate\Pagination\AbstractPaginator && $logs->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $logs->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
