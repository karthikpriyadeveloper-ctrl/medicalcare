@extends('layouts.admin')

@section('title', 'Admin Dashboard - Medicare Clinic')
@section('page-title', 'Clinic & Pharmacy Overview')

@section('content')
<div class="mc-card p-3 p-md-4 mb-4 bg-primary text-white border-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h5 class="text-white mb-1"><i class="bi bi-clipboard2-pulse me-2"></i>Daily Clinic Desk (Phone &amp; Tablet Ready)</h5>
            <div class="small text-white text-opacity-75">
                Issue walk-in tokens, view patient visit history, write ordered tablet prescriptions, and share Rx bills on WhatsApp.
                <strong class="ms-1">Today's Visits: {{ $stats['today_visits'] }}</strong>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.queue.index') }}" class="btn btn-light text-primary fw-bold btn-sm px-3">
                <i class="bi bi-people-fill me-1"></i> Open Today's Queue
            </a>
            <a href="{{ route('admin.visits.index') }}" class="btn btn-outline-light btn-sm px-3">
                <i class="bi bi-clock-history me-1"></i> Patient History
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Total Patients" :value="$stats['total_patients']" icon="bi-people" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Total Doctors" :value="$stats['total_doctors']" icon="bi-person-badge" color="info" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Total Appointments" :value="$stats['total_appointments']" icon="bi-calendar2-week" color="success" :subtitle="$stats['pending_appointments'] . ' pending'" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Pending Appointments" :value="$stats['pending_appointments']" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card title="Total Products" :value="$stats['total_products']" icon="bi-capsule" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card title="Total Orders" :value="$stats['total_orders']" icon="bi-box-seam" color="info" />
    </div>
    <div class="col-sm-12 col-xl-4">
        <x-stat-card title="Total Revenue (Paid)" :value="'₹' . number_format($stats['total_revenue'], 2)" icon="bi-currency-rupee" color="success" :subtitle="$stats['unread_messages'] . ' unread contact messages'" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Appointments</h5>
                <a href="{{ route('admin.appointments.index') }}" class="btn btn-sm btn-outline-primary">Manage All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAppointments as $apt)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $apt->patient_name }}</div>
                                    <div class="small text-muted">{{ $apt->appointment_number }}</div>
                                </td>
                                <td class="small">{{ $apt->doctor?->name }}</td>
                                <td class="small">{{ $apt->appointment_date->format('d M') }} {{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</td>
                                <td><span class="badge {{ $apt->status->badgeClass() }}">{{ $apt->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No appointments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Orders</h5>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary">Manage All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-decoration-none">{{ $order->order_number }}</a></td>
                                <td class="small">{{ $order->shipping_name }}</td>
                                <td class="fw-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                                <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($lowStockProducts->isNotEmpty())
        <div class="col-12">
            <div class="mc-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Low Stock Inventory Alert</h5>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-danger">Update Inventory</a>
                </div>
                <div class="row g-3">
                    @foreach($lowStockProducts as $prod)
                        <div class="col-md-4 col-lg-2">
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="small fw-bold text-truncate">{{ $prod->name }}</div>
                                <div class="small text-muted">{{ $prod->sku }}</div>
                                <div class="mt-1 fw-bold text-danger">Stock: {{ $prod->stock_quantity }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
