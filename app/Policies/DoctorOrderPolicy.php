<?php

namespace App\Policies;

use App\Models\DoctorOrder;
use App\Models\User;

class DoctorOrderPolicy
{
    public function view(User $user, DoctorOrder $order): bool
    {
        if ($user->hasPermission('doctor_orders.view')) {
            return true;
        }

        return $order->patient !== null && $order->patient->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('doctor_orders.create');
    }

    public function execute(User $user, DoctorOrder $order): bool
    {
        return $user->hasPermission('doctor_orders.execute')
            && in_array($order->status, ['pending', 'in_progress'], true);
    }

    public function cancel(User $user, DoctorOrder $order): bool
    {
        return $user->hasPermission('doctor_orders.create')
            && in_array($order->status, ['pending', 'in_progress'], true);
    }
}
