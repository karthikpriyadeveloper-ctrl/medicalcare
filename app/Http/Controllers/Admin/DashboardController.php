<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\Doctor;
use App\Models\Order;
use App\Models\PatientVisit;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_patients' => User::query()->where('role', UserRole::Patient)->count(),
            'total_doctors' => Doctor::query()->count(),
            'total_appointments' => Appointment::query()->count(),
            'pending_appointments' => Appointment::query()->where('status', AppointmentStatus::Pending)->count(),
            'total_products' => Product::query()->count(),
            'total_orders' => Order::query()->count(),
            'today_visits' => PatientVisit::query()->whereDate('visit_date', now()->toDateString())->count(),
            'clinic_revenue' => (float) PatientVisit::query()->where('payment_status', 'paid')->sum('total_bill'),
            'total_revenue' => (float) Payment::query()->where('status', PaymentStatus::Paid)->sum('amount')
                + (float) PatientVisit::query()->where('payment_status', 'paid')->sum('total_bill'),
            'unread_messages' => ContactMessage::query()->where('status', 'unread')->count(),
        ];

        $recentAppointments = Appointment::query()
            ->with('doctor')
            ->latest()
            ->limit(6)
            ->get();

        $recentOrders = Order::query()
            ->with('user')
            ->latest()
            ->limit(6)
            ->get();

        $lowStockProducts = Product::query()
            ->where('stock_quantity', '<=', 15)
            ->orderBy('stock_quantity')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentAppointments',
            'recentOrders',
            'lowStockProducts'
        ));
    }
}
