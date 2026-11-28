<?php

declare(strict_types=1);

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Ajax\ApprovalActionController;
use App\Http\Controllers\Ajax\DashboardSummaryController;
use App\Http\Controllers\Ajax\ManpowerLeaveController;
use App\Http\Controllers\Ajax\MyTaskActionController;
use App\Http\Controllers\Ajax\NotificationController;
use App\Http\Controllers\Ajax\ScheduleGenerateController;
use App\Http\Controllers\Ajax\TaskActionController;
use App\Http\Controllers\Ajax\TaskMaterialController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FixedScheduleController;
use App\Http\Controllers\FixedScheduleMatrixController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ManpowerController;
use App\Http\Controllers\MyTaskController;
use App\Http\Controllers\NotificationSettingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ServiceTicketController;
use App\Http\Controllers\SystemBackupController;
use App\Http\Controllers\SystemResetController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskEvidenceController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    if ($user->hasPermission('dashboard.view')) {
        return redirect()->route('dashboard');
    }

    if ($user->hasPermission('my_tasks.access')) {
        return redirect()->route('my-tasks.index');
    }

    return redirect()->route('tasks.index');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-tasks', [MyTaskController::class, 'index'])->name('my-tasks.index');
    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('/task-evidences/{evidence}/image', [TaskEvidenceController::class, 'showImage'])->name('task-evidences.image');

    Route::resource('manpowers', ManpowerController::class);
    Route::get('/locations/{location}/qr', [LocationController::class, 'qr'])->name('locations.qr');
    Route::resource('locations', LocationController::class)->except(['show']);
    Route::get('/assets/{asset}/qr', [AssetController::class, 'qr'])->name('assets.qr');
    Route::resource('assets', AssetController::class);
    Route::resource('users', UserController::class)->except(['show']);
    Route::resource('roles', RoleController::class)->except(['show']);
    Route::get('/fixed-schedules/matrix', [FixedScheduleMatrixController::class, 'index'])->name('fixed-schedules.matrix');
    Route::resource('fixed-schedules', FixedScheduleController::class);

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/tasks/{task}/pdf', [TaskController::class, 'exportPdf'])->name('tasks.pdf');

    Route::post('/tickets/{ticket}/convert', [ServiceTicketController::class, 'convertToTask'])->name('tickets.convert');
    Route::post('/tickets/{ticket}/reject', [ServiceTicketController::class, 'reject'])->name('tickets.reject');
    Route::resource('tickets', ServiceTicketController::class)->only(['index', 'create', 'store', 'show']);

    Route::post('/system/reset-database', SystemResetController::class)->name('system.reset-database');
    Route::get('/system/backup', [SystemBackupController::class, 'index'])->name('system.backup.index');
    Route::post('/system/backup/download', [SystemBackupController::class, 'download'])->name('system.backup.download');
    Route::post('/system/restore', [SystemBackupController::class, 'restore'])->name('system.restore');

    Route::get('/settings/notifications', [NotificationSettingController::class, 'edit'])->name('settings.notifications.edit');
    Route::put('/settings/notifications', [NotificationSettingController::class, 'update'])->name('settings.notifications.update');
    Route::post('/settings/notifications/test', [NotificationSettingController::class, 'test'])->name('settings.notifications.test');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::prefix('ajax')->name('ajax.')->group(function (): void {
        Route::get('/dashboard/summary', DashboardSummaryController::class)->name('dashboard.summary');
        Route::post('/schedules/generate-today', ScheduleGenerateController::class)->name('schedules.generate-today');

        Route::post('/tasks/adhoc', [TaskActionController::class, 'storeAdhoc'])->name('tasks.adhoc');
        Route::post('/tasks/{task}/start', [TaskActionController::class, 'start'])->name('tasks.start');
        Route::post('/tasks/{task}/complete', [TaskActionController::class, 'complete'])->name('tasks.complete');
        Route::post('/tasks/{task}/cancel', [TaskActionController::class, 'cancel'])->name('tasks.cancel');
        Route::post('/tasks/{task}/materials', [TaskMaterialController::class, 'store'])->name('tasks.materials.store');
        Route::delete('/tasks/{task}/materials/{material}', [TaskMaterialController::class, 'destroy'])->name('tasks.materials.destroy');

        Route::get('/my-tasks', [MyTaskActionController::class, 'index'])->name('my-tasks.index');
        Route::post('/my-tasks/qr-lookup', [MyTaskActionController::class, 'qrLookup'])->name('my-tasks.qr-lookup');
        Route::post('/my-tasks/qr-scan', [MyTaskActionController::class, 'scanQr'])->name('my-tasks.qr-scan');
        Route::post('/my-tasks/{task}/start', [MyTaskActionController::class, 'start'])->name('my-tasks.start');
        Route::post('/my-tasks/{task}/checklists/{checklist}/toggle', [MyTaskActionController::class, 'toggleChecklist'])->name('my-tasks.checklists.toggle');
        Route::post('/my-tasks/{task}/evidences', [TaskEvidenceController::class, 'store'])->name('my-tasks.evidences.store');
        Route::delete('/task-evidences/{evidence}', [TaskEvidenceController::class, 'destroy'])->name('task-evidences.destroy');
        Route::post('/my-tasks/{task}/submit', [MyTaskActionController::class, 'submit'])->name('my-tasks.submit');

        Route::post('/approvals/{task}/approve', [ApprovalActionController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{task}/reject', [ApprovalActionController::class, 'reject'])->name('approvals.reject');

        Route::get('/fixed-schedules/matrix', [FixedScheduleMatrixController::class, 'data'])->name('fixed-schedules.matrix.data');
        Route::post('/fixed-schedules/matrix/tasks', [FixedScheduleMatrixController::class, 'storeTask'])->name('fixed-schedules.matrix.tasks.store');
        Route::patch('/fixed-schedules/matrix/tasks/{task}', [FixedScheduleMatrixController::class, 'updateTask'])->name('fixed-schedules.matrix.tasks.update');
        Route::delete('/fixed-schedules/matrix/tasks/{task}', [FixedScheduleMatrixController::class, 'destroyTask'])->name('fixed-schedules.matrix.tasks.destroy');
        Route::post('/fixed-schedules/matrix/sync', [FixedScheduleMatrixController::class, 'syncRange'])->name('fixed-schedules.matrix.sync');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        Route::post('/manpower-leaves', [ManpowerLeaveController::class, 'store'])->name('manpower-leaves.store');
        Route::delete('/manpower-leaves/{manpowerLeave}', [ManpowerLeaveController::class, 'destroy'])->name('manpower-leaves.destroy');
    });
});
