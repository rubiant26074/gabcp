<?php

declare(strict_types=1);

namespace App\Actions\System;

use App\Models\AppNotification;
use App\Models\Asset;
use App\Models\FixedSchedule;
use App\Models\FixedScheduleChecklist;
use App\Models\Manpower;
use App\Models\ManpowerLeave;
use App\Models\ServiceTicket;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskEvidence;
use App\Models\TaskMaterial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ResetDatabaseAction
{
    /**
     * Menghapus seluruh data operasional & master (task_evidences, tasks, fixed_schedules, assets, manpowers)
     * kembali ke 0 dengan tetap mempertahankan akun pengguna (users) dan lokasi (locations).
     *
     * @return array{evidences_deleted: int, tasks_deleted: int, fixed_schedules_deleted: int, assets_deleted: int, manpowers_deleted: int}
     */
    public function execute(): array
    {
        $counts = DB::transaction(function (): array {
            $evidencesDeleted = TaskEvidence::query()->count();
            $tasksDeleted = Task::query()->count();
            $schedulesDeleted = FixedSchedule::withTrashed()->count();
            $assetsDeleted = Asset::withTrashed()->count();
            $manpowersDeleted = Manpower::withTrashed()->count();

            AppNotification::query()->delete();
            ServiceTicket::query()->delete();
            TaskMaterial::query()->delete();
            TaskChecklist::query()->delete();
            TaskEvidence::query()->delete();
            Task::query()->delete();
            FixedScheduleChecklist::query()->delete();
            FixedSchedule::withTrashed()->forceDelete();
            Asset::withTrashed()->forceDelete();
            ManpowerLeave::query()->delete();
            Manpower::withTrashed()->forceDelete();

            return [
                'evidences_deleted' => $evidencesDeleted,
                'tasks_deleted' => $tasksDeleted,
                'fixed_schedules_deleted' => $schedulesDeleted,
                'assets_deleted' => $assetsDeleted,
                'manpowers_deleted' => $manpowersDeleted,
            ];
        });

        Storage::disk('local')->deleteDirectory('task-evidences');
        Cache::flush();

        return $counts;
    }
}
