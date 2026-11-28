@extends('layouts.admin')

@section('title', 'Manage Orders - Medicare Admin')
@section('page-title', 'Manage Orders & Prescriptions')

@section('content')
<div class="mc-card p-4">
    <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Order #, customer name or email...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Order Statuses</option>
                @foreach(\App\Enums\OrderStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="prescription_status" class="form-select form-select-sm">
                <option value="">All Rx Statuses</option>
                @foreach(\App\Enums\PrescriptionStatus::cases() as $rx)
                    <option value="{{ $rx->value }}" @selected(request('prescription_status') === $rx->value)>{{ $rx->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Prescription</th>
                    <th>Order Status</th>
                    <th class="text-end">Manage</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $order->order_number }}</div>
                            <div class="small text-muted">{{ $order->created_at->format('d M Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $order->shipping_name }}</div>
                            <div class="small text-muted">{{ $order->shipping_phone }}</div>
                        </td>
                        <td class="fw-bold">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                        <td>
                            <div class="small">{{ $order->payment_method->label() }}</div>
                            <span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $order->prescription_status->badgeClass() }}">{{ $order->prescription_status->label() }}</span>
                        </td>
                        <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-primary">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
