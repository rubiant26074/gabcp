@php
    $freqRaw = old('frequency', isset($fixedSchedule) && $fixedSchedule->frequency instanceof \BackedEnum
        ? $fixedSchedule->frequency->value
        : ($fixedSchedule->frequency ?? 'daily'));

    $defaultMonthlyMode = (isset($fixedSchedule) && ! empty($fixedSchedule->week_of_month)) ? 'weekday' : 'date';
    $monthlyModeRaw = old('monthly_mode', $defaultMonthlyMode);

    $daysOfWeek = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    $weeksOfMonth = [
        1 => 'Minggu ke-1',
        2 => 'Minggu ke-2',
        3 => 'Minggu ke-3',
        4 => 'Minggu ke-4',
        5 => 'Minggu Terakhir',
    ];

    $monthsOfYear = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $monthOfYearVal = (int) old('month_of_year', $fixedSchedule->month_of_year ?? now('Asia/Jakarta')->month);
    $startTimeVal = old('start_time', isset($fixedSchedule->start_time) ? substr((string) $fixedSchedule->start_time, 0, 5) : '08:00');

    $defaultChecklists = isset($fixedSchedule) && $fixedSchedule->relationLoaded('checklists')
        ? $fixedSchedule->checklists->pluck('label')->values()->all()
        : (isset($fixedSchedule) && method_exists($fixedSchedule, 'checklists')
            ? $fixedSchedule->checklists()->pluck('label')->values()->all()
            : []);
    $checklistsVal = array_values(array_filter(
        array_map('strval', (array) old('checklists', $defaultChecklists)),
        fn ($item) => $item !== ''
    ));
@endphp

<div
    class="space-y-5"
    x-data="{
        frequency: @js($freqRaw),
        monthlyMode: @js($monthlyModeRaw),
        checklists: @js($checklistsVal),
        get isPeriodicMonthly() {
            return ['monthly', 'bimonthly', 'quarterly', 'semiannual', 'yearly'].includes(this.frequency);
        },
        get needsMonthOfYear() {
            return ['bimonthly', 'quarterly', 'semiannual', 'yearly'].includes(this.frequency);
        },
        addChecklistItem() {
            this.checklists.push('');
        },
        removeChecklistItem(index) {
            this.checklists.splice(index, 1);
        }
    }"
