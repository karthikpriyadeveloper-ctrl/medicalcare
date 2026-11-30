@extends('layouts.panel', ['panelRole' => 'nurse'])

@section('title', 'Nurse Clinic Desk - Medicare Clinic')
@section('page-title', 'Nurse Clinic Desk')

@section('content')
<!-- LIVE DOCTOR NOTIFICATIONS (Injection, Tablets & Billing) -->
<div id="liveNotificationWrapper" class="{{ $doctorOrders->isEmpty() ? 'd-none' : '' }} mb-4">
    <div class="mc-card p-3 p-md-4 border-danger bg-danger bg-opacity-10">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 text-danger fw-bold">
                <i class="bi bi-bell-fill me-2"></i>Doctor Orders Ready for Nurse (<span id="liveOrdersCount">{{ $doctorOrders->count() }}</span>)
            </h5>
            <span class="badge bg-danger">Live Auto-Refresh</span>
        </div>
        <div id="liveOrdersList" class="d-grid gap-2">
            @foreach($doctorOrders as $orderVisit)
                @php
                    $injCount = $orderVisit->prescriptions->filter(fn ($p) => $p->isInjection())->count();
                    $tabCount = $orderVisit->prescriptions->count() - $injCount;
                @endphp
                <div class="bg-white border border-danger-subtle rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-danger">Token #{{ $orderVisit->token_number ?? '-' }}</span>
                            <strong class="fs-6">{{ $orderVisit->patient_name }}</strong>
                            <span class="small text-muted">({{ $orderVisit->patient_phone }})</span>
                        </div>
                        <div class="small mt-1">
                            <span class="text-primary fw-semibold">{{ $orderVisit->doctor?->name ?? 'Doctor' }}</span> ordered:
                            @if($injCount > 0)<span class="badge bg-danger-subtle text-danger-emphasis">{{ $injCount }} Injection(s)</span>@endif
                            @if($tabCount > 0)<span class="badge bg-primary-subtle text-primary-emphasis">{{ $tabCount }} Tablet(s)</span>@endif
                        </div>
                        @if($orderVisit->nurse_instructions)
                            <div class="small text-dark mt-1"><i class="bi bi-chat-left-quote text-danger me-1"></i><strong>Doctor Note:</strong> {{ $orderVisit->nurse_instructions }}</div>
                        @endif
                    </div>
                    <a href="{{ route('nurse.orders.show', $orderVisit) }}" class="btn btn-danger fw-semibold">
                        <i class="bi bi-capsule me-1"></i> Give Injection / Tablets &amp; Bill
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Simple 4-Number Summary -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card title="Doctor Orders (Action)" :value="$stats['doctor_orders']" icon="bi-bell-fill" color="danger" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="With / Waiting Doctor" :value="$stats['waiting_doctor']" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Completed Today" :value="$stats['completed']" icon="bi-check2-circle" color="success" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card title="Today's Collection" :value="'₹' . number_format($stats['collection'], 0)" icon="bi-cash-stack" color="primary" />
    </div>
</div>

