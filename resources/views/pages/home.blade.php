@extends('layouts.app')

@section('title', 'Medicare Clinic - Trusted Multi-Specialty Healthcare')
@section('meta_description', 'Visit Medicare Clinic for experienced specialist doctors, coordinated clinical departments, modern healthcare facilities, and convenient online appointment requests.')

@section('content')
<!-- Modern White & Light-Blue Hospital Hero Banner -->
<section class="mc-clinic-hero py-4">
    <div class="container py-lg-2">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <span class="mc-hero-badge mb-2">
                    <i class="bi bi-patch-check-fill text-primary"></i>
                    NABH Standards · Multi-Specialty Care
                </span>
                <h1 class="display-5 fw-extrabold mb-2">
                    Compassionate Medical Care You Can Trust.
                </h1>
                <p class="lead text-secondary mb-3 fs-6">
                    Welcome to Medicare Clinic. Connect with experienced specialist doctors, modern diagnostic facilities, and attentive clinical teams dedicated to your family's lifelong health and well-being.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary px-4 py-2">
                        <i class="bi bi-calendar2-check me-2"></i>Request Appointment
                    </a>
                    <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary px-4 py-2 rounded-3 fw-semibold">
                        <i class="bi bi-person-badge me-2"></i>Meet Our Doctors
                    </a>
                </div>

                <!-- Quick Clinic Trust Row -->
                <div class="row g-2 pt-1">
                    <div class="col-6 col-sm-3">
                        <div class="p-2 p-md-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">25,000+</div>
                            <div class="small text-muted">Patients Cared For</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-2 p-md-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">20+</div>
                            <div class="small text-muted">Specialist Doctors</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-2 p-md-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">18+</div>
                            <div class="small text-muted">Years of Excellence</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="p-2 p-md-3 rounded-3 bg-white border shadow-sm h-100">
                            <div class="fs-5 fw-extrabold text-primary">99%</div>
                            <div class="small text-muted">Patient Satisfaction</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="mc-card p-3 p-md-4 bg-white">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <x-clinic-logo :size="52" />
                        <div>
                            <div class="fw-extrabold fs-5 mc-text-heading">Medicare Clinic</div>
                            <div class="small text-muted">Trusted Multi-Specialty Care for Every Generation</div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mb-3">
                        <div class="d-flex gap-3 align-items-start p-2 p-md-3 rounded-3 bg-primary-subtle bg-opacity-50">
                            <i class="bi bi-clock-fill text-primary fs-5"></i>
                            <div>
                                <div class="small fw-bold">Clinic Timings</div>
                                <div class="small text-secondary">Mon - Sat: 08:00 AM - 08:30 PM | Sun: 09:00 AM - 01:00 PM</div>
                            </div>
                        </div>
                        <div class="d-flex gap-3 align-items-start p-2 p-md-3 rounded-3 bg-light border">
                            <i class="bi bi-telephone-fill text-primary fs-5"></i>
                            <div>
                                <div class="small fw-bold">Reception &amp; Appointments</div>
                                <div class="small text-secondary">+91 80 4123 8900 · Emergency: +91 80 4123 9911</div>
                            </div>
                        </div>
                        <div class="d-flex gap-3 align-items-start p-2 p-md-3 rounded-3 bg-light border">
                            <i class="bi bi-geo-alt-fill text-primary fs-5"></i>
                            <div>
                                <div class="small fw-bold">Clinic Location</div>
                                <div class="small text-secondary">120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038</div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('appointments.create') }}" class="btn mc-btn-primary w-100 py-2">
                        Schedule Your Consultation <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us Section -->
