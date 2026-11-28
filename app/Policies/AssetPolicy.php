<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('assets.manage');
    }

    public function view(User $user, Asset $asset): bool
    {
        return $user->hasPermission('assets.view') || $user->hasPermission('assets.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('assets.manage');
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->hasPermission('assets.manage');
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->hasPermission('assets.manage');
    }
}
