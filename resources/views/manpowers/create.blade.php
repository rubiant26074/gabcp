@extends('layouts.app')

@section('title', 'Tambah Manpower')
@section('header', 'Tambah Data Manpower')

@section('content')
<div class="max-w-2xl">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-900">Profil Staff General Affair Baru</h2>
            <p class="text-xs text-slate-500 mt-0.5">Lengkapi identitas, divisi keahlian, dan warna kartu untuk dashboard.</p>
        </div>

        <form method="POST" action="{{ route('manpowers.store') }}" class="p-6 space-y-6">
            @csrf
            @include('manpowers._form')

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a
                    href="{{ route('manpowers.index') }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
                >
                    Simpan Manpower
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
