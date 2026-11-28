<?php

namespace App\Policies;

use App\Models\ClinicInvoice;
use App\Models\User;

class ClinicInvoicePolicy
{
    public function view(User $user, ClinicInvoice $invoice): bool
    {
        if ($user->hasPermission('invoices.view')) {
            return true;
        }

        return $invoice->patient !== null && $invoice->patient->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('invoices.create');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('invoices.manage');
    }

    public function recordPayment(User $user): bool
    {
        return $user->hasPermission('payments.record');
    }

    public function refund(User $user): bool
    {
        return $user->hasPermission('payments.refund');
    }
}
