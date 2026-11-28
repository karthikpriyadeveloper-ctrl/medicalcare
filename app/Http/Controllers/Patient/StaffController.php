<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Nurse;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $nurses = Nurse::query()->active()->orderBy('name')->get();

        return view('clinic.staff', [
            'doctors' => $doctors,
            'nurses' => $nurses,
            'panelLayout' => 'layouts.dashboard',
            'panelRole' => 'patient',
        ]);
    }
}
