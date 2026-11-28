@extends('layouts.app')

@section('title', 'Edit Role')
@section('header', 'Edit Role (RBAC)')

@section('content')
<div class="max-w-4xl">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-semibold text-slate-900">Perbarui Role: {{ $role->name }}</h2>
                    @if ($role->is_system)
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                            Sistem
                        </span>
                    @endif
                </div>
                <p class="text-xs font-mono text-slate-500 mt-0.5">{{ $role->slug }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('roles.update', $role) }}" class="p-6 space-y-6">
            @csrf
            @method('PUT')
            @include('roles._form', ['role' => $role])

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a
                    href="{{ route('roles.index') }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
