@extends('layouts.admin')

@section('title', 'Patient Visit History - Medicare Clinic')
@section('page-title', 'Patient Visits & Medical History')

@section('content')
<div class="mc-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form action="{{ route('admin.visits.index') }}" method="GET" class="row g-2 flex-grow-1">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search phone, patient name, visit #, diagnosis...">
            </div>
            <div class="col-md-3">
                <select name="queue_status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(\App\Enums\VisitQueueStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('queue_status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">Filter</button>
                @if(request()->hasAny(['search', 'queue_status', 'date']))
                    <a href="{{ route('admin.visits.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>
        <a href="{{ route('admin.queue.index') }}" class="btn mc-btn-primary btn-sm text-nowrap">
            <i class="bi bi-plus-lg me-1"></i> Today's Queue
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Visit / Token</th>
                    <th>Patient</th>
                    <th>Treatment &amp; Doctor</th>
                    <th>Diagnosis &amp; Tablets</th>
                    <th>Bill</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visits as $visit)
                    <tr>
                        <td>
                            <div class="fw-bold small">{{ $visit->visit_number }}</div>
                            <div class="small text-muted">
                                {{ $visit->visit_date->format('d M Y') }}
                                @if($visit->token_number) &bull; Token #{{ $visit->token_number }} @endif
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $visit->patient_name }}</div>
                            <div class="small text-muted">{{ $visit->patient_phone }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $visit->service?->title ?? 'General Consultation' }}</div>
                            <div class="text-muted">{{ $visit->doctor?->name ?? '-' }}</div>
                        </td>
                        <td class="small" style="max-width: 240px;">
                            <div class="text-dark">{{ Str::limit($visit->diagnosis ?: $visit->chief_complaint ?: '-', 65) }}</div>
                            @if($visit->prescriptions->isNotEmpty())
                                <span class="badge bg-primary-subtle text-primary-emphasis mt-1">
                                    {{ $visit->prescriptions->count() }} Prescribed Tablet(s)
                                </span>
                            @endif
                        </td>
                        <td class="small">
                            <div class="fw-bold">₹{{ number_format((float) $visit->total_bill, 2) }}</div>
                            <span class="badge {{ $visit->payment_status === 'paid' ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                                {{ strtoupper($visit->payment_status) }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $visit->queue_status->badgeClass() }}">{{ $visit->queue_status->label() }}</span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.visits.show', $visit) }}" class="btn btn-sm btn-outline-primary">Open Rx</a>
                                <a href="{{ route('admin.visits.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Rx & Bill">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No clinic visits found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $visits->links() }}</div>
</div>
@endsection
