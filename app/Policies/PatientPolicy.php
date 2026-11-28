<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patients.view');
    }

    public function view(User $user, Patient $patient): bool
    {
        if ($user->hasPermission('patients.view')) {
            return true;
        }

        return $patient->user_id !== null && $patient->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patients.create');
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patients.update');
    }
}
