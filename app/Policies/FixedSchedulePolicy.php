<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FixedSchedule;
use App\Models\User;

class FixedSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('schedules.manage');
    }

    public function view(User $user, FixedSchedule $fixedSchedule): bool
    {
        return $user->hasPermission('schedules.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('schedules.manage');
    }

    public function update(User $user, FixedSchedule $fixedSchedule): bool
    {
        return $user->hasPermission('schedules.manage');
    }

    public function delete(User $user, FixedSchedule $fixedSchedule): bool
    {
        return $user->hasPermission('schedules.manage');
    }
}
