@extends('layouts.app')

@section('title', 'Daftar & Riwayat Tugas')
@section('header', 'Daftar & Riwayat Tugas')

@section('content')
<div
    class="space-y-4"
    x-data="{
        loadingTaskId: null,
        async runAction(taskId, action, body = null) {
            if (action === 'cancel' && !confirm('Batalkan tugas ini?')) return;
            this.loadingTaskId = taskId;
            try {
                const { ok, status, data } = await window.apiFetch(`/ajax/tasks/${taskId}/${action}`, {
                    method: 'POST',
                    ...(body ? { body: JSON.stringify(body) } : {}),
                });
                if (ok) {
                    window.notifyToast(data.message || 'Status tugas diperbarui.', 'success');
                    setTimeout(() => window.location.reload(), 500);
                } else if (status === 409) {
                    window.notifyToast(data.message || 'Konflik status tugas atau manpower sedang bertugas.', 'warning', 'Konflik 409');
                } else {
                    window.notifyToast(data.message || 'Gagal memperbarui tugas.', 'error');
                }
            } catch {
                window.notifyToast('Terjadi kesalahan jaringan.', 'error');
            } finally {
                this.loadingTaskId = null;
            }
        }
    }"
>
    {{-- Filter Riwayat Tugas --}}
    <form method="GET" action="{{ route('tasks.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3">
        <div class="lg:col-span-2">
            <label for="filter-search" class="sr-only">Cari tugas</label>
            <input
                id="filter-search"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari judul tugas atau catatan..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none"
            >
        </div>

        <div>
            <label for="filter-date" class="sr-only">Tanggal</label>
            <input
                id="filter-date"
                type="date"
                name="scheduled_date"
                value="{{ request('scheduled_date', request('date')) }}"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
            >
        </div>

        <div>
            <label for="filter-status" class="sr-only">Status</label>
            <select
                id="filter-status"
                name="status"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
            >
                <option value="">Semua Status</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="in_progress" @selected(request('status') === 'in_progress')>Dikerjakan</option>
                <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
            </select>
        </div>

        <div>
            <label for="filter-type" class="sr-only">Tipe Jadwal</label>
            <select
                id="filter-type"
                name="schedule_type"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
            >
                <option value="">Semua Tipe</option>
                <option value="fixed" @selected(request('schedule_type') === 'fixed')>Jadwal Tetap</option>
                <option value="adhoc" @selected(request('schedule_type') === 'adhoc')>Tidak Tetap (Ad-Hoc)</option>
            </select>
        </div>

        <div>
            <label for="filter-location" class="sr-only">Lokasi Tugas</label>
            <select
                id="filter-location"
                name="location_id"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
            >
                <option value="">Semua Lokasi</option>
                @foreach ($locations ?? [] as $loc)
                    <option value="{{ $loc->id }}" @selected((string) request('location_id') === (string) $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->hasAny(['search', 'scheduled_date', 'date', 'status', 'schedule_type', 'manpower_id', 'location_id']))
                <a href="{{ route('tasks.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Tugas --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Judul Tugas</th>
                        <th class="px-5 py-3.5">Manpower</th>
                        <th class="px-5 py-3.5">Lokasi</th>
                        <th class="px-5 py-3.5">Tipe</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Durasi &amp; Waktu</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($tasks as $task)
                        @php
                            $statusRaw = $task->status instanceof \BackedEnum ? $task->status->value : $task->status;
                            $typeRaw = $task->schedule_type instanceof \BackedEnum ? $task->schedule_type->value : $task->schedule_type;
                            $isOverdue = $statusRaw === 'in_progress' && $task->target_finish_at && now()->gt($task->target_finish_at);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                <span class="font-medium text-slate-800 block">
                                    {{ $task->scheduled_date ? \Illuminate\Support\Carbon::parse($task->scheduled_date)->format('d M Y') : '-' }}
                                </span>
                                @if ($task->scheduled_start_time)
                                    <span class="font-mono text-slate-500">{{ substr((string) $task->scheduled_start_time, 0, 5) }} WIB</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-slate-900 hover:text-blue-600">
                                    {{ $task->title }}
                                </a>
                                @if ($task->notes)
                                    <p class="text-xs text-slate-500 truncate max-w-xs mt-0.5">{{ $task->notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($task->manpower)
                                    <p class="font-medium text-slate-800">{{ $task->manpower->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $task->manpower->code }}</p>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($task->location)
                                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        <svg class="h-3.5 w-3.5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                        </svg>
                                        {{ $task->location->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :value="$typeRaw" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <x-status-badge :value="$statusRaw" />
                                    @if ($isOverdue)
                                        <span class="inline-flex items-center rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">OVERDUE</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                <p>Est: <strong class="text-slate-800">{{ $task->estimated_minutes }} mnt</strong></p>
                                @if ($task->started_at)
                                    <p class="text-[11px] text-slate-500">
                                        Mulai: {{ $task->started_at->timezone('Asia/Jakarta')->format('H:i') }}
                                        @if ($task->completed_at)
                                            &rarr; Selesai: {{ $task->completed_at->timezone('Asia/Jakarta')->format('H:i') }}
                                        @elseif ($task->target_finish_at)
                                            &rarr; Target: {{ $task->target_finish_at->timezone('Asia/Jakarta')->format('H:i') }}
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($statusRaw === 'pending')
                                        <button
                                            type="button"
                                            @click="runAction({{ $task->id }}, 'start')"
                                            :disabled="loadingTaskId === {{ $task->id }}"
                                            class="rounded-md bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50 cursor-pointer"
                                        >
                                            Mulai
                                        </button>
                                        <button
                                            type="button"
                                            @click="runAction({{ $task->id }}, 'cancel')"
                                            :disabled="loadingTaskId === {{ $task->id }}"
                                            class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-700 cursor-pointer"
                                        >
                                            Batal
                                        </button>
                                    @elseif ($statusRaw === 'in_progress')
                                        <button
                                            type="button"
                                            @click="runAction({{ $task->id }}, 'complete')"
                                            :disabled="loadingTaskId === {{ $task->id }}"
                                            class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer"
                                        >
                                            Selesai
                                        </button>
                                        <button
                                            type="button"
                                            @click="runAction({{ $task->id }}, 'cancel')"
                                            :disabled="loadingTaskId === {{ $task->id }}"
                                            class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-700 cursor-pointer"
                                        >
                                            Batal
                                        </button>
                                    @else
                                        <a
                                            href="{{ route('tasks.show', $task) }}"
                                            class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                        >
                                            Detail
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Tidak ada data tugas ditemukan.</p>
                                <p class="mt-1 text-xs">Coba ubah filter tanggal atau status pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tasks instanceof \Illuminate\Pagination\AbstractPaginator && $tasks->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $tasks->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
