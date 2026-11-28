@php
    $isEdit = isset($manpower) && $manpower->exists;
    $presetColors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899', '#06B6D4', '#6366F1'];
    $currentColor = old('avatar_color', $manpower->avatar_color ?? '#3B82F6');
@endphp

<div class="space-y-5" x-data="{ color: @js($currentColor) }">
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
                maxlength="100"
                value="{{ old('name', $manpower->name ?? '') }}"
                placeholder="Contoh: Budi Santoso"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="code" class="block text-sm font-medium text-slate-700 mb-1.5">
                Kode / NIP Staff <span class="text-rose-500">*</span>
            </label>
            <input
                id="code"
                name="code"
                type="text"
                required
                maxlength="30"
                value="{{ old('code', $manpower->code ?? '') }}"
                placeholder="Contoh: GA-001"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('code')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="division" class="block text-sm font-medium text-slate-700 mb-1.5">
            Divisi / Keahlian <span class="text-rose-500">*</span>
        </label>
        <input
            id="division"
            name="division"
            type="text"
            required
            maxlength="60"
            value="{{ old('division', $manpower->division ?? '') }}"
            placeholder="Contoh: Teknisi Listrik, Kebersihan, Kurir"
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
        @error('division')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700 mb-1.5">
                No. HP / WhatsApp
            </label>
            <input
                id="phone"
                name="phone"
                type="text"
                maxlength="25"
                value="{{ old('phone', $manpower->phone ?? '') }}"
                placeholder="Contoh: 081234567890"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('phone')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="telegram_chat_id" class="block text-sm font-medium text-slate-700 mb-1.5">
                Telegram Chat ID Staff (Opsional)
            </label>
            <input
                id="telegram_chat_id"
                name="telegram_chat_id"
                type="text"
                maxlength="64"
                value="{{ old('telegram_chat_id', $manpower->telegram_chat_id ?? '') }}"
                placeholder="Contoh: 123456789"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            <p class="mt-1 text-[11px] text-slate-500">Digunakan untuk mengirim notifikasi tugas baru &amp; revisi langsung ke Telegram staff.</p>
            @error('telegram_chat_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-start">
        <div>
            <label for="avatar_color" class="block text-sm font-medium text-slate-700 mb-1.5">
                Warna Avatar Kartu
            </label>
            <div class="flex items-center gap-3">
                <input
                    id="avatar_color"
                    name="avatar_color"
                    type="color"
                    x-model="color"
                    class="h-10 w-14 rounded-lg border border-slate-300 bg-white p-1 cursor-pointer"
                >
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($presetColors as $hex)
                        <button
                            type="button"
                            @click="color = '{{ $hex }}'"
                            style="background-color: {{ $hex }}"
                            class="h-6 w-6 rounded-full ring-2 ring-offset-1 transition-transform hover:scale-110 cursor-pointer"
                            :class="color.toUpperCase() === '{{ $hex }}' ? 'ring-slate-800 scale-110' : 'ring-transparent'"
                            aria-label="Pilih warna {{ $hex }}"
                        ></button>
                    @endforeach
                </div>
            </div>
            @error('avatar_color')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="pt-1 sm:pt-7">
            <input type="hidden" name="is_active" value="0">
            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked((bool) old('is_active', $manpower->is_active ?? true))
                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                >
                <span class="text-sm font-medium text-slate-800">Status Aktif (Tampil di Dashboard Monitoring)</span>
            </label>
            @error('is_active')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="notes" class="block text-sm font-medium text-slate-700 mb-1.5">
            Catatan Profil (Opsional)
        </label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            placeholder="Area kerja, jam shift, atau keahlian khusus..."
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >{{ old('notes', $manpower->notes ?? '') }}</textarea>
        @error('notes')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Seksi Akun Login Portal Manpower (Opsional) --}}
    @php
        $linkedUser = $isEdit ? $manpower->user : null;
    @endphp
    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Akun Login Staff (Portal Manpower — Opsional)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Buat atau tautkan akun login agar staff dapat mengakses portal mobile <strong>Tugas Saya</strong> dan mengunggah foto bukti kerja.
                </p>
            </div>
            @if ($linkedUser)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-2.5 py-1 text-xs font-medium text-teal-700 ring-1 ring-inset ring-teal-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                    Akun Tertaut
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="account_email" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Email Login Staff
                </label>
                <input
                    id="account_email"
                    name="account_email"
                    type="email"
                    maxlength="255"
                    value="{{ old('account_email', $linkedUser?->email ?? '') }}"
                    placeholder="Contoh: budi@ga.test"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                @error('account_email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="account_password" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Kata Sandi Akun
                </label>
                <input
                    id="account_password"
                    name="account_password"
                    type="password"
                    minlength="8"
                    placeholder="{{ $linkedUser ? 'Kosongkan jika tidak mengubah sandi' : 'Min. 8 karakter (wajib jika email diisi)' }}"
                    autocomplete="new-password"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                @error('account_password')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @if ($linkedUser)
            <div class="pt-1 border-t border-slate-200/80">
                <input type="hidden" name="unlink_account" value="0">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="unlink_account"
                        value="1"
                        @checked((bool) old('unlink_account', false))
                        class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                    >
                    <span class="text-xs font-medium text-rose-700">
                        Putuskan tautan akun login ({{ $linkedUser->email }}) dari manpower ini
                    </span>
                </label>
                @error('unlink_account')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>
</div>
