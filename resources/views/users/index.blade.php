@extends('layouts.app')

@section('title', 'Manajemen User')
@section('header', 'Manajemen Akun Pengguna')

@section('header-actions')
    <a
        href="{{ route('users.create') }}"
        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        <span>Tambah User</span>
    </a>
@endsection

@section('content')
<div class="space-y-4">
    {{-- Filter Pencarian --}}
    <form method="GET" action="{{ route('users.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama atau email pengguna..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>
        <select
            name="role"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
        >
            <option value="">Semua Role</option>
            @foreach ($roles as $roleOption)
                @php
                    $roleValue = is_object($roleOption) && isset($roleOption->slug)
                        ? $roleOption->slug
                        : ($roleOption instanceof \BackedEnum ? $roleOption->value : (string) $roleOption);
                    $roleLabel = is_object($roleOption) && isset($roleOption->name)
                        ? $roleOption->name
                        : (method_exists($roleOption, 'label') ? $roleOption->label() : ucfirst($roleValue));
                @endphp
                <option value="{{ $roleValue }}" @selected(request('role') === $roleValue)>
                    {{ $roleLabel }}
                </option>
            @endforeach
        </select>
        <div class="flex items-center gap-2">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->hasAny(['search', 'role']))
                <a href="{{ route('users.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Pengguna --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Manpower Tertaut</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $item)
                        @php
                            $parts = preg_split('/\s+/', trim($item->name));
                            $initials = count($parts) > 1
                                ? strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1))
                                : strtoupper(substr($item->name, 0, 2));
                            $isSelf = auth()->id() === $item->id;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 rounded-lg bg-slate-800 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $item->name }}</span>
                                        @if ($isSelf)
                                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700 ring-1 ring-inset ring-blue-200">
                                                Anda
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">
                                {{ $item->email }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge
                                    type="role"
                                    :value="$item->role"
                                    :label="method_exists($item, 'roleLabel') ? $item->roleLabel() : null"
                                    :color="method_exists($item, 'roleBadgeColor') ? $item->roleBadgeColor() : ($item->rbacRole?->badge_color ?? null)"
                                />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($item->manpower)
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-800">{{ $item->manpower->name }}</span>
                                        <span class="font-mono text-xs text-slate-500">({{ $item->manpower->code }})</span>
                                    </div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="{{ route('users.edit', $item) }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Edit
                                    </a>
                                    @unless ($isSelf)
                                        <form
                                            method="POST"
                                            action="{{ route('users.destroy', $item) }}"
                                            onsubmit="return confirm('Hapus akun pengguna {{ $item->name }}?');"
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
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data pengguna.</p>
                                <p class="mt-1 text-xs">Tambahkan akun pengguna baru atau ubah kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users instanceof \Illuminate\Pagination\AbstractPaginator && $users->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
