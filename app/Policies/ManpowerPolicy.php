<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Manpower;
use App\Models\User;

class ManpowerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manpowers.manage');
    }

    public function view(User $user, Manpower $manpower): bool
    {
        return $user->hasPermission('manpowers.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('manpowers.manage');
    }

    public function update(User $user, Manpower $manpower): bool
    {
        return $user->hasPermission('manpowers.manage');
    }

    public function delete(User $user, Manpower $manpower): bool
    {
        return $user->hasPermission('manpowers.manage');
    }
}
