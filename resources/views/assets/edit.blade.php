@extends('layouts.app')

@section('title', 'Edit Aset')
@section('header', 'Edit Data Aset')

@section('content')
<div class="max-w-3xl">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-900">Perbarui Aset: {{ $asset->code }} — {{ $asset->name }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">Ubah informasi teknis, lokasi penempatan, atau status kondisi aset.</p>
        </div>

        <form method="POST" action="{{ route('assets.update', $asset) }}" class="p-6 space-y-6">
            @csrf
            @method('PUT')
            @include('assets._form', ['asset' => $asset])

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a
                    href="{{ route('assets.show', $asset) }}"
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
