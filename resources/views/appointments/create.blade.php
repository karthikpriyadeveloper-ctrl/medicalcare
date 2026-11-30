@extends('layouts.app')

@section('title', 'Book Appointment - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Book a Clinic Appointment"
    subtitle="Choose your specialist, date, and live available time slot with instant conflict protection."
    :breadcrumbs="['Book Appointment' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="mc-card p-4 p-md-5">
                    <h4 class="mb-1">Appointment Booking Form</h4>
                    <p class="small text-muted mb-4">All booked slots are locked in real time to prevent double-booking.</p>

                    @if($doctors->isEmpty())
                        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                            <span><i class="bi bi-exclamation-triangle me-2"></i>No active doctors are available for booking yet. Please check back soon or contact the clinic desk.</span>
                            @if(auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin())
                                <a href="{{ route('admin.doctors.create') }}" class="btn btn-sm btn-warning">Add Doctor in Admin</a>
                            @endif
                        </div>
                    @endif

                    <form action="{{ route('appointments.store') }}" method="POST" id="appointment_booking_form">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Select Treatment / Service</label>
                                <select name="service_id" id="booking_service_id" class="form-select @error('service_id') is-invalid @enderror">
                                    <option value="">-- Optional: Choose Clinic Treatment --</option>
                                    @foreach($services as $service)
                                        <option value="{{ $service->id }}"
                                                data-department="{{ $service->department }}"
                                                @selected(old('service_id', $selectedServiceId) == $service->id)>
                                            {{ $service->title }} {{ $service->price ? '(₹' . number_format((float) $service->price, 0) . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('service_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Select Doctor <span class="text-danger">*</span></label>
                                <select name="doctor_id" id="booking_doctor_id" class="form-select @error('doctor_id') is-invalid @enderror" required>
                                    <option value="">-- Choose Doctor --</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}"
                                                data-specialization="{{ $doc->specialization }}"
                                                @selected(old('doctor_id', $selectedDoctorId) == $doc->id)>
                                            {{ $doc->name }} ({{ $doc->specialization }} - ₹{{ number_format((float) $doc->consultation_fee, 0) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('doctor_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Medical Specialization <span class="text-danger">*</span></label>
                                <select name="specialization" id="booking_specialization" class="form-select @error('specialization') is-invalid @enderror" required>
                                    <option value="">-- Choose Specialization --</option>
                                    @foreach($specializations as $spec)
                                        <option value="{{ $spec }}" @selected(old('specialization', $selectedSpecialization) === $spec)>{{ $spec }}</option>
                                    @endforeach
                                </select>
                                @error('specialization') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Appointment Date <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="appointment_date"
                                       id="booking_date"
                                       min="{{ now()->toDateString() }}"
                                       value="{{ old('appointment_date', preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('date')) ? request('date') : now()->addDay()->toDateString()) }}"
                                       class="form-control @error('appointment_date') is-invalid @enderror"
                                       required>
                                @error('appointment_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Available Time Slots <span class="text-danger">*</span></label>
                                <input type="hidden" name="appointment_time" id="booking_time" value="{{ old('appointment_time') }}">
                                <div id="slots_container" data-url="{{ route('appointments.slots') }}" class="border rounded-3 p-3 bg-light">
                                    <div class="text-muted small">Select a doctor and date to load live available time slots.</div>
                                </div>
                                @error('appointment_time')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <hr class="my-3">
                            <h5 class="mb-0">Patient Details</h5>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Patient Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="patient_name" value="{{ old('patient_name', auth()->user()?->name) }}" class="form-control @error('patient_name') is-invalid @enderror" required>
                                @error('patient_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="patient_email" value="{{ old('patient_email', auth()->user()?->email) }}" class="form-control @error('patient_email') is-invalid @enderror" required>
                                @error('patient_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="patient_phone" value="{{ old('patient_phone', auth()->user()?->phone) }}" class="form-control @error('patient_phone') is-invalid @enderror" required>
                                @error('patient_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Age</label>
                                <input type="number" name="patient_age" min="0" max="120" value="{{ old('patient_age', auth()->user()?->date_of_birth?->age) }}" class="form-control @error('patient_age') is-invalid @enderror">
                                @error('patient_age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Gender</label>
                                <select name="patient_gender" class="form-select @error('patient_gender') is-invalid @enderror">
                                    <option value="">Select</option>
                                    @foreach(['Male', 'Female', 'Other'] as $g)
                                        <option value="{{ $g }}" @selected(old('patient_gender', auth()->user()?->gender) === $g)>{{ $g }}</option>
                                    @endforeach
                                </select>
                                @error('patient_gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Symptoms / Reason for Visit <span class="text-danger">*</span></label>
                                <textarea name="symptoms" rows="4" class="form-control @error('symptoms') is-invalid @enderror" placeholder="Briefly describe your symptoms, duration, or checkup purpose..." required>{{ old('symptoms') }}</textarea>
                                @error('symptoms') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12 mt-3">
                                <button type="submit" class="btn mc-btn-primary btn-lg px-5">
                                    <i class="bi bi-check2-circle me-2"></i>Confirm Appointment
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="mc-card p-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Booking Guidelines</h5>
                    <ul class="small text-secondary d-grid gap-2 mb-0 ps-3">
                        <li>Select a doctor to automatically view their active schedule slots.</li>
                        <li>Greyed-out slots are already reserved by another patient and cannot be double-booked.</li>
                        <li>Please arrive at the clinic reception 10 minutes before your slot time.</li>
                        <li>Consultation fees are payable at the clinic desk upon check-in.</li>
                    </ul>
                </div>

                <div class="mc-card p-4 bg-primary text-white">
                    <h5 class="text-white mb-2">Emergency Care?</h5>
                    <p class="small text-white text-opacity-75 mb-3">For urgent medical attention, please call our 24/7 emergency desk directly.</p>
                    <div class="fs-5 fw-bold"><i class="bi bi-telephone-fill me-2"></i>{{ $clinicSettings['emergency_phone'] ?? '+91 80 4123 9911' }}</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
