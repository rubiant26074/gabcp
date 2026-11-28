<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ServiceTicket;
use App\Models\User;

class ServiceTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('tickets.manage') || $user->hasPermission('tickets.create');
    }

    public function view(User $user, ServiceTicket $ticket): bool
    {
        return $user->hasPermission('tickets.manage')
            || ($user->hasPermission('tickets.create') && $ticket->requester_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('tickets.create') || $user->hasPermission('tickets.manage');
    }

    public function manage(User $user, ?ServiceTicket $ticket = null): bool
    {
        return $user->hasPermission('tickets.manage');
    }
}
