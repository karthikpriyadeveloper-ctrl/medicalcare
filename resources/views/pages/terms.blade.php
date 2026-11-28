@extends('layouts.app')

@section('title', 'Terms & Conditions - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Terms & Conditions"
    subtitle="Guidelines governing clinic appointments, online pharmacy orders, and prescription verification."
    :breadcrumbs="['Terms & Conditions' => null]"
/>

<section class="mc-section-padding">
    <div class="container" style="max-width: 900px;">
        <div class="mc-card p-4 p-md-5">
            <h4>1. Clinical Appointments</h4>
            <p class="text-secondary">Appointment bookings are subject to doctor schedule availability. Patients are encouraged to arrive 10 minutes prior to their confirmed slot or cancel in advance through the Patient Dashboard if unable to attend.</p>

            <h4 class="mt-4">2. Prescription-Only Products</h4>
            <p class="text-secondary">Restricted pharmaceuticals marked as prescription-required cannot be dispatched without a valid, legible prescription uploaded at checkout and verified by our pharmacy staff. Orders with invalid or rejected prescriptions will be held or cancelled.</p>

            <h4 class="mt-4">3. Pricing, Stock & Fulfillment</h4>
            <p class="text-secondary">All product prices and consultation fees are displayed in Indian Rupees (INR). Inventory is reserved upon order confirmation. In the event of unforeseen stock unavailability, any prepaid amount will be refunded in full.</p>

            <h4 class="mt-4">4. Medical Disclaimer</h4>
            <p class="text-secondary mb-0">Website information is for general educational and scheduling purposes and does not replace emergency medical care. In a life-threatening emergency, please call {{ $clinicSettings['emergency_phone'] ?? '+91 80 4123 9911' }} or visit the nearest emergency department immediately.</p>
        </div>
    </div>
</section>
@endsection
