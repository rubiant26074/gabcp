<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GA Monitoring') — General Affair Manpower & Task</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800" x-data="{ sidebarOpen: false, resetModalOpen: false, resetConfirmText: '' }" @keydown.escape.window="resetModalOpen = false">

    @php
        $authUser = auth()->user();
        $userRole = $authUser?->role instanceof \BackedEnum
            ? $authUser->role->value
            : ($authUser?->role ?? 'supervisor');
        $hasPerm = static function (string $permission) use ($authUser): bool {
            if (! $authUser) {
                return false;
            }
            if (method_exists($authUser, 'hasPermission')) {
                return (bool) $authUser->hasPermission($permission);
            }
            return false;
        };

        $canDashboardView = $hasPerm('dashboard.view');
        $canTasksView = $hasPerm('tasks.view');
        $canTicketsManage = $hasPerm('tickets.manage');
        $canTicketsCreate = $hasPerm('tickets.create');
        $canTicketsAccess = $canTicketsManage || $canTicketsCreate;
        $canApprovalsView = $hasPerm('approvals.view');
        $canReportsView = $hasPerm('reports.view');
        $canMyTasksAccess = $hasPerm('my_tasks.access');
        $canManpowersManage = $hasPerm('manpowers.manage');
        $canSchedulesManage = $hasPerm('schedules.manage');
        $canLocationsManage = $hasPerm('locations.manage');
        $canAssetsManage = $hasPerm('assets.manage');
        $canUsersManage = $hasPerm('users.manage');
        $canRolesManage = $hasPerm('roles.manage');
        $canSettingsManage = $hasPerm('settings.manage');
        $canActivityLogsView = $hasPerm('activity_logs.view');

        $hasOperationalMenu = $canDashboardView || $canApprovalsView || $canTasksView || $canTicketsAccess || $canReportsView;
        $hasMasterMenu = $canManpowersManage || $canLocationsManage || $canAssetsManage || $canSchedulesManage;
        $hasAdminMenu = $canUsersManage || $canRolesManage || $canSettingsManage || $canActivityLogsView;

        $waitingApprovalCount = 0;
        if ($canApprovalsView) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('tasks')) {
                    $waitingApprovalCount = \App\Models\Task::query()->where('status', 'waiting_approval')->count();
                }
            } catch (\Throwable) {
                $waitingApprovalCount = 0;
            }
        }

        $openTicketCount = 0;
        if ($canTicketsManage && class_exists(\App\Models\ServiceTicket::class)) {
            try {
                $ticketTable = (new \App\Models\ServiceTicket())->getTable();
                if (\Illuminate\Support\Facades\Schema::hasTable($ticketTable)) {
                    $openTicketCount = \App\Models\ServiceTicket::query()->where('status', 'open')->count();
                }
            } catch (\Throwable) {
                $openTicketCount = 0;
            }
        }

        $homeRoute = $canDashboardView
            ? route('dashboard')
            : ($canMyTasksAccess
                ? (\Illuminate\Support\Facades\Route::has('my-tasks.index') ? route('my-tasks.index') : url('/my-tasks'))
                : route('dashboard'));
    @endphp

    {{-- Toast Notification Global --}}
    <x-toast />

    <div class="min-h-full flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar Navigasi --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-100 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:shrink-0"
        >
            {{-- Brand --}}
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800">
                <a href="{{ $homeRoute }}" class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-white font-bold text-sm shadow-sm">
                        GA
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-semibold text-white tracking-tight">GA Monitoring</span>
                        <span class="block text-[11px] text-slate-400">
                            {{ $canMyTasksAccess && !$canDashboardView ? 'Portal Staff Lapangan' : 'Manpower & Task' }}
                        </span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white"
                    aria-label="Tutup menu"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            {{-- Menu Navigasi --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" aria-label="Menu Utama">
                @if ($canMyTasksAccess)
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Portal Staff</p>

                    <a
                        href="{{ \Illuminate\Support\Facades\Route::has('my-tasks.index') ? route('my-tasks.index') : url('/my-tasks') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('my-tasks.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Tugas Saya</span>
                    </a>
                @endif

                @if ($hasOperationalMenu)
                    <p class="px-3 {{ $canMyTasksAccess ? 'pt-4' : '' }} pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional</p>

                    @if ($canDashboardView)
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                            </svg>
                            <span>Dashboard Monitoring</span>
                        </a>
                    @endif

                    @if ($canApprovalsView)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('approvals.index') ? route('approvals.index') : url('/approvals') }}"
                            class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('approvals.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3l1.5 1.5 3-3.75" />
                                </svg>
                                <span class="truncate">Approval Tugas</span>
                            </span>
                            @if ($waitingApprovalCount > 0)
                                <span class="inline-flex items-center justify-center rounded-full bg-amber-500 px-2 py-0.5 text-[11px] font-bold text-slate-950">
                                    {{ $waitingApprovalCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    @if ($canTasksView)
                        <a
                            href="{{ route('tasks.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('tasks.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                            </svg>
                            <span>Daftar &amp; Riwayat Tugas</span>
                        </a>
                    @endif

                    @if ($canTicketsAccess)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('tickets.index') ? route('tickets.index') : url('/tickets') }}"
                            class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('tickets.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z" />
                                </svg>
                                <span class="truncate">Tiket / Request GA</span>
                            </span>
                            @if ($canTicketsManage && $openTicketCount > 0)
                                <span class="inline-flex items-center justify-center rounded-full bg-sky-500 px-2 py-0.5 text-[11px] font-bold text-slate-950">
                                    {{ $openTicketCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    @if ($canReportsView)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('reports.index') ? route('reports.index') : url('/reports') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                            <span>Laporan KPI</span>
                        </a>
                    @endif
                @endif

                @if ($hasMasterMenu)
                    <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Master &amp; Jadwal</p>

                    @if ($canManpowersManage)
                        <a
                            href="{{ route('manpowers.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('manpowers.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                            </svg>
                            <span>Data Manpower</span>
                        </a>
                    @endif

                    @if ($canLocationsManage)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('locations.index') ? route('locations.index') : url('/locations') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('locations.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                            <span>Master Lokasi</span>
                        </a>
                    @endif

                    @if ($canAssetsManage)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('assets.index') ? route('assets.index') : url('/assets') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('assets.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                            </svg>
                            <span>Manajemen Aset</span>
                        </a>
                    @endif

                    @if ($canSchedulesManage)
                        <a
                            href="{{ route('fixed-schedules.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('fixed-schedules.*') && !request()->routeIs('fixed-schedules.matrix') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                            <span>Jadwal Tetap</span>
                        </a>

                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('fixed-schedules.matrix') ? route('fixed-schedules.matrix') : url('/fixed-schedules/matrix') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('fixed-schedules.matrix') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5" />
                            </svg>
                            <span>Matriks Jadwal Tetap</span>
                        </a>
                    @endif
                @endif

                @if ($hasAdminMenu)
                    <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administrasi</p>

                    @if ($canUsersManage)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('users.index') ? route('users.index') : url('/users') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('users.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                            <span>Manajemen User</span>
                        </a>
                    @endif

                    @if ($canRolesManage)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('roles.index') ? route('roles.index') : url('/roles') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('roles.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                            <span>Manajemen Role (RBAC)</span>
                        </a>
                    @endif

                    @if ($canSettingsManage)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('settings.notifications.edit') ? route('settings.notifications.edit') : url('/settings/notifications') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('settings.notifications.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.107-1.204l-.527-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Pengaturan Notifikasi</span>
                        </a>
                    @endif

                    @if ($canActivityLogsView)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('activity-logs.index') ? route('activity-logs.index') : url('/activity-logs') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('activity-logs.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Log Aktivitas</span>
                        </a>
                    @endif

                    @if ($canSettingsManage)
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('system.backup.index') ? route('system.backup.index') : url('/system/backup') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('system.backup.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                            </svg>
                            <span>Backup &amp; Restore DB</span>
                        </a>
                    @endif
                @endif
            </nav>

            {{-- Info User & Logout di Bawah Sidebar --}}
            @auth
                @php
                    $roleDisplayLabel = method_exists($authUser, 'roleLabel')
                        ? $authUser->roleLabel()
                        : ucfirst((string) $userRole);
                @endphp
                <div class="p-4 border-t border-slate-800 bg-slate-900/60">
                    <div class="flex items-center gap-3">
                        <div class="h-9 w-9 rounded-full bg-slate-700 text-white flex items-center justify-center text-xs font-semibold shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ $roleDisplayLabel }}</p>
                        </div>
                    </div>
                    @if ($canSettingsManage)
                        <button
                            type="button"
                            @click="resetConfirmText = ''; resetModalOpen = true"
                            class="mt-3 w-full flex items-center justify-center gap-2 rounded-lg border border-rose-500/40 bg-rose-950/40 hover:bg-rose-600 px-3 py-2 text-xs font-medium text-rose-200 hover:text-white transition-colors cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <span>Reset Database (0)</span>
                        </button>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button
                            type="submit"
                            class="w-full flex items-center justify-center gap-2 rounded-lg bg-slate-800 hover:bg-rose-600/90 px-3 py-2 text-xs font-medium text-slate-200 hover:text-white transition-colors cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Buka menu navigasi"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <h1 class="text-base sm:text-lg font-semibold text-slate-900 truncate">
                        @yield('header', 'Dashboard Monitoring')
                    </h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ now('Asia/Jakarta')->translatedFormat('d M Y') }} (WIB)
                    </span>

                    @auth
                        <div
                            x-data="notificationBell()"
                            @click.outside="open = false"
                            @keydown.escape.window="open = false"
                            class="relative"
                        >
                            <button
                                type="button"
                                @click="toggleDropdown()"
                                :aria-expanded="open.toString()"
                                aria-label="Notifikasi"
                                class="relative inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors cursor-pointer"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                </svg>
                                <span
                                    x-show="unreadCount > 0"
                                    x-cloak
                                    x-text="unreadCount > 99 ? '99+' : unreadCount"
                                    class="absolute -top-1 -right-1 inline-flex min-w-[18px] h-[18px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white"
                                ></span>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                x-transition.origin.top.right
                                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-xl z-50 overflow-hidden"
                            >
                                <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                                        <span
                                            x-show="unreadCount > 0"
                                            x-text="unreadCount"
                                            class="inline-flex items-center justify-center rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700"
                                        ></span>
                                    </div>
                                    <button
                                        type="button"
                                        x-show="unreadCount > 0"
                                        @click="markAllAsRead()"
                                        :disabled="markingAll"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-700 hover:underline disabled:opacity-50 cursor-pointer"
                                    >
                                        Tandai Semua Dibaca
                                    </button>
                                </div>

                                <div class="max-h-96 overflow-y-auto divide-y divide-slate-100">
                                    <template x-if="notifications.length === 0">
                                        <div class="px-4 py-8 text-center text-xs text-slate-500">
                                            Belum ada notifikasi.
                                        </div>
                                    </template>

                                    <template x-for="item in notifications" :key="item.id">
                                        <button
                                            type="button"
                                            @click="handleNotificationClick(item)"
                                            class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors flex items-start gap-3 cursor-pointer"
                                            :class="isUnread(item) ? 'bg-blue-50/50' : ''"
                                        >
                                            <span
                                                class="mt-1.5 h-2 w-2 rounded-full shrink-0"
                                                :class="isUnread(item) ? 'bg-blue-600' : 'bg-transparent'"
                                            ></span>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-xs font-semibold text-slate-900 truncate" x-text="item.title"></p>
                                                <p class="mt-0.5 text-xs text-slate-600 line-clamp-2" x-text="item.message"></p>
                                                <p class="mt-1 text-[11px] text-slate-400" x-text="item.created_at_human"></p>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @endauth

                    @yield('header-actions')
                </div>
            </header>

            {{-- Flash Messages --}}
            <div class="px-4 sm:px-6 pt-4 space-y-2">
                @if (session('success'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if (session('warning'))
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex items-center justify-between gap-3">
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-center justify-between gap-3">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
            </div>

            {{-- Main Content --}}
            <main class="flex-1 p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    @if ($canSettingsManage)
        <div
            x-show="resetModalOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
        >
            <div
                @click.outside="resetModalOpen = false"
                class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl space-y-4"
            >
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Reset Database Kembali ke 0?</h3>
                        <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                            Tindakan ini akan menghapus permanen seluruh <strong>Data Manpower</strong>, <strong>Jadwal Tetap</strong>, dan <strong>Tugas &amp; Riwayat</strong> sehingga aplikasi dimulai dari awal (0). Akun login Admin/Supervisor tetap dipertahankan.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('system.reset-database') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="reset_confirmation" class="block text-xs font-medium text-slate-700 mb-1">
                            Ketik <span class="font-bold text-rose-600">RESET</span> untuk melanjutkan:
                        </label>
                        <input
                            id="reset_confirmation"
                            type="text"
                            name="confirmation"
                            x-model="resetConfirmText"
                            placeholder="RESET"
                            autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="resetModalOpen = false"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="resetConfirmText !== 'RESET'"
                            class="rounded-lg bg-rose-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-rose-700 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            Reset Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</body>
</html>
