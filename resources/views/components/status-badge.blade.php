@props(['type' => 'status', 'value', 'label' => null, 'color' => null])

@php
    $raw = $value instanceof \BackedEnum ? $value->value : (string) ($value ?? '');

    $colorPalette = [
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'teal' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'blue' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'orange' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'purple' => 'bg-purple-50 text-purple-700 ring-purple-200',
        'cyan' => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        'fuchsia' => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
        'pink' => 'bg-pink-50 text-pink-700 ring-pink-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];

    $styles = [
        // Task Status
        'pending' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'in_progress' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'waiting_approval' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'revision' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
        // Ticket Status
        'open' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'resolved' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-200',
        // Ticket Priority
        'low' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'normal' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'high' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'urgent' => 'bg-rose-50 text-rose-700 ring-rose-200',
        // User Roles
        'admin' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'supervisor' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'manpower' => 'bg-teal-50 text-teal-700 ring-teal-200',
        // Schedule Type
        'fixed' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'adhoc' => 'bg-amber-50 text-amber-700 ring-amber-200',
        // Frequency
        'daily' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'weekly' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'monthly' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'bimonthly' => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        'quarterly' => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
        'semiannual' => 'bg-pink-50 text-pink-700 ring-pink-200',
        'yearly' => 'bg-purple-50 text-purple-700 ring-purple-200',
    ];

    $labels = [
        'pending' => 'Pending',
        'in_progress' => 'Dikerjakan',
        'waiting_approval' => 'Menunggu Approval',
        'revision' => 'Perlu Perbaikan',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'open' => 'Open',
        'resolved' => 'Selesai',
        'rejected' => 'Ditolak',
        'low' => 'Rendah',
        'normal' => 'Normal',
        'high' => 'Tinggi',
        'urgent' => 'Urgent',
        'admin' => 'Admin',
        'supervisor' => 'Supervisor',
        'manpower' => 'Manpower / Staff',
        'fixed' => 'Jadwal Tetap',
        'adhoc' => 'Tidak Tetap',
        'daily' => 'Harian',
        'weekly' => 'Mingguan',
        'monthly' => 'Bulanan',
        'bimonthly' => '2 Bulanan',
        'quarterly' => '3 Bulanan',
        'semiannual' => '6 Bulanan',
        'yearly' => 'Tahunan',
    ];

    $badgeClass = ($color && isset($colorPalette[$color]))
        ? $colorPalette[$color]
        : ($styles[$raw] ?? 'bg-slate-100 text-slate-700 ring-slate-200');
    $displayLabel = filled($label)
        ? $label
        : ($labels[$raw] ?? ucfirst(str_replace(['_', '-'], ' ', $raw)));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$badgeClass}"]) }}>
    {{ $displayLabel }}
</span>
