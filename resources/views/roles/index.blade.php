@extends('layouts.app')

@section('title', 'Manajemen Role (RBAC)')
@section('header', 'Manajemen Role (RBAC)')

@section('header-actions')
    <a
        href="{{ route('roles.create') }}"
        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        <span>Tambah Role</span>
    </a>
@endsection

@section('content')
<div class="space-y-4">
    {{-- Filter Pencarian --}}
    <form method="GET" action="{{ route('roles.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama, slug, atau deskripsi role..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->filled('search'))
                <a href="{{ route('roles.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Daftar Role --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Nama Role</th>
                        <th class="px-5 py-3.5">Slug</th>
                        <th class="px-5 py-3.5">Warna Badge</th>
                        <th class="px-5 py-3.5">Permission</th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($roles as $role)
                        @php
                            $usersCount = (int) ($role->users_count ?? 0);
                            $permissionsCount = (int) ($role->permissions_count ?? 0);
                            $isSystem = (bool) ($role->is_system ?? false);
                            $canDelete = !$isSystem && $usersCount === 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-semibold text-slate-900">{{ $role->name }}</span>
                                    @if ($isSystem)
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                                            Sistem
                                        </span>
                                    @endif
                                </div>
                                @if ($role->description)
                                    <p class="mt-0.5 text-xs text-slate-500 line-clamp-1">{{ $role->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">
                                    {{ $role->slug }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge
                                    type="role"
                                    :value="$role->slug"
                                    :label="$role->name"
                                    :color="$role->badge_color"
                                />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">
                                <span class="font-medium text-slate-900">{{ $permissionsCount }}</span>
                                <span class="text-xs text-slate-500">hak akses</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">
                                <span class="font-medium text-slate-900">{{ $usersCount }}</span>
                                <span class="text-xs text-slate-500">user</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="{{ route('roles.edit', $role) }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Edit
                                    </a>
                                    @if ($canDelete)
                                        <form
                                            method="POST"
                                            action="{{ route('roles.destroy', $role) }}"
                                            onsubmit="return confirm('Hapus role {{ $role->name }}?');"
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
                                    @else
                                        <button
                                            type="button"
                                            disabled
                                            title="{{ $isSystem ? 'Role sistem tidak dapat dihapus' : 'Role masih digunakan oleh ' . $usersCount . ' user' }}"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-400 bg-slate-50 cursor-not-allowed"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data role.</p>
                                <p class="mt-1 text-xs">Tambahkan role baru atau ubah kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles instanceof \Illuminate\Pagination\AbstractPaginator && $roles->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $roles->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
