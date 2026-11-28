<?php

namespace App\Policies;

use App\Models\MedicalRecord;
use App\Models\User;

class MedicalRecordPolicy
{
    public function view(User $user, MedicalRecord $record): bool
    {
        if ($user->hasPermission('medical_records.view')) {
            if ($record->is_confidential && ! $user->isAdmin() && ! $user->isSuperAdmin() && ! $user->isDoctor()) {
                return false;
            }

            return true;
        }

        if ($record->patient && $record->patient->user_id === $user->id && ! $record->is_confidential) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('medical_records.manage');
    }
}
