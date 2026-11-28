<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
            Nama Lokasi <span class="text-rose-500">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            required
            maxlength="100"
            value="{{ old('name', $location->name ?? '') }}"
            placeholder="Contoh: Gedung A - Lantai 2, Area Parkir Timur"
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
        @error('name')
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
                @checked((bool) old('is_active', $location->is_active ?? true))
                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            <span class="text-sm font-medium text-slate-800">Status Aktif (Tampil di pilihan jadwal &amp; tugas)</span>
        </label>
        @error('is_active')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
