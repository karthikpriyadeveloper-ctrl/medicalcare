<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\PatientVisit;
use App\Services\ClinicVisitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __construct(
        private readonly ClinicVisitService $visitService,
    ) {}

    public function index(Request $request): View
    {
        $visits = $this->visitService->getHistoryForUser($request->user());

        return view('patient.history', compact('visits'));
    }

    public function print(PatientVisit $visit): View
    {
        Gate::authorize('view', $visit);

        $visit->load(['doctor', 'service', 'prescriptions']);

        return view('visits.print', compact('visit'));
    }
}
