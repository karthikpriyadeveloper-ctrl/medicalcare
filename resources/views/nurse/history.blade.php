@extends('layouts.panel', ['panelRole' => 'nurse'])

@section('title', 'Patient History - Nurse Panel')
@section('page-title', 'All Patients Visit History & Bills')

@section('content')
<div class="mc-card p-4">
    <form action="{{ route('nurse.history') }}" method="GET" class="row g-2 mb-4" style="max-width: 520px;">
        <div class="col">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by phone, patient name, diagnosis...">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn mc-btn-primary">Search</button>
        </div>
    </form>

    @forelse($visits as $visit)
        <div class="border rounded-3 p-3 mb-3 bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <span class="badge bg-primary me-1">{{ $visit->visit_date->format('d M Y') }}</span>
                    <strong>{{ $visit->patient_name }}</strong>
                    <span class="small text-muted">({{ $visit->patient_phone }})</span>
                    <span class="badge {{ $visit->queue_status->badgeClass() }} ms-1">{{ $visit->queue_status->label() }}</span>
                </div>
                <div class="d-flex gap-1">
                    <a href="{{ route('nurse.orders.show', $visit) }}" class="btn btn-sm btn-outline-primary">Open</a>
                    <a href="{{ route('nurse.orders.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                    <a href="{{ route('nurse.orders.whatsapp', $visit) }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
            <div class="small text-muted mb-1">
                Doctor: {{ $visit->doctor?->name ?? '-' }}
                @if($visit->nurse) &bull; Nurse: {{ $visit->nurse->name }} @endif
                @if($visit->weight_kg) &bull; Weight: {{ $visit->weight_kg }}kg @endif
                @if($visit->blood_pressure) &bull; BP: {{ $visit->blood_pressure }} @endif
                &bull; <strong class="text-success">Bill: ₹{{ number_format((float) $visit->total_bill, 2) }}</strong>
            </div>
            @if($visit->diagnosis)
                <div class="small"><strong>Diagnosis:</strong> {{ $visit->diagnosis }}</div>
            @endif
        </div>
    @empty
        <p class="text-muted text-center py-4 mb-0">No patient visits found.</p>
    @endforelse
    <div class="mt-3">{{ $visits->links() }}</div>
</div>
@endsection
