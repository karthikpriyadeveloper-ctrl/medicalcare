@extends('layouts.app')

@section('title', 'Privacy Policy - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Privacy Policy"
    subtitle="How we safeguard your personal, clinical, and prescription information."
    :breadcrumbs="['Privacy Policy' => null]"
/>

<section class="mc-section-padding">
    <div class="container" style="max-width: 900px;">
        <div class="mc-card p-4 p-md-5">
            <h4>1. Information We Collect</h4>
            <p class="text-secondary">We collect only the information necessary to provide clinical consultations and fulfill medical product orders: your name, contact details, delivery addresses, appointment symptoms, and uploaded prescriptions where legally required.</p>

            <h4 class="mt-4">2. Protection of Medical & Prescription Data</h4>
            <p class="text-secondary">Uploaded prescription files are stored in private non-public storage and are accessible strictly to the authenticated patient who submitted them and authorized clinic administrators/pharmacists. We never expose patient appointment or prescription records to unauthorized users.</p>

            <h4 class="mt-4">3. Payment Security</h4>
            <p class="text-secondary">Online payments are processed through Razorpay's encrypted checkout gateway. Medicare Clinic never collects, processes, or stores credit/debit card numbers or CVV codes in our database.</p>

            <h4 class="mt-4">4. Contact Privacy Inquiries</h4>
            <p class="text-secondary mb-0">For data access or deletion requests, please reach us at {{ $clinicSettings['clinic_email'] ?? 'care@medicareclinic.com' }}.</p>
        </div>
    </div>
</section>
@endsection
