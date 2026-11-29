@extends('layouts.admin')

@section('title', "Today's Clinic Queue - Medicare Clinic")
@section('page-title', "Today's Walk-In Token & Queue Desk")

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <form action="{{ route('admin.queue.index') }}" method="GET" class="d-flex align-items-center gap-2">
        <label class="small fw-semibold text-muted mb-0">Date:</label>
        <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm" onchange="this.form.submit()">
    </form>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.visits.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-clock-history me-1"></i> Full Patient History
        </a>
        <a href="{{ route('admin.appointments.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-calendar2-week me-1"></i> All Appointments
        </a>
    </div>
</div>

<!-- Live Queue Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card title="Waiting" :value="$queueStats['waiting']" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="In Consultation" :value="$queueStats['in_consultation']" icon="bi-heart-pulse" color="info" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Completed" :value="$queueStats['completed']" icon="bi-check2-circle" color="success" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Clinic Collection" :value="'₹' . number_format($queueStats['collection'], 0)" icon="bi-cash-stack" color="primary" />
    </div>
</div>

<div class="row g-4">
    <!-- Quick Walk-In Token Form (Phone & Tablet Friendly) -->
    <div class="col-lg-4">
        <div class="mc-card p-4 mb-4">
            <h5 class="mb-1"><i class="bi bi-person-plus-fill text-primary me-2"></i>Issue Walk-In Token</h5>
            <p class="small text-muted mb-3">Quickly add a walk-in patient from phone or tablet reception.</p>

            <form action="{{ route('admin.queue.walkin') }}" method="POST">
                @csrf
                <input type="hidden" name="visit_date" value="{{ $selectedDate }}">

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Phone Number <span class="text-danger">*</span></label>
                    <input type="tel" name="patient_phone" value="{{ old('patient_phone') }}" class="form-control @error('patient_phone') is-invalid @enderror" placeholder="e.g. 9820020002" required>
                    @error('patient_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Patient Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="patient_name" value="{{ old('patient_name') }}" class="form-control @error('patient_name') is-invalid @enderror" placeholder="Patient name" required>
                    @error('patient_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Age</label>
                        <input type="number" name="patient_age" min="0" max="120" value="{{ old('patient_age') }}" class="form-control" placeholder="Years">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Gender</label>
                        <select name="patient_gender" class="form-select">
                            <option value="">Select</option>
                            @foreach(['Male', 'Female', 'Other'] as $g)
                                <option value="{{ $g }}" @selected(old('patient_gender') === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Treatment / Service</label>
                    <select name="service_id" class="form-select">
                        <option value="">General Consultation</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>
                                {{ $service->title }} {{ $service->price ? '(₹' . number_format((float) $service->price, 0) . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if($services->isEmpty())
                        <div class="form-text">No services added yet (optional). <a href="{{ route('admin.services.create') }}">Add Service</a>.</div>
                    @endif
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Doctor</label>
                    <select name="doctor_id" class="form-select">
                        <option value="">Assign Doctor</option>
                        @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}" @selected(old('doctor_id', $doctors->first()?->id) == $doc->id)>
                                {{ $doc->name }} ({{ $doc->specialization }})
                            </option>
                        @endforeach
                    </select>
                    @if($doctors->isEmpty())
                        <div class="form-text">No doctors added yet (optional for queue). <a href="{{ route('admin.doctors.create') }}">Add Doctor</a>.</div>
                    @endif
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Chief Complaint / Symptoms</label>
                    <textarea name="chief_complaint" rows="2" class="form-control" placeholder="Fever, cold, BP checkup, follow-up...">{{ old('chief_complaint') }}</textarea>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" name="open_immediately" value="1" class="btn mc-btn-primary">
                        <i class="bi bi-file-earmark-medical me-1"></i> Issue Token &amp; Open Rx Pad
                    </button>
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Add to Waiting Queue Only
                    </button>
                </div>
            </form>
        </div>

        @if($pendingAppointments->isNotEmpty())
            <div class="mc-card p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-calendar-check text-success me-2"></i>Booked Appointments to Check-In ({{ $pendingAppointments->count() }})</h6>
                <div class="d-grid gap-2">
                    @foreach($pendingAppointments as $apt)
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <div class="fw-bold">{{ $apt->patient_name }}</div>
                                    <div class="small text-muted">{{ $apt->patient_phone }} &bull; {{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}</div>
                                    <div class="small text-primary">{{ $apt->service?->title ?? $apt->specialization }}</div>
                                </div>
                                <form action="{{ route('admin.queue.checkin', $apt) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success text-nowrap">
                                        <i class="bi bi-box-arrow-in-right me-1"></i> Check-In
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Live Queue Board -->
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Live Clinic Queue ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }})</h5>
                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $visits->count() }} Patient(s)</span>
            </div>

            @forelse($visits as $visit)
                <div class="border rounded-4 p-3 mb-3 {{ $visit->queue_status === \App\Enums\VisitQueueStatus::InConsultation ? 'border-info bg-info bg-opacity-10' : 'bg-white' }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-primary text-white text-center px-3 py-2" style="min-width: 64px;">
                                <div class="small lh-1 opacity-75">TOKEN</div>
                                <div class="fs-4 fw-bold lh-1 mt-1">#{{ $visit->token_number ?? '-' }}</div>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-bold fs-6">{{ $visit->patient_name }}</span>
                                    <span class="badge {{ $visit->queue_status->badgeClass() }}">{{ $visit->queue_status->label() }}</span>
                                    @if($visit->prescriptions->isNotEmpty())
                                        <span class="badge bg-primary-subtle text-primary-emphasis">{{ $visit->prescriptions->count() }} Tablet(s)</span>
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-telephone me-1"></i>{{ $visit->patient_phone }}
                                    @if($visit->patient_age) &bull; {{ $visit->patient_age }}y {{ $visit->patient_gender }} @endif
                                    &bull; {{ $visit->service?->title ?? 'General Consultation' }}
                                </div>
                                @if($visit->diagnosis || $visit->chief_complaint)
                                    <div class="small text-secondary mt-1">
                                        <strong>{{ $visit->diagnosis ? 'Dx:' : 'Complaint:' }}</strong>
                                        {{ Str::limit($visit->diagnosis ?: $visit->chief_complaint, 85) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.visits.show', $visit) }}" class="btn btn-sm mc-btn-primary">
                                <i class="bi bi-capsule me-1"></i> Consult &amp; Rx
                            </a>
                            <a href="{{ route('admin.visits.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-printer"></i>
                            </a>
                            <a href="{{ $visit->whatsappShareUrl($clinicSettings['clinic_name'] ?? null) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="Share Rx on WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <i class="bi bi-clipboard2-pulse fs-1 text-muted d-block mb-2"></i>
                    <h6 class="text-muted">No patients in the queue for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}.</h6>
                    <p class="small text-muted mb-0">Issue a walk-in token on the left or check in an online appointment.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
