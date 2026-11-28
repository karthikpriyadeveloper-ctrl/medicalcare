<?php

namespace App\Policies;

use App\Models\LabOrder;
use App\Models\User;

class LabOrderPolicy
{
    public function view(User $user, LabOrder $order): bool
    {
        if ($user->hasPermission('lab.view')) {
            return true;
        }

        return $order->patient !== null && $order->patient->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('lab.order');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('lab.manage');
    }
}
