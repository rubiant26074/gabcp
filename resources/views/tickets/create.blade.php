@extends('layouts.app')

@section('title', 'Ajukan Permintaan / Tiket')
@section('header', 'Ajukan Permintaan / Tiket GA')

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

<div class="max-w-3xl space-y-4">
    <div>
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Daftar Tiket</span>
        </a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-900">Formulir Permintaan Layanan / Perbaikan GA</h2>
            <p class="text-xs text-slate-500 mt-0.5">Sampaikan kendala fasilitas, perbaikan aset, atau kebutuhan layanan General Affair agar segera ditindaklanjuti tim GA.</p>
        </div>

        <form method="POST" action="{{ route('tickets.store') }}" class="p-6 space-y-5">
            @csrf

            <div>
                <label for="title" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Judul Permintaan / Keluhan <span class="text-rose-500">*</span>
                </label>
                <input
                    id="title"
                    type="text"
                    name="title"
                    value="{{ old('title') }}"
                    required
                    placeholder="Contoh: AC Ruang Meeting Lt. 2 tidak dingin / Lampu koridor mati"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                @error('title')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="requester_department" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Departemen / Unit Kerja
                    </label>
                    <input
                        id="requester_department"
                        type="text"
                        name="requester_department"
                        value="{{ old('requester_department') }}"
                        placeholder="Contoh: HRD, Finance, Produksi, Gudang"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                    @error('requester_department')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="priority" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Tingkat Prioritas <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="priority"
                        name="priority"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        @foreach ($priorities ?? [] as $key => $item)
                            @php [$optVal, $optLabel] = $resolveOption($item, $key); @endphp
                            <option value="{{ $optVal }}" @selected(old('priority', 'normal') === $optVal)>
                                {{ $optLabel }}
                            </option>
                        @endforeach
                    </select>
                    @error('priority')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="location_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Lokasi Kejadian / Area
                    </label>
                    <select
                        id="location_id"
                        name="location_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="">-- Pilih Lokasi (Opsional) --</option>
                        @foreach ($locations ?? [] as $loc)
                            <option value="{{ $loc->id }}" @selected((string) old('location_id') === (string) $loc->id)>
                                {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('location_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="asset_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Aset / Mesin Terkait
                    </label>
                    <select
                        id="asset_id"
                        name="asset_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="">-- Pilih Aset (Opsional) --</option>
                        @foreach ($assets ?? [] as $asset)
                            <option value="{{ $asset->id }}" @selected((string) old('asset_id') === (string) $asset->id)>
                                {{ $asset->code }} - {{ $asset->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('asset_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Deskripsi Detail Masalah / Kebutuhan <span class="text-rose-500">*</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    required
                    placeholder="Jelaskan detail kondisi, lokasi spesifik, atau urgensi permintaan Anda..."
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a
                    href="{{ route('tickets.index') }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
                >
                    Kirim Tiket
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
