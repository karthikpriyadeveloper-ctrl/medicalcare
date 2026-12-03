<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $kpi = DB::selectOne(
            'SELECT
                (SELECT COUNT(*) FROM doctors WHERE is_active = 1) AS active_doctors,
                (SELECT COUNT(*) FROM doctors) AS total_doctors,
                (SELECT COUNT(*) FROM departments WHERE is_active = 1) AS active_departments,
                (SELECT COUNT(*) FROM specializations WHERE is_active = 1) AS active_specializations,
                (SELECT COUNT(*) FROM services WHERE is_active = 1) AS active_services,
                (SELECT COUNT(*) FROM facilities WHERE is_active = 1) AS active_facilities,
                (SELECT COUNT(*) FROM gallery_items WHERE is_active = 1) AS active_gallery,
                (SELECT COUNT(*) FROM testimonials WHERE is_active = 1) AS active_testimonials,
                (SELECT COUNT(*) FROM appointments) AS total_appointments,
                (SELECT COUNT(*) FROM appointments WHERE status = ?) AS pending_appointments,
                (SELECT COUNT(*) FROM contact_messages WHERE status = ?) AS unread_messages',
            [
                AppointmentStatus::Pending->value,
                'unread',
            ]
        );

        $stats = [
            'active_doctors' => (int) ($kpi->active_doctors ?? 0),
            'total_doctors' => (int) ($kpi->total_doctors ?? 0),
            'active_departments' => (int) ($kpi->active_departments ?? 0),
            'active_specializations' => (int) ($kpi->active_specializations ?? 0),
            'active_services' => (int) ($kpi->active_services ?? 0),
            'active_facilities' => (int) ($kpi->active_facilities ?? 0),
            'active_gallery' => (int) ($kpi->active_gallery ?? 0),
            'active_testimonials' => (int) ($kpi->active_testimonials ?? 0),
            'total_appointments' => (int) ($kpi->total_appointments ?? 0),
            'pending_appointments' => (int) ($kpi->pending_appointments ?? 0),
            'unread_messages' => (int) ($kpi->unread_messages ?? 0),
        ];

        $recentAppointments = Appointment::query()
            ->with('doctor:id,name,specialization')
            ->latest()
            ->limit(6)
            ->get();

        $recentMessages = ContactMessage::query()
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentAppointments', 'recentMessages'));
    }
}
