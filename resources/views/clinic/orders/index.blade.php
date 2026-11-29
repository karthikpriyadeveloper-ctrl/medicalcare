@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Clinical Doctor Orders - Medicare Clinic')
@section('page-title', 'Clinical Doctor Orders & Nursing Execution')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Pending Orders" :value="$stats['pending']" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="In Progress" :value="$stats['in_progress']" icon="bi-activity" color="info" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="STAT / Urgent Active" :value="$stats['stat_urgent']" icon="bi-exclamation-diamond" color="danger" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Completed Today" :value="$stats['completed_today']" icon="bi-check2-circle" color="success" />
    </div>
</div>

@can('doctor_orders.create')
<div class="mc-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-file-medical text-primary me-2"></i>Issue New Doctor Order</h5>
    @if($patients->isEmpty())
        <div class="alert alert-warning small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <span><i class="bi bi-exclamation-triangle me-2"></i><strong>Prerequisite Missing:</strong> Register at least one Patient before issuing Doctor Orders.</span>
            <a href="{{ route('clinic.patients.create') }}" class="btn btn-sm btn-warning">Register Patient</a>
        </div>
    @endif
    <form method="POST" action="{{ route('clinic.orders.store') }}" class="row g-2">
        @csrf
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Patient *</label>
            <select name="patient_id" class="form-select form-select-sm" required>
                <option value="">Select Patient</option>
                @foreach($patients as $patient)
                    <option value="{{ $patient->id }}" @selected((string) old('patient_id') === (string) $patient->id)>{{ $patient->name }} ({{ $patient->patient_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Order Type *</label>
            <select name="order_type" class="form-select form-select-sm" required>
                @foreach($orderTypes as $key => $label)
                    <option value="{{ $key }}" @selected(old('order_type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Priority *</label>
            <select name="priority" class="form-select form-select-sm" required>
                @foreach($priorities as $key => $label)
                    <option value="{{ $key }}" @selected(old('priority') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Assign Staff</label>
            <select name="assigned_to" class="form-select form-select-sm">
                <option value="">Auto-Notify Team</option>
                @foreach($assignableStaff as $staff)
                    <option value="{{ $staff->id }}" @selected((string) old('assigned_to') === (string) $staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Order Title *</label>
            <input type="text" name="title" value="{{ old('title') }}" class="form-control form-control-sm" placeholder="e.g. Paracetamol 1g IM Injection" required>
        </div>
        <div class="col-md-9">
            <label class="form-label small fw-semibold mb-1">Clinical Instructions *</label>
            <input type="text" name="instructions" value="{{ old('instructions') }}" class="form-control form-control-sm" placeholder="Dosage, route, monitoring notes..." required>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-sm w-100" @disabled($patients->isEmpty())><i class="bi bi-send me-1"></i> Issue Order</button>
        </div>
    </form>
</div>
@endcan

<div class="mc-card p-4">
    <form method="GET" action="{{ route('clinic.orders.index') }}" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search order #, patient, or title...">
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="priority" class="form-select form-select-sm">
                <option value="">All Priorities</option>
                @foreach($priorities as $key => $label)
                    <option value="{{ $key }}" @selected(request('priority') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="order_type" class="form-select form-select-sm">
                <option value="">All Types</option>
                @foreach($orderTypes as $key => $label)
                    <option value="{{ $key }}" @selected(request('order_type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Filter</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Patient</th>
                    <th>Order &amp; Instructions</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr class="small">
                        <td class="fw-semibold text-nowrap">
                            <div>{{ $order->order_number }}</div>
                            <span class="badge bg-light text-dark border">{{ $orderTypes[$order->order_type] ?? $order->order_type }}</span>
                        </td>
                        <td>
                            @if($order->patient)
                                <a href="{{ route('clinic.patients.show', $order->patient) }}" class="fw-semibold text-decoration-none">{{ $order->patient->name }}</a>
                                <div class="text-muted">{{ $order->patient->patient_code }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->title }}</div>
                            <div class="text-secondary">{{ $order->instructions }}</div>
                            @if($order->execution_notes)
                                <div class="text-success mt-1"><i class="bi bi-check-circle me-1"></i>{{ $order->execution_notes }}</div>
                            @endif
                            <div class="text-muted mt-1">Ordered by {{ $order->orderedBy?->name ?? 'Doctor' }} · {{ $order->created_at?->diffForHumans() }}</div>
                        </td>
                        <td><span class="badge {{ $order->priorityBadgeClass() }}">{{ $priorities[$order->priority] ?? $order->priority }}</span></td>
                        <td>
                            <span class="badge {{ $order->statusBadgeClass() }}">{{ $statuses[$order->status] ?? $order->status }}</span>
                            @if($order->completedBy)
                                <div class="text-muted mt-1">By {{ $order->completedBy->name }}</div>
                            @endif
                        </td>
                        <td class="text-end" style="min-width: 240px;">
                            @if(in_array($order->status, ['pending', 'in_progress'], true))
                                @can('execute', $order)
                                    <form method="POST" action="{{ route('clinic.orders.execute', $order) }}" class="d-flex flex-column gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="execution_notes" class="form-control form-control-sm" placeholder="Execution notes...">
                                        <div class="d-flex gap-1 justify-content-end">
                                            @if($order->status === 'pending')
                                                <button type="submit" name="status" value="in_progress" class="btn btn-sm btn-outline-info py-0 px-2">Start</button>
                                            @endif
                                            <button type="submit" name="status" value="completed" class="btn btn-sm btn-success py-0 px-2">Complete</button>
                                        </div>
                                    </form>
                                @endcan
                                @can('cancel', $order)
                                    <form method="POST" action="{{ route('clinic.orders.cancel', $order) }}" class="mt-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0">Cancel</button>
                                    </form>
                                @endcan
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No clinical doctor orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