<div class="row g-4">
    <!-- STEP 1: Walk-In Patient Registration + Weight / BP Check -> Send to Doctor -->
    <div class="col-lg-5">
        <div class="mc-card p-4 mb-4">
            <h5 class="mb-1"><i class="bi bi-person-plus-fill text-primary me-2"></i>1. Walk-In Patient + Weight &amp; BP</h5>
            <p class="small text-muted mb-3">Book walk-in patient, enter Weight &amp; BP, and send straight to Doctor.</p>

            @if($doctors->isEmpty())
                <div class="alert alert-warning small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <span><i class="bi bi-exclamation-triangle me-2"></i>No active doctors exist yet. Add at least one Doctor before sending walk-ins.</span>
                    @if(auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin())
                        <a href="{{ route('admin.doctors.create') }}" class="btn btn-sm btn-warning">Add Doctor</a>
                    @endif
                </div>
            @endif

            <form action="{{ route('nurse.walkin') }}" method="POST">
                @csrf
                <input type="hidden" name="visit_date" value="{{ $selectedDate }}">

                <div class="row g-2 mb-2">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" name="patient_phone" value="{{ old('patient_phone') }}" class="form-control" placeholder="9820020002" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Patient Name <span class="text-danger">*</span></label>
                        <input type="text" name="patient_name" value="{{ old('patient_name') }}" class="form-control" placeholder="Full Name" required>
                    </div>
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Age</label>
                        <input type="number" name="patient_age" min="0" max="120" value="{{ old('patient_age') }}" class="form-control" placeholder="Years">
                    </div>
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Gender</label>
                        <select name="patient_gender" class="form-select">
                            <option value="">Select</option>
                            @foreach(['Male', 'Female', 'Other'] as $g)
                                <option value="{{ $g }}" @selected(old('patient_gender') === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Doctor <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" @selected(old('doctor_id', $doctors->first()?->id) == $doc->id)>{{ $doc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Vitals Box -->
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="small fw-bold text-primary mb-2"><i class="bi bi-activity me-1"></i>Nurse Vitals Check</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Weight (kg)</label>
                            <input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg') }}" class="form-control form-control-sm" placeholder="e.g. 68.5">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">BP (mmHg)</label>
                            <input type="text" name="blood_pressure" value="{{ old('blood_pressure') }}" class="form-control form-control-sm" placeholder="e.g. 120/80">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold mb-1">Temp (°F)</label>
                            <input type="text" name="temperature" value="{{ old('temperature') }}" class="form-control form-control-sm" placeholder="98.6">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold mb-1">Pulse</label>
                            <input type="text" name="pulse_rate" value="{{ old('pulse_rate') }}" class="form-control form-control-sm" placeholder="76">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold mb-1">SpO2</label>
                            <input type="text" name="spo2" value="{{ old('spo2') }}" class="form-control form-control-sm" placeholder="98%">
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Treatment / Problem</label>
                    <select name="service_id" class="form-select form-select-sm mb-2">
                        <option value="">General Consultation</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}">{{ $service->title }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="chief_complaint" value="{{ old('chief_complaint') }}" class="form-control form-control-sm" placeholder="Symptoms: Fever, Cold, BP checkup...">
                </div>

                <button type="submit" class="btn mc-btn-primary w-100 py-2 mt-2" @disabled($doctors->isEmpty())>
                    <i class="bi bi-send-fill me-2"></i>Save Vitals &amp; Send to Doctor
                </button>
            </form>
        </div>

        <!-- Online Booked Appointments Check-In -->
        @if($bookedAppointments->isNotEmpty())
            <div class="mc-card p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-calendar2-check text-success me-2"></i>Online Booked Patients Arriving Today</h6>
                <div class="d-grid gap-3">
                    @foreach($bookedAppointments as $apt)
                        <form action="{{ route('nurse.checkin', $apt) }}" method="POST" class="border rounded-3 p-3 bg-light">
                            @csrf
                            <div class="fw-bold">{{ $apt->patient_name }} <span class="small text-muted fw-normal">({{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }})</span></div>
                            <div class="small text-muted mb-2">{{ $apt->patient_phone }} &bull; {{ $apt->doctor?->name }}</div>
                            <div class="row g-2 mb-2">
                                <div class="col-4"><input type="number" step="0.1" name="weight_kg" class="form-control form-control-sm" placeholder="Weight kg"></div>
                                <div class="col-4"><input type="text" name="blood_pressure" class="form-control form-control-sm" placeholder="BP 120/80"></div>
                                <div class="col-4"><input type="text" name="temperature" class="form-control form-control-sm" placeholder="Temp °F"></div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success w-100">Check-In &amp; Send to Doctor</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- STEP 2 & 3: Today's Live Clinic Patients -->
    <div class="col-lg-7">
        <div class="mc-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Today's Clinic Patients</h5>
                <form action="{{ route('nurse.dashboard') }}" method="GET">
                    <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm" onchange="this.form.submit()">
                </form>
            </div>

            @forelse($todayVisits as $visit)
                <div class="border rounded-4 p-3 mb-3 {{ $visit->queue_status === \App\Enums\VisitQueueStatus::NurseAction ? 'border-danger bg-danger bg-opacity-10' : 'bg-white' }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-primary text-white text-center px-3 py-2" style="min-width: 60px;">
                                <div class="small lh-1 opacity-75">TOKEN</div>
                                <div class="fs-5 fw-bold lh-1 mt-1">#{{ $visit->token_number ?? '-' }}</div>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <strong>{{ $visit->patient_name }}</strong>
                                    <span class="badge {{ $visit->queue_status->badgeClass() }}">{{ $visit->queue_status->label() }}</span>
                                </div>
                                <div class="small text-muted">
                                    {{ $visit->patient_phone }} &bull; {{ $visit->doctor?->name ?? 'Doctor' }}
                                    @if($visit->weight_kg) &bull; Wt: {{ $visit->weight_kg }}kg @endif
                                    @if($visit->blood_pressure) &bull; BP: {{ $visit->blood_pressure }} @endif
                                </div>
                                @if($visit->queue_status === \App\Enums\VisitQueueStatus::Completed)
                                    <div class="small text-success fw-semibold mt-1">
                                        Bill: ₹{{ number_format((float) $visit->total_bill, 2) }} ({{ strtoupper($visit->payment_mode) }})
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            @if($visit->queue_status === \App\Enums\VisitQueueStatus::NurseAction)
                                <a href="{{ route('nurse.orders.show', $visit) }}" class="btn btn-sm btn-danger fw-semibold">
                                    <i class="bi bi-capsule me-1"></i> Injection, Tablets &amp; Bill
                                </a>
                            @elseif($visit->queue_status === \App\Enums\VisitQueueStatus::Completed)
                                <a href="{{ route('nurse.orders.whatsapp', $visit) }}" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                                    <i class="bi bi-whatsapp me-1"></i> WhatsApp Bill
                                </a>
                                <a href="{{ route('nurse.orders.print', $visit) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <a href="{{ route('nurse.orders.show', $visit) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @else
                                <span class="small text-muted fst-italic">Waiting for Doctor...</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-clipboard2-heart fs-1 d-block mb-2"></i>
                    No walk-in patients yet for this date. Add a patient on the left!
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pollUrl = "{{ route('nurse.notifications.poll') }}";
    const wrapper = document.getElementById('liveNotificationWrapper');
    const listEl = document.getElementById('liveOrdersList');
    const countEl = document.getElementById('liveOrdersCount');
    const sidebarBadge = document.getElementById('nurseSidebarBadge');

    const updateBadge = (count) => {
        if (!sidebarBadge) return;
        sidebarBadge.textContent = count;
        sidebarBadge.classList.toggle('d-none', count <= 0);
    };

    updateBadge({{ $doctorOrders->count() }});

    const pollDoctorOrders = async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            updateBadge(data.count || 0);
            if (countEl) countEl.textContent = data.count || 0;

            if ((data.count || 0) === 0) {
                wrapper?.classList.add('d-none');
                return;
            }

            wrapper?.classList.remove('d-none');
            if (listEl) {
                listEl.innerHTML = data.orders.map((o) => `
                    <div class="bg-white border border-danger-subtle rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge bg-danger">Token #${o.token_number ?? '-'}</span>
                                <strong class="fs-6">${o.patient_name}</strong>
                            </div>
                            <div class="small mt-1">
                                <span class="text-primary fw-semibold">${o.doctor_name}</span> ordered:
                                ${o.injections > 0 ? `<span class="badge bg-danger-subtle text-danger-emphasis">${o.injections} Injection(s)</span>` : ''}
                                ${o.tablets > 0 ? `<span class="badge bg-primary-subtle text-primary-emphasis">${o.tablets} Tablet(s)</span>` : ''}
                            </div>
                        </div>
                        <a href="${o.url}" class="btn btn-danger fw-semibold">
                            <i class="bi bi-capsule me-1"></i> Give Injection / Tablets &amp; Bill
                        </a>
                    </div>
                `).join('');
            }
        } catch (e) {}
    };

    setInterval(pollDoctorOrders, 8000);
});
</script>
@endpush
