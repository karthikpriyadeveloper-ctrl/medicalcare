@extends('layouts.dashboard')

@section('title', 'My Orders - Medicare Clinic')

@section('dashboard-content')
<div class="mc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">My Pharmacy Orders</h4>
        <a href="{{ route('shop.index') }}" class="btn mc-btn-primary btn-sm"><i class="bi bi-bag-plus me-1"></i> Shop Products</a>
    </div>

    @if($orders->isEmpty())
        <div class="text-center py-5">
            <i class="bi bi-bag-x fs-1 text-muted mb-2 d-block"></i>
            <p class="text-muted mb-3">You haven't placed any orders yet.</p>
            <a href="{{ route('shop.index') }}" class="btn mc-btn-primary btn-sm">Browse Medical Store</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>Rx Status</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td class="fw-bold">{{ $order->order_number }}</td>
                            <td class="small text-muted">{{ $order->created_at->format('d M Y') }}</td>
                            <td>{{ $order->items->sum('quantity') }} item(s)</td>
                            <td class="fw-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>
                                <div class="small">{{ $order->payment_method->label() }}</div>
                                <span class="badge {{ $order->payment_status->badgeClass() }}">{{ $order->payment_status->label() }}</span>
                            </td>
                            <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                            <td><span class="badge {{ $order->prescription_status->badgeClass() }}">{{ $order->prescription_status->label() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('patient.orders.show', $order) }}" class="btn btn-outline-primary btn-sm">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
