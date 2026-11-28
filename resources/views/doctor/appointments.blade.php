@extends('layouts.panel', ['panelRole' => 'doctor'])

@section('title', 'Appointments - Doctor Panel')
@section('page-title', 'Upcoming Clinic Appointments')

@section('content')
<div class="mc-card p-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Patient</th>
                    <th>Treatment</th>
                    <th>Date &amp; Slot</th>
                    <th>Symptoms</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $apt)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $apt->patient_name }}</div>
                            <div class="small text-muted">{{ $apt->patient_phone }}</div>
                        </td>
                        <td class="small">{{ $apt->service?->title ?? $apt->specialization }}</td>
                        <td class="small">
                            <div>{{ $apt->appointment_date->format('d M Y') }}</div>
                            <div class="text-primary fw-semibold">{{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</div>
                        </td>
                        <td class="small text-muted">{{ Str::limit($apt->symptoms, 70) }}</td>
                        <td><span class="badge {{ $apt->status->badgeClass() }}">{{ $apt->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No upcoming appointments scheduled.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $appointments->links() }}</div>
</div>
@endsection
