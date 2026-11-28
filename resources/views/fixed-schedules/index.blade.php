@extends('layouts.app')

@section('title', 'Jadwal Tetap')
@section('header', 'Manajemen Jadwal Tetap (Rutin)')

@section('header-actions')
    <div class="flex items-center gap-2">
        <a
            href="{{ \Illuminate\Support\Facades\Route::has('fixed-schedules.matrix') ? route('fixed-schedules.matrix') : url('/fixed-schedules/matrix') }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors"
        >
            <svg class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25" />
            </svg>
            <span>Tampilan Matriks per Tanggal</span>
        </a>
        <a
            href="{{ route('fixed-schedules.create') }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            <span>Tambah Jadwal Tetap</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $daysOfWeek = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $weeksOfMonth = [1 => 'Minggu ke-1', 2 => 'Minggu ke-2', 3 => 'Minggu ke-3', 4 => 'Minggu ke-4', 5 => 'Minggu Terakhir'];
    $shortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    $periodicFreqLabels = [
        'monthly' => 'Bulanan',
        'bimonthly' => '2 Bulanan',
        'quarterly' => '3 Bulanan',
        'semiannual' => '6 Bulanan',
        'yearly' => 'Tahunan',
    ];
@endphp

<div class="space-y-4">
    {{-- Tab Navigasi Mode Tampilan --}}
    <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-2xs">
        <a
            href="{{ route('fixed-schedules.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-white shadow-xs"
        >
            <span>Template Jadwal Rutin</span>
        </a>
        <a
            href="{{ \Illuminate\Support\Facades\Route::has('fixed-schedules.matrix') ? route('fixed-schedules.matrix') : url('/fixed-schedules/matrix') }}"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs sm:text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors"
        >
            <span>Tampilan Matriks per Tanggal</span>
        </a>
    </div>
    {{-- Filter --}}
    <form method="GET" action="{{ route('fixed-schedules.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari judul jadwal atau nama manpower..."
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none"
            >
        </div>
        <select
            name="frequency"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
        >
            <option value="">Semua Frekuensi</option>
            <option value="daily" @selected(request('frequency') === 'daily')>Harian</option>
            <option value="weekly" @selected(request('frequency') === 'weekly')>Mingguan</option>
            <option value="monthly" @selected(request('frequency') === 'monthly')>Bulanan</option>
            <option value="bimonthly" @selected(request('frequency') === 'bimonthly')>2 Bulanan</option>
            <option value="quarterly" @selected(request('frequency') === 'quarterly')>3 Bulanan</option>
            <option value="semiannual" @selected(request('frequency') === 'semiannual')>6 Bulanan</option>
            <option value="yearly" @selected(request('frequency') === 'yearly')>Tahunan</option>
        </select>
        <select
            name="location_id"
            aria-label="Filter Lokasi"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none"
        >
            <option value="">Semua Lokasi</option>
            @foreach ($locations ?? [] as $loc)
                <option value="{{ $loc->id }}" @selected((string) request('location_id') === (string) $loc->id)>{{ $loc->name }}</option>
            @endforeach
        </select>
        <div class="flex items-center gap-2">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 cursor-pointer">
                Filter
            </button>
            @if (request()->hasAny(['search', 'frequency', 'location_id']))
                <a href="{{ route('fixed-schedules.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Jadwal Tetap --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Judul Tugas</th>
                        <th class="px-5 py-3.5">Manpower</th>
                        <th class="px-5 py-3.5">Lokasi</th>
                        <th class="px-5 py-3.5">Frekuensi</th>
                        <th class="px-5 py-3.5">Jam &amp; Durasi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($fixedSchedules as $schedule)
                        @php
                            $freq = $schedule->frequency instanceof \BackedEnum ? $schedule->frequency->value : $schedule->frequency;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $schedule->title }}</p>
                                @if ($schedule->description)
                                    <p class="text-xs text-slate-500 truncate max-w-xs">{{ $schedule->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($schedule->manpower)
                                    <p class="font-medium text-slate-800">{{ $schedule->manpower->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $schedule->manpower->code }} &bull; {{ $schedule->manpower->division }}</p>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($schedule->location)
                                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        <svg class="h-3.5 w-3.5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                        </svg>
                                        {{ $schedule->location->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <x-status-badge :value="$freq" />
                                    @if ($freq === 'weekly' && $schedule->day_of_week)
                                        <span class="text-xs text-slate-600">Setiap {{ $daysOfWeek[(int) $schedule->day_of_week] ?? '-' }}</span>
                                    @elseif (in_array($freq, ['monthly', 'bimonthly', 'quarterly', 'semiannual', 'yearly'], true))
                                        @php
                                            $detailParts = [$periodicFreqLabels[$freq] ?? ucfirst($freq)];
                                            if (in_array($freq, ['bimonthly', 'quarterly', 'semiannual', 'yearly'], true) && $schedule->month_of_year) {
                                                $monthShort = $shortMonths[(int) $schedule->month_of_year] ?? '-';
                                                $detailParts[] = $freq === 'yearly' ? $monthShort : "Mulai {$monthShort}";
                                            }
                                            if ($schedule->week_of_month && $schedule->day_of_week) {
                                                $detailParts[] = ($daysOfWeek[(int) $schedule->day_of_week] ?? '-') . ' (' . ($weeksOfMonth[(int) $schedule->week_of_month] ?? '-') . ')';
                                            } elseif ($schedule->day_of_month) {
                                                $detailParts[] = 'Tgl ' . $schedule->day_of_month;
                                            }
                                        @endphp
                                        <span class="text-xs text-slate-600">{{ implode(' • ', $detailParts) }}</span>
                                    @else
                                        <span class="text-xs text-slate-500">Setiap hari</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">
                                <span class="font-mono font-semibold text-slate-900">{{ substr((string) $schedule->start_time, 0, 5) }}</span> WIB
                                <span class="block text-xs text-slate-500">Est. {{ $schedule->estimated_minutes }} menit</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($schedule->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-200">
                                        Non-Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="{{ route('fixed-schedules.edit', $schedule) }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Edit
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('fixed-schedules.destroy', $schedule) }}"
                                        onsubmit="return confirm('Hapus template jadwal tetap ini?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada jadwal tetap.</p>
                                <p class="mt-1 text-xs">Buat template jadwal rutin agar tugas harian dapat di-generate otomatis.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($fixedSchedules instanceof \Illuminate\Pagination\AbstractPaginator && $fixedSchedules->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                {{ $fixedSchedules->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