>
    <div>
        <label for="manpower_id" class="block text-sm font-medium text-slate-700 mb-1.5">
            Manpower Penanggung Jawab <span class="text-rose-500">*</span>
        </label>
        <select
            id="manpower_id"
            name="manpower_id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
            <option value="">-- Pilih Manpower --</option>
            @foreach ($manpowers as $mp)
                <option value="{{ $mp->id }}" @selected((string) old('manpower_id', $fixedSchedule->manpower_id ?? '') === (string) $mp->id)>
                    {{ $mp->name }} ({{ $mp->code }}) — {{ $mp->division }}
                </option>
            @endforeach
        </select>
        @error('manpower_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="location_id" class="block text-sm font-medium text-slate-700 mb-1.5">
            Lokasi Tugas (Opsional)
        </label>
        <select
            id="location_id"
            name="location_id"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
            <option value="">-- Pilih Lokasi Tugas --</option>
            @foreach ($locations ?? [] as $loc)
                <option value="{{ $loc->id }}" @selected((string) old('location_id', $fixedSchedule->location_id ?? '') === (string) $loc->id)>
                    {{ $loc->name }}
                </option>
            @endforeach
        </select>
        @error('location_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="asset_id" class="block text-sm font-medium text-slate-700 mb-1.5">
            Aset / Mesin (Opsional)
        </label>
        <select
            id="asset_id"
            name="asset_id"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
            <option value="">-- Pilih Aset / Mesin --</option>
            @foreach ($assets ?? [] as $ast)
                <option value="{{ $ast->id }}" @selected((string) old('asset_id', $fixedSchedule->asset_id ?? '') === (string) $ast->id)>
                    {{ $ast->code }} — {{ $ast->name }}@if ($ast->location) ({{ $ast->location->name }})@endif
                </option>
            @endforeach
        </select>
        @error('asset_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="title" class="block text-sm font-medium text-slate-700 mb-1.5">
            Judul Tugas Rutin <span class="text-rose-500">*</span>
        </label>
        <input
            id="title"
            name="title"
            type="text"
            required
            maxlength="150"
            value="{{ old('title', $fixedSchedule->title ?? '') }}"
            placeholder="Contoh: Pengecekan Panel Listrik Lantai 1-3"
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >
        @error('title')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">
            Instruksi / Deskripsi (Opsional)
        </label>
        <textarea
            id="description"
            name="description"
            rows="2"
            placeholder="Detail langkah kerja atau area yang harus diperiksa..."
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >{{ old('description', $fixedSchedule->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="frequency" class="block text-sm font-medium text-slate-700 mb-1.5">
                Frekuensi Jadwal <span class="text-rose-500">*</span>
            </label>
            <select
                id="frequency"
                name="frequency"
                x-model="frequency"
                required
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="daily">Harian (Setiap Hari)</option>
                <option value="weekly">Mingguan (Pilih Hari)</option>
                <option value="monthly">Bulanan (Tanggal atau Hari)</option>
                <option value="bimonthly">2 Bulanan (Tanggal atau Hari)</option>
                <option value="quarterly">3 Bulanan (Tanggal atau Hari)</option>
                <option value="semiannual">6 Bulanan (Tanggal atau Hari)</option>
                <option value="yearly">Tahunan (Tanggal atau Hari)</option>
            </select>
            @error('frequency')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Day of Week (hanya jika weekly) --}}
        <div x-show="frequency === 'weekly'" x-cloak>
            <label for="day_of_week" class="block text-sm font-medium text-slate-700 mb-1.5">
                Hari Pelaksanaan <span class="text-rose-500">*</span>
            </label>
            <select
                id="day_of_week"
                name="day_of_week"
                :required="frequency === 'weekly'"
                :disabled="frequency !== 'weekly'"
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">-- Pilih Hari --</option>
                @foreach ($daysOfWeek as $num => $label)
                    <option value="{{ $num }}" @selected((int) old('day_of_week', $fixedSchedule->day_of_week ?? 1) === $num)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('day_of_week')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Mode Jadwal (hanya jika monthly, bimonthly, quarterly, atau yearly) --}}
        <div x-show="isPeriodicMonthly" x-cloak>
            <span class="block text-sm font-medium text-slate-700 mb-1.5">
                Mode Jadwal <span class="text-rose-500">*</span>
            </span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <label
                    class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm cursor-pointer transition-colors"
                    :class="monthlyMode === 'date' ? 'border-blue-500 bg-blue-50/70 text-blue-900 font-medium' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                >
                    <input
                        type="radio"
                        name="monthly_mode"
                        value="date"
                        x-model="monthlyMode"
                        :disabled="!isPeriodicMonthly"
                        class="h-4 w-4 border-slate-300 text-blue-600 focus:ring-blue-500"
                    >
                    <span>Berdasarkan Tanggal (1–31)</span>
                </label>
                <label
                    class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm cursor-pointer transition-colors"
                    :class="monthlyMode === 'weekday' ? 'border-blue-500 bg-blue-50/70 text-blue-900 font-medium' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                >
                    <input
                        type="radio"
                        name="monthly_mode"
                        value="weekday"
                        x-model="monthlyMode"
                        :disabled="!isPeriodicMonthly"
                        class="h-4 w-4 border-slate-300 text-blue-600 focus:ring-blue-500"
                    >
                    <span>Berdasarkan Hari</span>
                </label>
            </div>
            @error('monthly_mode')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Detail Jadwal Periodik Bulanan/Tahunan (monthly, bimonthly, quarterly, yearly) --}}
    <div x-show="isPeriodicMonthly" x-cloak class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-4">
        {{-- Bulan / Bulan Mulai (hanya jika bimonthly, quarterly, atau yearly) --}}
        <div x-show="needsMonthOfYear" x-cloak>
            <label for="month_of_year" class="block text-sm font-medium text-slate-700 mb-1.5">
                <span x-text="frequency === 'yearly' ? 'Bulan' : 'Bulan Mulai'"></span> <span class="text-rose-500">*</span>
            </label>
            <select
                id="month_of_year"
                name="month_of_year"
                :required="needsMonthOfYear"
                :disabled="!needsMonthOfYear"
                class="w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                @foreach ($monthsOfYear as $monthNum => $monthLabel)
                    <option value="{{ $monthNum }}" @selected($monthOfYearVal === $monthNum)>
                        {{ $monthLabel }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1.5 text-[11px] text-slate-500" x-show="frequency === 'bimonthly'">
                Jadwal akan dijalankan setiap 2 bulan sekali dimulai dari bulan yang dipilih.
            </p>
            <p class="mt-1.5 text-[11px] text-slate-500" x-show="frequency === 'quarterly'">
                Jadwal akan dijalankan setiap 3 bulan sekali dimulai dari bulan yang dipilih.
            </p>
            <p class="mt-1.5 text-[11px] text-slate-500" x-show="frequency === 'semiannual'">
                Jadwal akan dijalankan setiap 6 bulan sekali dimulai dari bulan yang dipilih.
            </p>
            <p class="mt-1.5 text-[11px] text-slate-500" x-show="frequency === 'yearly'">
                Jadwal akan dijalankan setiap tahun pada bulan yang dipilih.
            </p>
            @error('month_of_year')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Mode Tanggal (1 - 31) --}}
        <div x-show="monthlyMode === 'date'" x-cloak>
            <label for="day_of_month" class="block text-sm font-medium text-slate-700 mb-1.5">
                Tanggal (1 - 31) <span class="text-rose-500">*</span>
            </label>
            <input
                id="day_of_month"
                name="day_of_month"
                type="number"
                min="1"
                max="31"
                :required="isPeriodicMonthly && monthlyMode === 'date'"
                :disabled="!isPeriodicMonthly || monthlyMode !== 'date'"
                value="{{ old('day_of_month', $fixedSchedule->day_of_month ?? 1) }}"
                class="w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            <p class="mt-1.5 text-[11px] text-slate-500">Jika bulan tidak memiliki tanggal 29–31, otomatis dijalankan di hari terakhir bulan tersebut.</p>
            @error('day_of_month')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Mode Hari (Pekan ke- & Hari) --}}
        <div x-show="monthlyMode === 'weekday'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="week_of_month" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Pekan ke- <span class="text-rose-500">*</span>
                </label>
                <select
                    id="week_of_month"
                    name="week_of_month"
                    :required="isPeriodicMonthly && monthlyMode === 'weekday'"
                    :disabled="!isPeriodicMonthly || monthlyMode !== 'weekday'"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">-- Pilih Pekan --</option>
                    @foreach ($weeksOfMonth as $weekNum => $weekLabel)
                        <option value="{{ $weekNum }}" @selected((int) old('week_of_month', $fixedSchedule->week_of_month ?? 1) === $weekNum)>
                            {{ $weekLabel }}
                        </option>
                    @endforeach
                </select>
                @error('week_of_month')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="monthly_day_of_week" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Hari <span class="text-rose-500">*</span>
                </label>
                <select
                    id="monthly_day_of_week"
                    name="day_of_week"
                    :required="isPeriodicMonthly && monthlyMode === 'weekday'"
                    :disabled="!isPeriodicMonthly || monthlyMode !== 'weekday'"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">-- Pilih Hari --</option>
                    @foreach ($daysOfWeek as $num => $label)
                        <option value="{{ $num }}" @selected((int) old('day_of_week', $fixedSchedule->day_of_week ?? 1) === $num)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('day_of_week')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <p class="sm:col-span-2 text-[11px] text-slate-500">
                Contoh: Pilih <strong>Minggu ke-1</strong> dan <strong>Senin</strong> untuk menjalankan jadwal setiap hari Senin pertama di bulan tersebut.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1.5">
                Jam Mulai Terjadwal <span class="text-rose-500">*</span>
            </label>
            <input
                id="start_time"
                name="start_time"
                type="time"
                required
                value="{{ $startTimeVal }}"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('start_time')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="estimated_minutes" class="block text-sm font-medium text-slate-700 mb-1.5">
                Estimasi Durasi (Menit) <span class="text-rose-500">*</span>
            </label>
            <input
                id="estimated_minutes"
                name="estimated_minutes"
                type="number"
                min="1"
                max="1440"
                required
                value="{{ old('estimated_minutes', $fixedSchedule->estimated_minutes ?? 30) }}"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            @error('estimated_minutes')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Daftar Checklist SOP (Opsional) --}}
    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-800">Daftar Checklist SOP (Opsional)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Sub-tugas yang harus dicentang staff saat mengerjakan jadwal rutin ini.
                </p>
            </div>
            <button
                type="button"
                @click="addChecklistItem()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 transition-colors cursor-pointer"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>+ Tambah Item</span>
            </button>
        </div>

        <template x-if="checklists.length === 0">
            <p class="rounded-lg border border-dashed border-slate-300 bg-white px-3.5 py-3 text-center text-xs text-slate-400">
                Belum ada item checklist SOP. Klik <strong>+ Tambah Item</strong> jika ingin menambahkan langkah pengerjaan.
            </p>
        </template>

        <div class="space-y-2" x-show="checklists.length > 0">
            <template x-for="(item, idx) in checklists" :key="`fs-checklist-${idx}`">
                <div class="flex items-center gap-2">
                    <span class="w-6 text-right text-xs font-semibold text-slate-400 tabular-nums shrink-0" x-text="`${idx + 1}.`"></span>
                    <input
                        type="text"
                        name="checklists[]"
                        x-model="checklists[idx]"
                        maxlength="255"
                        placeholder="Contoh: Periksa indikator tegangan panel utama"
                        class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                    <button
                        type="button"
                        @click="removeChecklistItem(idx)"
                        title="Hapus item"
                        aria-label="Hapus item checklist"
                        class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-600 hover:bg-rose-100 transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </template>
        </div>

        @error('checklists')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('checklists.*')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2.5 cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked((bool) old('is_active', $fixedSchedule->is_active ?? true))
                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            <span class="text-sm font-medium text-slate-800">Jadwal Aktif (Otomatis di-generate setiap hari sesuai frekuensi)</span>
        </label>
        @error('is_active')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