<section class="mc-section-padding bg-white border-bottom">
    <div class="container">
        <div class="text-center mx-auto mb-3 mb-md-4" style="max-width: 680px;">
            <span class="text-primary fw-bold text-uppercase small">Why Choose Us</span>
            <h2 class="h3 mt-1 mb-1">Patient-Centered Care Built on Clinical Integrity</h2>
            <p class="small text-muted mb-0">We combine attentive physicians, hygienic infrastructure, and transparent communication so every visit feels calm and reassuring.</p>
        </div>
        <div class="row g-3">
            <div class="col-md-6 col-lg-3">
                <div class="mc-card p-3 p-md-4 h-100">
                    <div class="mc-icon-box mb-2"><i class="bi bi-award"></i></div>
                    <h6 class="fw-bold mb-1">Experienced Specialists</h6>
                    <p class="small text-muted mb-0">Qualified physicians across key specialties offering evidence-based diagnosis and clear guidance.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mc-card p-3 p-md-4 h-100">
                    <div class="mc-icon-box mb-2"><i class="bi bi-activity"></i></div>
                    <h6 class="fw-bold mb-1">Modern Diagnostics</h6>
                    <p class="small text-muted mb-0">Well-equipped consultation suites, in-clinic ECG screening, and accurate diagnostic support.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mc-card p-3 p-md-4 h-100">
                    <div class="mc-icon-box mb-2"><i class="bi bi-calendar2-check"></i></div>
                    <h6 class="fw-bold mb-1">Easy Appointments</h6>
                    <p class="small text-muted mb-0">Quick online appointment requests with prompt confirmation and minimal clinic waiting times.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mc-card p-3 p-md-4 h-100">
                    <div class="mc-icon-box mb-2"><i class="bi bi-shield-check"></i></div>
                    <h6 class="fw-bold mb-1">Safe &amp; Hygienic Care</h6>
                    <p class="small text-muted mb-0">Strict clinical sanitation protocols and accessible, senior-friendly patient spaces.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Clinical Departments (Database Records) -->
