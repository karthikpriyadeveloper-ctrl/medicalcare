<?php

namespace App\Http\Controllers\Patient;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Services\ClinicVisitService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ClinicVisitService $visitService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $upcomingAppointments = $user->appointments()
            ->with(['doctor:id,name,specialization'])
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->where('appointment_date', '>=', $today)
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->limit(5)
            ->get();

        $allVisits = $this->visitService->getHistoryForUser($user);
        $recentVisits = $allVisits->take(5);

        $recentOrders = $user->orders()
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'upcoming_appointments' => $user->appointments()
                ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
                ->where('appointment_date', '>=', $today)
                ->count(),
            'clinic_visits' => $allVisits->count(),
            'total_orders' => $user->orders()->count(),
            'saved_addresses' => $user->addresses()->count(),
        ];

        return view('patient.dashboard', compact('stats', 'upcomingAppointments', 'recentVisits', 'recentOrders'));
    }
}
