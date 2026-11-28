<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ClinicVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function __construct(
        private readonly ClinicVisitService $visitService,
    ) {}
    public function index(Request $request): View
    {
        $query = User::query()->where('role', UserRole::Patient)->withCount(['appointments', 'orders']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $patients = $query->latest()->paginate(12)->withQueryString();

        return view('admin.patients.index', compact('patients'));
    }

    public function show(User $patient): View
    {
        abort_unless($patient->isPatient(), 404);

        $patient->load([
            'appointments.doctor',
            'orders.items',
            'addresses',
        ]);

        $clinicVisits = $this->visitService->getHistoryForUser($patient);

        return view('admin.patients.show', compact('patient', 'clinicVisits'));
    }

    public function toggleStatus(User $patient): RedirectResponse
    {
        abort_unless($patient->isPatient(), 404);

        $patient->update(['is_active' => ! $patient->is_active]);

        return back()->with('success', 'Patient account status updated.');
    }
}
