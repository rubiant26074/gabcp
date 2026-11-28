@php
    $isEdit = isset($role) && $role->exists;
    $isSystem = $isEdit && (bool) ($role->is_system ?? false);

    $currentColor = old('badge_color', $isEdit ? ($role->badge_color ?? 'slate') : 'blue');

    $existingPermissionIds = $isEdit && $role->relationLoaded('permissions')
        ? $role->permissions->pluck('id')->all()
        : ($isEdit ? $role->permissions()->pluck('id')->all() : []);

    $selectedPermissionIds = array_values(array_map(
        'strval',
        (array) old('permissions', $existingPermissionIds)
    ));

    $colorOptions = [
        'indigo' => ['label' => 'Indigo', 'dot' => 'bg-indigo-500', 'pill' => 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
        'sky' => ['label' => 'Sky', 'dot' => 'bg-sky-500', 'pill' => 'bg-sky-50 text-sky-700 ring-sky-200'],
        'teal' => ['label' => 'Teal', 'dot' => 'bg-teal-500', 'pill' => 'bg-teal-50 text-teal-700 ring-teal-200'],
        'blue' => ['label' => 'Biru', 'dot' => 'bg-blue-500', 'pill' => 'bg-blue-50 text-blue-700 ring-blue-200'],
        'emerald' => ['label' => 'Hijau', 'dot' => 'bg-emerald-500', 'pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'amber' => ['label' => 'Kuning', 'dot' => 'bg-amber-500', 'pill' => 'bg-amber-50 text-amber-700 ring-amber-200'],
        'rose' => ['label' => 'Merah', 'dot' => 'bg-rose-500', 'pill' => 'bg-rose-50 text-rose-700 ring-rose-200'],
        'violet' => ['label' => 'Ungu', 'dot' => 'bg-violet-500', 'pill' => 'bg-violet-50 text-violet-700 ring-violet-200'],
        'slate' => ['label' => 'Abu-abu', 'dot' => 'bg-slate-500', 'pill' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    ];
@endphp

<div
    class="space-y-6"
    x-data="{
        badgeColor: @js($currentColor),
        selectedPermissions: @js($selectedPermissionIds),
        selectGroup(ids) {
            const set = new Set(this.selectedPermissions.map(String));
            ids.forEach(id => set.add(String(id)));
            this.selectedPermissions = Array.from(set);
        },
        deselectGroup(ids) {
            const removeSet = new Set(ids.map(String));
            this.selectedPermissions = this.selectedPermissions.filter(id => !removeSet.has(String(id)));
        },
        groupSelectedCount(ids) {
            const selectedSet = new Set(this.selectedPermissions.map(String));
            return ids.filter(id => selectedSet.has(String(id))).length;
        }
    }"
>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
                Nama Role <span class="text-rose-500">*</span>
            </label>
            <input
                id="name"
                name="name"
                type="text"
                required
                maxlength="100"
                value="{{ old('name', $role->name ?? '') }}"
                placeholder="Contoh: Koordinator Lapangan"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-slate-700 mb-1.5">
                Slug Role
                @unless ($isSystem)
                    <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                @endunless
            </label>
            <input
                id="slug"
                name="slug"
                type="text"
                maxlength="100"
                value="{{ old('slug', $role->slug ?? '') }}"
                placeholder="Otomatis dari nama role jika kosong"
                @if ($isSystem) readonly @endif
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none {{ $isSystem ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'text-slate-900' }}"
            >
            @if ($isSystem)
                <p class="mt-1 text-xs text-slate-500">Slug role sistem dikunci untuk menjaga kompatibilitas aplikasi.</p>
            @else
                <p class="mt-1 text-xs text-slate-500">Kosongkan untuk membuat slug otomatis (contoh: <span class="font-mono">koordinator-lapangan</span>).</p>
            @endif
            @error('slug')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Pilihan Warna Badge --}}
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-2">
            Warna Badge <span class="text-rose-500">*</span>
        </label>
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2">
            @foreach ($colorOptions as $colorKey => $colorMeta)
                <label
                    class="relative flex items-center gap-2 rounded-lg border px-2.5 py-2 text-xs font-medium cursor-pointer transition-all"
                    :class="badgeColor === @js($colorKey) ? 'border-blue-500 bg-blue-50/50 ring-2 ring-blue-500/20 text-slate-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                >
                    <input
                        type="radio"
                        name="badge_color"
                        value="{{ $colorKey }}"
                        x-model="badgeColor"
                        class="sr-only"
                    >
                    <span class="h-3 w-3 rounded-full shrink-0 {{ $colorMeta['dot'] }}"></span>
                    <span class="truncate">{{ $colorMeta['label'] }}</span>
                </label>
            @endforeach
        </div>
        @error('badge_color')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Deskripsi --}}
    <div>
        <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">
            Deskripsi Role <span class="text-xs font-normal text-slate-400">(Opsional)</span>
        </label>
        <textarea
            id="description"
            name="description"
            rows="2"
            maxlength="500"
            placeholder="Jelaskan tanggung jawab dan cakupan akses role ini..."
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >{{ old('description', $role->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Matriks Checkbox Permissions per Grup --}}
    <div class="pt-2 border-t border-slate-100 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Matriks Hak Akses (Permissions)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih hak akses yang dimiliki oleh role ini. Total dipilih:
                    <span class="font-semibold text-blue-600" x-text="selectedPermissions.length"></span> hak akses.
                </p>
            </div>
        </div>

        @error('permissions')
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">
                {{ $message }}
            </div>
        @enderror
        @error('permissions.*')
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">
                {{ $message }}
            </div>
        @enderror

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($permissionGroups as $groupName => $permissions)
                @php
                    $groupIds = $permissions->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
                @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/50 overflow-hidden flex flex-col">
                    <div class="px-4 py-3 border-b border-slate-200 bg-white flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 truncate">
                                {{ $groupName ?: 'Umum' }}
                            </h4>
                            <p class="text-[11px] text-slate-500">
                                <span x-text="groupSelectedCount(@js($groupIds))"></span> / {{ count($groupIds) }} dipilih
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="selectGroup(@js($groupIds))"
                                class="rounded-md border border-blue-200 bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700 hover:bg-blue-100 transition-colors cursor-pointer"
                            >
                                Pilih Semua
                            </button>
                            <button
                                type="button"
                                @click="deselectGroup(@js($groupIds))"
                                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                            >
                                Hapus Semua
                            </button>
                        </div>
                    </div>

                    <div class="p-3 space-y-2 flex-1">
                        @foreach ($permissions as $permission)
                            <label class="flex items-start gap-2.5 rounded-lg border border-transparent bg-white p-2.5 shadow-2xs hover:border-slate-200 cursor-pointer transition-colors">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->id }}"
                                    x-model="selectedPermissions"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                >
                                <div class="min-w-0 flex-1">
                                    <span class="block text-xs font-semibold text-slate-900">{{ $permission->name }}</span>
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $permission->slug }}</span>
                                    @if (!empty($permission->description))
                                        <span class="block mt-0.5 text-[11px] text-slate-500 leading-snug">{{ $permission->description }}</span>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                    Belum ada daftar permission yang tersedia di database.
                </div>
            @endforelse
        </div>
    </div>
</div>
