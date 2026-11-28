@extends('layouts.panel', ['panelRole' => 'nurse'])

@section('title', 'Booked Appointments - Nurse Panel')
@section('page-title', 'Upcoming Booked Appointments')

@section('content')
<div class="mc-card p-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Patient</th>
                    <th>Doctor &amp; Treatment</th>
                    <th>Date &amp; Time</th>
                    <th>Symptoms</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $apt)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $apt->patient_name }}</div>
                            <div class="small text-muted">{{ $apt->patient_phone }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $apt->doctor?->name }}</div>
                            <div class="text-muted">{{ $apt->service?->title ?? $apt->specialization }}</div>
                        </td>
                        <td class="small">
                            <div>{{ $apt->appointment_date->format('d M Y') }}</div>
                            <div class="text-primary fw-semibold">{{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</div>
                        </td>
                        <td class="small text-muted" style="max-width: 220px;">{{ Str::limit($apt->symptoms, 60) }}</td>
                        <td class="text-end">
                            @if($apt->visit)
                                <a href="{{ route('nurse.orders.show', $apt->visit) }}" class="btn btn-sm btn-outline-primary">Open Visit #{{ $apt->visit->token_number }}</a>
                            @else
                                <form action="{{ route('nurse.checkin', $apt) }}" method="POST" class="d-inline-flex gap-1 align-items-center">
                                    @csrf
                                    <input type="number" step="0.1" name="weight_kg" class="form-control form-control-sm" style="width: 78px;" placeholder="Wt kg">
                                    <input type="text" name="blood_pressure" class="form-control form-control-sm" style="width: 90px;" placeholder="BP">
                                    <button type="submit" class="btn btn-sm btn-success text-nowrap">Send to Doctor</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No upcoming booked appointments.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $appointments->links() }}</div>
</div>
@endsection
