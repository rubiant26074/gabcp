@extends('layouts.app')

@section('title', 'Pengaturan Notifikasi')
@section('header', 'Pengaturan Notifikasi Eksternal')

@section('content')
<div class="max-w-4xl space-y-6">
    <form method="POST" action="{{ route('settings.notifications.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Bagian 1: Telegram Bot --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">1. Telegram Bot</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kirim notifikasi operasional ke grup atasan GA dan langsung ke Telegram staff yang memiliki Chat ID.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ old('telegram_enabled', $setting->telegram_enabled ?? false) ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ old('telegram_enabled', $setting->telegram_enabled ?? false) ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    {{ old('telegram_enabled', $setting->telegram_enabled ?? false) ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="p-6 space-y-5">
                <div>
                    <input type="hidden" name="telegram_enabled" value="0">
                    <label for="telegram_enabled" class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input
                            id="telegram_enabled"
                            type="checkbox"
                            name="telegram_enabled"
                            value="1"
                            @checked((bool) old('telegram_enabled', $setting->telegram_enabled ?? false))
                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span class="text-sm font-medium text-slate-800">Aktifkan Notifikasi Telegram</span>
                    </label>
                    @error('telegram_enabled')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="telegram_bot_token" class="block text-sm font-medium text-slate-700">
                                Bot Token Telegram
                            </label>
                            @if ($hasTelegramToken)
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                    Token tersimpan
                                </span>
                            @endif
                        </div>
                        <input
                            id="telegram_bot_token"
                            name="telegram_bot_token"
                            type="password"
                            autocomplete="new-password"
                            placeholder="{{ $hasTelegramToken ? 'Kosongkan jika tidak ingin mengubah token' : 'Contoh: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz' }}"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                        @error('telegram_bot_token')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror

                        @if ($hasTelegramToken)
                            <div class="mt-2">
                                <input type="hidden" name="clear_telegram_token" value="0">
                                <label for="clear_telegram_token" class="inline-flex items-center gap-2 cursor-pointer">
                                    <input
                                        id="clear_telegram_token"
                                        type="checkbox"
                                        name="clear_telegram_token"
                                        value="1"
                                        @checked((bool) old('clear_telegram_token', false))
                                        class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                                    >
                                    <span class="text-xs font-medium text-rose-700">Hapus token Telegram tersimpan</span>
                                </label>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label for="telegram_chat_id" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Chat ID Grup / Atasan GA
                        </label>
                        <input
                            id="telegram_chat_id"
                            name="telegram_chat_id"
                            type="text"
                            maxlength="100"
                            value="{{ old('telegram_chat_id', $setting->telegram_chat_id ?? '') }}"
                            placeholder="Contoh: -1001234567890"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                        <p class="mt-1 text-[11px] text-slate-500">
                            Tujuan default untuk notifikasi menunggu approval atau eskalasi ke atasan GA.
                        </p>
                        @error('telegram_chat_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- Bagian 2: WhatsApp Gateway / Webhook --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">2. WhatsApp Gateway / Webhook</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Integrasikan endpoint gateway WhatsApp (Fonnte, Wablas, WAHA, atau webhook kustom) untuk pengiriman pesan otomatis.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ old('whatsapp_enabled', $setting->whatsapp_enabled ?? false) ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ old('whatsapp_enabled', $setting->whatsapp_enabled ?? false) ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    {{ old('whatsapp_enabled', $setting->whatsapp_enabled ?? false) ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="p-6 space-y-5">
                <div>
                    <input type="hidden" name="whatsapp_enabled" value="0">
                    <label for="whatsapp_enabled" class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input
                            id="whatsapp_enabled"
                            type="checkbox"
                            name="whatsapp_enabled"
                            value="1"
                            @checked((bool) old('whatsapp_enabled', $setting->whatsapp_enabled ?? false))
                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span class="text-sm font-medium text-slate-800">Aktifkan Notifikasi WhatsApp</span>
                    </label>
                    @error('whatsapp_enabled')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="whatsapp_webhook_url" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Webhook / API Endpoint URL
                    </label>
                    <input
                        id="whatsapp_webhook_url"
                        name="whatsapp_webhook_url"
                        type="url"
                        maxlength="500"
                        value="{{ old('whatsapp_webhook_url', $setting->whatsapp_webhook_url ?? '') }}"
                        placeholder="Contoh: https://api.gateway-anda.com/send-message"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                    @error('whatsapp_webhook_url')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="whatsapp_api_token" class="block text-sm font-medium text-slate-700">
                                API Token / Bearer Key
                            </label>
                            @if ($hasWhatsappToken)
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                    Token tersimpan
                                </span>
                            @endif
                        </div>
                        <input
                            id="whatsapp_api_token"
                            name="whatsapp_api_token"
                            type="password"
                            autocomplete="new-password"
                            placeholder="{{ $hasWhatsappToken ? 'Kosongkan jika tidak ingin mengubah token' : 'Masukkan API token gateway WhatsApp' }}"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                        @error('whatsapp_api_token')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror

                        @if ($hasWhatsappToken)
                            <div class="mt-2">
                                <input type="hidden" name="clear_whatsapp_token" value="0">
                                <label for="clear_whatsapp_token" class="inline-flex items-center gap-2 cursor-pointer">
                                    <input
                                        id="clear_whatsapp_token"
                                        type="checkbox"
                                        name="clear_whatsapp_token"
                                        value="1"
                                        @checked((bool) old('clear_whatsapp_token', false))
                                        class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                                    >
                                    <span class="text-xs font-medium text-rose-700">Hapus token WhatsApp tersimpan</span>
                                </label>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label for="whatsapp_default_target" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Nomor / ID Grup Tujuan Default Atasan GA
                        </label>
                        <input
                            id="whatsapp_default_target"
                            name="whatsapp_default_target"
                            type="text"
                            maxlength="100"
                            value="{{ old('whatsapp_default_target', $setting->whatsapp_default_target ?? '') }}"
                            placeholder="Contoh: 6281234567890 atau 1203630...@g.us"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                        <p class="mt-1 text-[11px] text-slate-500">
                            Gunakan format nomor internasional (mis. 628...) atau ID grup sesuai ketentuan gateway.
                        </p>
                        @error('whatsapp_default_target')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- Bagian 3: Pemicu Event --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">3. Pemicu Event Notifikasi</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih kejadian operasional yang akan memicu pengiriman notifikasi ke channel eksternal aktif.
                </p>
            </div>

            <div class="p-6 space-y-4">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <input type="hidden" name="notify_on_task_assigned" value="0">
                    <label for="notify_on_task_assigned" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="notify_on_task_assigned"
                            type="checkbox"
                            name="notify_on_task_assigned"
                            value="1"
                            @checked((bool) old('notify_on_task_assigned', $setting->notify_on_task_assigned ?? true))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Tugas Baru Ditugaskan (Task Assigned)</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Kirim pesan ke staff terkait saat tugas baru dibuat atau ditugaskan kepadanya.</span>
                        </span>
                    </label>
                    @error('notify_on_task_assigned')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <input type="hidden" name="notify_on_waiting_approval" value="0">
                    <label for="notify_on_waiting_approval" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="notify_on_waiting_approval"
                            type="checkbox"
                            name="notify_on_waiting_approval"
                            value="1"
                            @checked((bool) old('notify_on_waiting_approval', $setting->notify_on_waiting_approval ?? true))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Menunggu Approval Atasan (Waiting Approval)</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Kirim notifikasi ke tujuan default atasan GA saat staff mengirim bukti kerja untuk ditinjau.</span>
                        </span>
                    </label>
                    @error('notify_on_waiting_approval')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <input type="hidden" name="notify_on_approval_decision" value="0">
                    <label for="notify_on_approval_decision" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="notify_on_approval_decision"
                            type="checkbox"
                            name="notify_on_approval_decision"
                            value="1"
                            @checked((bool) old('notify_on_approval_decision', $setting->notify_on_approval_decision ?? true))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Keputusan Approval / Revisi (Approved / Rejected)</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Beri tahu staff ketika tugas disetujui atau dikembalikan untuk revisi.</span>
                        </span>
                    </label>
                    @error('notify_on_approval_decision')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <input type="hidden" name="notify_on_task_overdue" value="0">
                    <label for="notify_on_task_overdue" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="notify_on_task_overdue"
                            type="checkbox"
                            name="notify_on_task_overdue"
                            value="1"
                            @checked((bool) old('notify_on_task_overdue', $setting->notify_on_task_overdue ?? true))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Pengingat Tugas Mendekati Batas Waktu / Overdue</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Kirim pengingat otomatis kepada staff ketika tugas mendekati batas waktu atau sudah melewati tenggat.</span>
                        </span>
                    </label>
                    @error('notify_on_task_overdue')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-end">
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer"
                >
                    Simpan Pengaturan
                </button>
            </div>
        </section>
    </form>

    {{-- Form Terpisah: Uji Coba Pengiriman Notifikasi --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-900">Uji Koneksi &amp; Kirim Pesan Tes</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Simpan pengaturan terlebih dahulu sebelum melakukan uji kirim ke channel Telegram atau WhatsApp.
            </p>
        </div>

        <div class="p-6 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('settings.notifications.test') }}">
                @csrf
                <input type="hidden" name="channel" value="telegram">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-2xs hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500/20 cursor-pointer"
                >
                    <svg class="h-4 w-4 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    <span>Tes Kirim Telegram</span>
                </button>
            </form>

            <form method="POST" action="{{ route('settings.notifications.test') }}">
                @csrf
                <input type="hidden" name="channel" value="whatsapp">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-2xs hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 cursor-pointer"
                >
                    <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                    </svg>
                    <span>Tes Kirim WhatsApp</span>
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
