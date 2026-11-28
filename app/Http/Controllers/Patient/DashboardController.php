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

        $upcomingAppointments = $user->appointments()
            ->with(['doctor', 'service'])
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->whereDate('appointment_date', '>=', now()->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->limit(5)
            ->get();

        $recentVisits = $this->visitService->getHistoryForUser($user)->take(5);

        $recentOrders = $user->orders()
            ->with('items')
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'total_appointments' => $user->appointments()->count(),
            'upcoming_appointments' => $user->appointments()
                ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
                ->whereDate('appointment_date', '>=', now()->toDateString())
                ->count(),
            'clinic_visits' => $this->visitService->getHistoryForUser($user)->count(),
            'total_orders' => $user->orders()->count(),
            'saved_addresses' => $user->addresses()->count(),
        ];

        return view('patient.dashboard', compact('stats', 'upcomingAppointments', 'recentVisits', 'recentOrders'));
    }
}
