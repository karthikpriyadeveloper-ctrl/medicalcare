<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $kpi = DB::selectOne(
            'SELECT
                (SELECT COUNT(*) FROM users WHERE role = ?) AS total_patients,
                (SELECT COUNT(*) FROM doctors) AS total_doctors,
                (SELECT COUNT(*) FROM appointments) AS total_appointments,
                (SELECT COUNT(*) FROM appointments WHERE status = ?) AS pending_appointments,
                (SELECT COUNT(*) FROM products) AS total_products,
                (SELECT COUNT(*) FROM orders) AS total_orders,
                (SELECT COUNT(*) FROM patient_visits WHERE visit_date >= ? AND visit_date < ?) AS today_visits,
                (SELECT COALESCE(SUM(total_bill), 0) FROM patient_visits WHERE payment_status = ?) AS clinic_revenue,
                (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = ?) AS online_revenue,
                (SELECT COUNT(*) FROM contact_messages WHERE status = ?) AS unread_messages',
            [
                UserRole::Patient->value,
                AppointmentStatus::Pending->value,
                $today,
                $tomorrow,
                'paid',
                PaymentStatus::Paid->value,
                'unread',
            ]
        );

        $clinicRevenue = (float) ($kpi->clinic_revenue ?? 0);
        $onlineRevenue = (float) ($kpi->online_revenue ?? 0);

        $stats = [
            'total_patients' => (int) ($kpi->total_patients ?? 0),
            'total_doctors' => (int) ($kpi->total_doctors ?? 0),
            'total_appointments' => (int) ($kpi->total_appointments ?? 0),
            'pending_appointments' => (int) ($kpi->pending_appointments ?? 0),
            'total_products' => (int) ($kpi->total_products ?? 0),
            'total_orders' => (int) ($kpi->total_orders ?? 0),
            'today_visits' => (int) ($kpi->today_visits ?? 0),
            'clinic_revenue' => $clinicRevenue,
            'total_revenue' => $onlineRevenue + $clinicRevenue,
            'unread_messages' => (int) ($kpi->unread_messages ?? 0),
        ];

        $recentAppointments = Appointment::query()
            ->with('doctor:id,name,specialization')
            ->latest()
            ->limit(6)
            ->get();

        $recentOrders = Order::query()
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
