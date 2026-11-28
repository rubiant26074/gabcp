<div
    x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            const type = detail.type || 'success';
            const title = detail.title || ({
                success: 'Berhasil',
                error: 'Gagal',
                warning: 'Perhatian',
                info: 'Informasi'
            }[type] || 'Notifikasi');

            this.toasts.push({ id, type, title, message: detail.message || '' });
            setTimeout(() => this.remove(id), detail.duration || 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    @notify.window="add($event.detail)"
    class="fixed top-4 right-4 z-50 flex flex-col gap-2.5 w-full max-w-sm pointer-events-none px-4 sm:px-0"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-x-4"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto rounded-xl border bg-white p-4 shadow-lg ring-1 ring-black/5 flex items-start gap-3"
            :class="{
                'border-emerald-200': toast.type === 'success',
                'border-rose-200': toast.type === 'error',
                'border-amber-200': toast.type === 'warning',
                'border-sky-200': toast.type === 'info',
            }"
        >
            <div class="shrink-0 mt-0.5">
                <template x-if="toast.type === 'success'">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    </span>
                </template>
                <template x-if="toast.type === 'error'">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </span>
                </template>
                <template x-if="toast.type === 'warning'">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" /></svg>
                    </span>
                </template>
                <template x-if="toast.type === 'info'">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-sky-100 text-sky-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </template>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-slate-900" x-text="toast.title"></p>
                <p class="mt-0.5 text-xs text-slate-600 leading-relaxed" x-text="toast.message"></p>
            </div>
            <button
                type="button"
                @click="remove(toast.id)"
                class="shrink-0 rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                aria-label="Tutup notifikasi"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
    </template>
</div>
