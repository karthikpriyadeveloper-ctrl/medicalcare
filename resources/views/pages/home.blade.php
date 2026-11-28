@extends('layouts.app')

@section('title', ($clinicSettings['clinic_name'] ?? 'Medicare Family Clinic') . ' - Home')

@section('content')
<!-- Simple, Clear Clinic Hero -->
<section class="mc-hero py-5">
    <div class="container py-lg-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="mc-hero-badge mb-3">
                    <i class="bi bi-hospital"></i>
                    <span>Neighborhood Family Clinic &bull; Phone &amp; Tablet Ready</span>
                </div>
                <h1 class="display-5 fw-bold mb-3">
                    {{ $clinicSettings['hero_headline'] ?? 'Your Health, Our Priority.' }}
                </h1>
                <p class="lead text-secondary mb-4">
                    Simple, fast clinic care for your family — book appointments online or walk in, get quick vitals check by our Nurse, Doctor consultation, Injections &amp; Tablets, and instant WhatsApp Bill &amp; Prescription.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary btn-lg px-4">
                        <i class="bi bi-calendar2-check me-2"></i>Book Appointment
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-lg px-4 rounded-3 fw-semibold bg-white">
                        <i class="bi bi-phone me-2"></i>Doctor / Nurse / Patient Login
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="mc-card p-4 bg-white border-0 shadow">
                    <h5 class="mb-3 text-primary"><i class="bi bi-diagram-3 me-2"></i>Simple 4-Step Clinic Flow</h5>
                    <div class="d-grid gap-3 small">
                        <div class="d-flex gap-3 align-items-start">
                            <span class="badge bg-success rounded-circle p-2">1</span>
                            <div><strong>Nurse Desk:</strong> Walk-in / Appointment check-in, Weight &amp; BP check → Send to Doctor.</div>
                        </div>
                        <div class="d-flex gap-3 align-items-start">
                            <span class="badge bg-primary rounded-circle p-2">2</span>
                            <div><strong>Doctor Consult:</strong> Doctor sees Weight/BP &amp; past history, prescribes Injections &amp; Ordered Tablets.</div>
                        </div>
                        <div class="d-flex gap-3 align-items-start">
                            <span class="badge bg-danger rounded-circle p-2">3</span>
                            <div><strong>Live Nurse Alert:</strong> Nurse receives notification, gives Injection &amp; Tablets, generates total bill.</div>
                        </div>
                        <div class="d-flex gap-3 align-items-start">
                            <span class="badge bg-dark rounded-circle p-2">4</span>
                            <div><strong>WhatsApp Bill &amp; History:</strong> Patient gets Bill + Tablet Order on WhatsApp &amp; in Patient Panel.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Clinic Treatments -->
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Clinic Care</span>
                <h2 class="mt-1 mb-0">Treatments We Provide</h2>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-outline-primary btn-sm rounded-3">All Treatments</a>
        </div>
        <div class="row g-4">
            @foreach($services as $service)
                <div class="col-md-6 col-lg-4">
                    <x-service-card :service="$service" />
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Our Doctors -->
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Medical Team</span>
                <h2 class="mt-1 mb-0">Our Doctors &amp; Clinic Staff</h2>
            </div>
            <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-sm rounded-3">View Doctors &amp; Nurses</a>
        </div>
        <div class="row g-4">
            @foreach($doctors as $doctor)
                <div class="col-sm-6 col-lg-3">
                    <x-doctor-card :doctor="$doctor" />
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Clinic Hours & Contact Strip -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <h3 class="text-white mb-1">{{ $clinicSettings['clinic_name'] ?? 'Medicare Family Clinic' }}</h3>
                <p class="mb-0 text-white text-opacity-75 small">
                    <i class="bi bi-geo-alt me-1"></i>{{ $clinicSettings['clinic_address'] ?? '120 Healthcare Avenue, Indiranagar, Bengaluru' }}
                    &bull; <i class="bi bi-telephone me-1"></i>{{ $clinicSettings['clinic_phone'] ?? '+91 80 4123 8900' }}
                    &bull; <i class="bi bi-clock me-1"></i>{{ $clinicSettings['clinic_hours'] ?? 'Mon - Sat: 08:00 AM - 09:00 PM' }}
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('appointments.create') }}" class="btn btn-light text-primary fw-bold px-4">Book Visit Now</a>
            </div>
        </div>
    </div>
</section>
@endsection
