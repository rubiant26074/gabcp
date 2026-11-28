@php
    $statusRaw = old('status', isset($asset) && $asset->status instanceof \BackedEnum
        ? $asset->status->value
        : ($asset->status ?? 'operational'));

    $statusOptions = [
        'operational' => 'Operasional',
        'maintenance' => 'Maintenance',
        'broken' => 'Rusak',
        'inactive' => 'Nonaktif',
    ];
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="code" class="block text-sm font-medium text-slate-700 mb-1.5">
                Kode Aset <span class="text-rose-500">*</span>
            </label>
            <input
                id="code"
                name="code"
                type="text"
                required
                maxlength="50"
                value="{{ old('code', $asset->code ?? '') }}"
                placeholder="Contoh: AST-AC-001"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('code')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
                Nama Aset / Mesin <span class="text-rose-500">*</span>
            </label>
            <input
                id="name"
                name="name"
                type="text"
                required
                maxlength="150"
                value="{{ old('name', $asset->name ?? '') }}"
                placeholder="Contoh: AC Split Daikin 2 PK Ruang Rapat"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="category" class="block text-sm font-medium text-slate-700 mb-1.5">
                Kategori (Opsional)
            </label>
            <input
                id="category"
                name="category"
                type="text"
                maxlength="100"
                value="{{ old('category', $asset->category ?? '') }}"
                placeholder="Contoh: HVAC, Elektrikal, Genset, Pompa"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('category')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="location_id" class="block text-sm font-medium text-slate-700 mb-1.5">
                Lokasi Penempatan (Opsional)
            </label>
            <select
                id="location_id"
                name="location_id"
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">-- Pilih Lokasi --</option>
                @foreach ($locations ?? [] as $loc)
                    <option value="{{ $loc->id }}" @selected((string) old('location_id', $asset->location_id ?? '') === (string) $loc->id)>
                        {{ $loc->name }}
                    </option>
                @endforeach
            </select>
            @error('location_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="brand_model" class="block text-sm font-medium text-slate-700 mb-1.5">
                Merk / Model (Opsional)
            </label>
            <input
                id="brand_model"
                name="brand_model"
                type="text"
                maxlength="150"
                value="{{ old('brand_model', $asset->brand_model ?? '') }}"
                placeholder="Contoh: Daikin FTKC50TVM4"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('brand_model')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="serial_number" class="block text-sm font-medium text-slate-700 mb-1.5">
                Serial Number (Opsional)
            </label>
            <input
                id="serial_number"
                name="serial_number"
                type="text"
                maxlength="100"
                value="{{ old('serial_number', $asset->serial_number ?? '') }}"
                placeholder="Contoh: SN-2025-88412"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('serial_number')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-slate-700 mb-1.5">
                Status Kondisi <span class="text-rose-500">*</span>
            </label>
            <select
                id="status"
                name="status"
                required
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}" @selected((string) $statusRaw === (string) $val)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="notes" class="block text-sm font-medium text-slate-700 mb-1.5">
            Catatan Teknis (Opsional)
        </label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            placeholder="Spesifikasi tambahan, kapasitas, atau catatan perawatan berkala..."
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >{{ old('notes', $asset->notes ?? '') }}</textarea>
        @error('notes')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2.5 cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked((bool) old('is_active', $asset->is_active ?? true))
                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            <span class="text-sm font-medium text-slate-800">Status Aktif (Tampil di pilihan jadwal &amp; tugas)</span>
        </label>
        @error('is_active')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
