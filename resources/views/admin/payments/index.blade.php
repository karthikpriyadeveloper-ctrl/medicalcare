@extends('layouts.admin')

@section('title', 'Manage Payments - Medicare Admin')
@section('page-title', 'Manage Payments')

@section('content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form action="{{ route('admin.payments.index') }}" method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Transaction ID or Order #...">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(\App\Enums\PaymentStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
        </form>
        <div class="fw-bold text-success">Total Collected: ₹{{ number_format($paidTotal, 2) }}</div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Method</th>
                    <th>Transaction ID</th>
                    <th>Amount</th>
                    <th>Paid At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td class="fw-bold">
                            @if($payment->order)
                                <a href="{{ route('admin.orders.show', $payment->order) }}" class="text-decoration-none">{{ $payment->order->order_number }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $payment->user?->name ?? '-' }}</td>
                        <td>{{ $payment->payment_method->label() }}</td>
                        <td class="small text-muted">{{ $payment->transaction_id ?? $payment->gateway_order_id ?? '-' }}</td>
                        <td class="fw-semibold">₹{{ number_format((float) $payment->amount, 2) }}</td>
                        <td class="small text-muted">{{ $payment->paid_at?->format('d M Y, h:i A') ?? '-' }}</td>
                        <td>
                            <form action="{{ route('admin.payments.status', $payment) }}" method="POST" class="d-flex gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="form-select form-select-sm" style="width: 120px;">
                                    @foreach(\App\Enums\PaymentStatus::cases() as $st)
                                        <option value="{{ $st->value }}" @selected($payment->status === $st)>{{ $st->label() }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $payments->links() }}</div>
</div>
@endsection
