<?php

namespace App\Policies;

use App\Models\PatientVisit;
use App\Models\User;

class PatientVisitPolicy
{
    public function view(User $user, PatientVisit $visit): bool
    {
        if ($user->isAdmin() || $user->isDoctor() || $user->isNurse()) {
            return true;
        }

        if ($visit->user_id !== null && $visit->user_id === $user->id) {
            return true;
        }

        $userDigits = $this->normalizePhone($user->phone);
        $visitDigits = $this->normalizePhone($visit->patient_phone);

        return $userDigits !== '' && $userDigits === $visitDigits;
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';

        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }
}