@if($departments->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Departments</span>
                <h2 class="h3 mt-1 mb-1">Clinical Departments</h2>
                <p class="small text-muted mb-0">Organized multi-specialty departments working together for accurate diagnosis and coordinated care.</p>
            </div>
            <a href="{{ route('departments.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Departments <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($departments as $dept)
                <div class="col-md-6 col-lg-4">
                    <div class="mc-card mc-card-hover p-3 p-md-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="mc-icon-box"><i class="bi {{ $dept->icon ?: 'bi-hospital' }}"></i></div>
                            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill">{{ $dept->doctors_count }} {{ Str::plural('Doctor', $dept->doctors_count) }}</span>
                        </div>
                        <h5 class="mb-1">{{ $dept->name }}</h5>
                        <p class="small text-muted mb-3 flex-grow-1">{{ Str::limit($dept->description, 120) }}</p>
                        <a href="{{ route('departments.show', $dept->slug) }}" class="small fw-semibold text-primary text-decoration-none">
                            Explore Department <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Medical Services (Database Records) -->
@if($services->isNotEmpty())
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Medical Services</span>
                <h2 class="h3 mt-1 mb-1">Medical Services &amp; Treatments</h2>
                <p class="small text-muted mb-0">Comprehensive outpatient consultations, preventive health checkups, and modern clinical treatments.</p>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                View All Services <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($services as $service)
                <div class="col-md-6 col-lg-4">
                    <x-service-card :service="$service" />
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Doctors (Database Records — Clean Photo, No Fee/Experience on Home Page) -->
@if($doctors->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Medical Team</span>
                <h2 class="h3 mt-1 mb-1">Our Experienced Doctors</h2>
                <p class="small text-muted mb-0">Board-certified physicians committed to ethical medical guidance and personalized treatment.</p>
            </div>
            <a href="{{ route('doctors.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Doctors <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($doctors as $doctor)
                <div class="col-md-6 col-lg-3">
                    <x-doctor-card :doctor="$doctor" :show-details="false" />
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Facilities (Database Records) -->
@if($facilities->isNotEmpty())
<section class="mc-section-padding bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Infrastructure</span>
                <h2 class="h3 mt-1 mb-1">Modern Clinic Facilities</h2>
                <p class="small text-muted mb-0">Clean, comfortable consultation suites and diagnostic infrastructure built around patient safety.</p>
            </div>
            <a href="{{ route('facilities.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Facilities <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($facilities as $facility)
                <div class="col-md-6 col-lg-3">
                    <div class="mc-card mc-card-hover h-100 overflow-hidden d-flex flex-column">
                        @if($facility->image)
                            <img src="{{ $facility->image_url }}" alt="{{ $facility->title }}" loading="lazy" style="width: 100%; height: 150px; object-fit: cover;">
                        @endif
                        <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                            <div class="mc-icon-box mb-2"><i class="bi {{ $facility->icon ?: 'bi-building-check' }}"></i></div>
                            <h6 class="fw-bold mb-1">{{ $facility->title }}</h6>
                            <p class="small text-muted mb-0 flex-grow-1">{{ $facility->short_description }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Gallery Preview (Database Records) -->
@if($galleryItems->isNotEmpty())
<section class="mc-section-padding">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Photo Tour</span>
                <h2 class="h3 mt-1 mb-0">Inside Our Clinic</h2>
            </div>
            <a href="{{ route('gallery.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                Open Gallery <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($galleryItems as $item)
                <div class="col-6 col-md-4">
                    <a href="{{ route('gallery.index') }}" class="mc-card mc-card-hover d-block overflow-hidden text-decoration-none">
                        <img src="{{ $item->image_url }}" alt="{{ $item->alt_text ?: $item->title }}" loading="lazy" style="width: 100%; height: 190px; object-fit: cover;">
                        <div class="p-3">
                            <div class="fw-semibold small mc-text-heading text-truncate">{{ $item->title }}</div>
                            @if($item->category)
                                <div class="small text-muted">{{ $item->category }}</div>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Patient Testimonials (Database Records) -->
@if($testimonials->isNotEmpty())
<section class="mc-section-padding bg-white border-top">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="text-primary fw-bold text-uppercase small">Patient Stories</span>
                <h2 class="h3 mt-1 mb-0">What Our Patients Say</h2>
            </div>
            <a href="{{ route('testimonials.index') }}" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold">
                All Testimonials <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach($testimonials as $testimonial)
                <div class="col-md-6 col-lg-3">
                    <div class="mc-card p-3 p-md-4 h-100 d-flex flex-column">
                        <div class="text-warning small mb-2">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $testimonial->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>
                        <p class="small text-secondary flex-grow-1 mb-3">"{{ $testimonial->message }}"</p>
                        <div class="d-flex align-items-center gap-2 pt-2 border-top">
                            @if($testimonial->avatar_url)
                                <img src="{{ $testimonial->avatar_url }}" alt="{{ $testimonial->patient_name }}" class="rounded-circle border" style="width: 36px; height: 36px; object-fit: cover;">
                            @else
                                <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    {{ strtoupper(substr($testimonial->patient_name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <div class="fw-bold small text-truncate">{{ $testimonial->patient_name }}</div>
                                @if($testimonial->patient_title)
                                    <div class="small text-muted text-truncate">{{ $testimonial->patient_title }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Bottom Appointment CTA Banner -->
<section class="py-4">
    <div class="container">
        <div class="mc-cta-banner p-4 rounded-4 text-white d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h3 class="text-white mb-1">Need a Medical Consultation?</h3>
                <p class="small text-white text-opacity-75 mb-0">Submit an appointment request online and our clinic coordinator will confirm your visit promptly.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('appointments.create') }}" class="btn btn-light text-primary fw-bold px-4 py-2 rounded-3">
                    <i class="bi bi-calendar2-check me-2"></i>Request Appointment
                </a>
                <a href="{{ route('contact.index') }}" class="btn btn-outline-light fw-semibold px-4 py-2 rounded-3">
                    <i class="bi bi-telephone me-2"></i>Contact Clinic
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
