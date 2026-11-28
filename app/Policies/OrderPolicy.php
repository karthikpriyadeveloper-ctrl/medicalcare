<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    public function viewPrescription(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->status !== OrderStatus::Cancelled;
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($user->isAdmin()) {
            return ! in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true);
        }

        return $order->user_id === $user->id && $order->status === OrderStatus::Pending;
    }
}
