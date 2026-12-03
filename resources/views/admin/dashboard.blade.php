@extends('layouts.admin')

@section('title', 'Dashboard - Admin Panel')
@section('page-title', 'Dashboard Overview')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="mc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold">Appointment Requests</div>
                    <div class="fs-3 fw-extrabold mc-stat-value mt-1">{{ $stats['total_appointments'] }}</div>
                    <div class="small text-warning fw-semibold mt-1">{{ $stats['pending_appointments'] }} pending review</div>
                </div>
                <div class="mc-icon-box"><i class="bi bi-calendar2-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="mc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold">Active Doctors</div>
                    <div class="fs-3 fw-extrabold mc-stat-value mt-1">{{ $stats['active_doctors'] }}</div>
                    <div class="small text-muted mt-1">{{ $stats['total_doctors'] }} total profiles</div>
                </div>
                <div class="mc-icon-box"><i class="bi bi-person-badge"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="mc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold">Services &amp; Facilities</div>
                    <div class="fs-3 fw-extrabold mc-stat-value mt-1">{{ $stats['active_services'] + $stats['active_facilities'] }}</div>
                    <div class="small text-muted mt-1">{{ $stats['active_services'] }} services · {{ $stats['active_facilities'] }} facilities</div>
                </div>
                <div class="mc-icon-box"><i class="bi bi-heart-pulse"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="mc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-semibold">Contact Inquiries</div>
                    <div class="fs-3 fw-extrabold mc-stat-value mt-1">{{ $stats['unread_messages'] }}</div>
                    <div class="small text-muted mt-1">Unread messages</div>
                </div>
                <div class="mc-icon-box"><i class="bi bi-envelope"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Content Summary Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.departments.index') }}" class="mc-card mc-card-hover p-3 d-flex align-items-center justify-content-between text-decoration-none">
            <div>
                <div class="small text-muted">Departments</div>
                <div class="fs-5 fw-bold mc-text-heading">{{ $stats['active_departments'] }}</div>
            </div>
            <i class="bi bi-diagram-3 fs-4 text-primary"></i>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.specializations.index') }}" class="mc-card mc-card-hover p-3 d-flex align-items-center justify-content-between text-decoration-none">
            <div>
                <div class="small text-muted">Specializations</div>
                <div class="fs-5 fw-bold mc-text-heading">{{ $stats['active_specializations'] }}</div>
            </div>
            <i class="bi bi-bookmark-star fs-4 text-primary"></i>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.gallery.index') }}" class="mc-card mc-card-hover p-3 d-flex align-items-center justify-content-between text-decoration-none">
            <div>
                <div class="small text-muted">Gallery Photos</div>
                <div class="fs-5 fw-bold mc-text-heading">{{ $stats['active_gallery'] }}</div>
            </div>
            <i class="bi bi-images fs-4 text-primary"></i>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('admin.testimonials.index') }}" class="mc-card mc-card-hover p-3 d-flex align-items-center justify-content-between text-decoration-none">
            <div>
                <div class="small text-muted">Testimonials</div>
                <div class="fs-5 fw-bold mc-text-heading">{{ $stats['active_testimonials'] }}</div>
            </div>
            <i class="bi bi-chat-quote fs-4 text-primary"></i>
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Appointment Requests -->
    <div class="col-lg-8">
        <div class="mc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Appointment Requests</h5>
                <a href="{{ route('admin.appointments.index') }}" class="btn btn-sm btn-outline-primary rounded-3">Manage All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Ref</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Preferred Date &amp; Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAppointments as $appointment)
                            <tr>
                                <td class="fw-semibold text-primary">{{ $appointment->appointment_number }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $appointment->patient_name }}</div>
                                    <div class="text-muted">{{ $appointment->patient_phone }}</div>
                                </td>
                                <td>{{ $appointment->doctor?->name ?? 'Clinic Doctor' }}</td>
                                <td>
                                    {{ $appointment->appointment_date?->format('d M Y') }}<br>
                                    <span class="text-muted">{{ $appointment->display_time }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $appointment->status->badgeClass() }} rounded-pill">
                                        {{ $appointment->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No appointment requests received yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quick Management & Recent Inquiries -->
    <div class="col-lg-4">
        <div class="mc-card p-4 mb-4">
            <h5 class="mb-3">Quick Website Actions</h5>
            <div class="d-grid gap-2">
                <a href="{{ route('admin.homepage.edit') }}" class="btn btn-outline-primary btn-sm text-start rounded-3">
                    <i class="bi bi-house-gear me-2"></i>Edit Home Page Banner &amp; Sections
                </a>
                <a href="{{ route('admin.doctors.create') }}" class="btn btn-outline-primary btn-sm text-start rounded-3">
                    <i class="bi bi-person-plus me-2"></i>Add a New Doctor
                </a>
                <a href="{{ route('admin.services.create') }}" class="btn btn-outline-primary btn-sm text-start rounded-3">
                    <i class="bi bi-plus-circle me-2"></i>Add a Medical Service
                </a>
                <a href="{{ route('admin.facilities.create') }}" class="btn btn-outline-primary btn-sm text-start rounded-3">
                    <i class="bi bi-building-add me-2"></i>Add a Clinic Facility
                </a>
                <a href="{{ route('admin.seo.edit') }}" class="btn btn-outline-secondary btn-sm text-start rounded-3">
                    <i class="bi bi-search me-2"></i>Configure Page SEO Titles
                </a>
            </div>
        </div>

        <div class="mc-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold">Latest Contact Messages</h6>
                <a href="{{ route('admin.messages.index') }}" class="small text-decoration-none">View All</a>
            </div>
            <div class="d-grid gap-3">
                @forelse($recentMessages as $msg)
                    <div class="border-bottom pb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="small">{{ $msg->name }}</strong>
                            <span class="badge {{ $msg->status === 'unread' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-muted border' }} rounded-pill">{{ ucfirst($msg->status) }}</span>
                        </div>
                        <div class="small text-muted text-truncate">{{ $msg->subject }}</div>
                    </div>
                @empty
                    <p class="small text-muted mb-0">No contact inquiries yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
