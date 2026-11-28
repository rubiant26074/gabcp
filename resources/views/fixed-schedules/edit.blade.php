@extends('layouts.app')

@section('title', 'Edit Jadwal Tetap')
@section('header', 'Edit Jadwal Tetap')

@section('content')
<div class="max-w-2xl">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-900">Perbarui Jadwal: {{ $fixedSchedule->title }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">Perubahan berlaku untuk generate tugas berikutnya.</p>
        </div>

        <form method="POST" action="{{ route('fixed-schedules.update', $fixedSchedule) }}" class="p-6 space-y-6">
            @csrf
            @method('PUT')
            @include('fixed-schedules._form', ['fixedSchedule' => $fixedSchedule])

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a
                    href="{{ route('fixed-schedules.index') }}"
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
