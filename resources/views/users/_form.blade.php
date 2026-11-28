@php
    $isEdit = isset($managedUser) && $managedUser->exists;
    $rawRole = $isEdit
        ? ($managedUser->role instanceof \BackedEnum ? $managedUser->role->value : ($managedUser->role ?? 'supervisor'))
        : 'supervisor';
    $currentRole = old('role', $rawRole);
    $currentManpowerId = old('manpower_id', $isEdit ? ($managedUser->manpower?->id ?? '') : '');
@endphp

<div class="space-y-5" x-data="{ role: @js($currentRole) }">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
                Nama Lengkap <span class="text-rose-500">*</span>
            </label>
            <input
                id="name"
                name="name"
                type="text"
                required
                maxlength="255"
                value="{{ old('name', $managedUser->name ?? '') }}"
                placeholder="Contoh: Siti Rahayu"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
                Alamat Email <span class="text-rose-500">*</span>
            </label>
            <input
                id="email"
                name="email"
                type="email"
                required
                maxlength="255"
                value="{{ old('email', $managedUser->email ?? '') }}"
                placeholder="Contoh: siti@ga.test"
                autocomplete="off"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('email')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="role" class="block text-sm font-medium text-slate-700 mb-1.5">
            Role Pengguna <span class="text-rose-500">*</span>
        </label>
        <select
            id="role"
            name="role"
            required
            x-model="role"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
            @foreach ($roles as $roleOption)
                @php
                    $roleValue = is_object($roleOption) && isset($roleOption->slug)
                        ? $roleOption->slug
                        : ($roleOption instanceof \BackedEnum ? $roleOption->value : (string) $roleOption);
                    $roleLabel = is_object($roleOption) && isset($roleOption->name)
                        ? $roleOption->name
                        : (method_exists($roleOption, 'label') ? $roleOption->label() : ucfirst($roleValue));
                @endphp
                <option value="{{ $roleValue }}" @selected($currentRole === $roleValue)>
                    {{ $roleLabel }}
                </option>
            @endforeach
        </select>
        @error('role')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
                Kata Sandi
                @unless ($isEdit)
                    <span class="text-rose-500">*</span>
                @endunless
            </label>
            <input
                id="password"
                name="password"
                type="password"
                @unless ($isEdit) required @endunless
                minlength="8"
                placeholder="{{ $isEdit ? 'Kosongkan jika tidak mengubah sandi' : 'Minimal 8 karakter' }}"
                autocomplete="new-password"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @if ($isEdit)
                <p class="mt-1 text-xs text-slate-500">Opsional: isi hanya jika ingin mengganti kata sandi akun ini.</p>
            @endif
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">
                Konfirmasi Kata Sandi
                @unless ($isEdit)
                    <span class="text-rose-500">*</span>
                @endunless
            </label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                @unless ($isEdit) required @endunless
                minlength="8"
                placeholder="Ulangi kata sandi"
                autocomplete="new-password"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('password_confirmation')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Tautkan ke Profil Manpower (Dinamis saat role === 'manpower') --}}
    <div
        x-show="role === 'manpower'"
        x-cloak
        x-transition
        class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-3"
    >
        <div>
            <label for="manpower_id" class="block text-sm font-semibold text-slate-900">
                Tautkan ke Profil Manpower (Opsional)
            </label>
            <p class="text-xs text-slate-500 mt-0.5">
                Pilih profil manpower agar akun ini terhubung dengan daftar tugas lapangan di portal <strong>Tugas Saya</strong>.
            </p>
        </div>

        <select
            id="manpower_id"
            name="manpower_id"
            :disabled="role !== 'manpower'"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
            <option value="">-- Tidak Ditautkan --</option>
            @foreach ($availableManpowers as $mp)
                <option value="{{ $mp->id }}" @selected((string) $currentManpowerId === (string) $mp->id)>
                    {{ $mp->name }} ({{ $mp->code }} — {{ $mp->division }})
                </option>
            @endforeach
        </select>
        @error('manpower_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
