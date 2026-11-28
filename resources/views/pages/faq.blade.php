@extends('layouts.app')

@section('title', 'FAQ - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic'))

@section('content')
<x-page-header
    title="Frequently Asked Questions"
    subtitle="Answers to common questions about appointments, pharmacy orders, prescriptions, and payments."
    :breadcrumbs="['FAQ' => null]"
/>

<section class="mc-section-padding">
    <div class="container" style="max-width: 880px;">
        @php
            $faqs = [
                ['q' => 'How do I book an appointment with a specialist?', 'a' => 'Visit our Book Appointment page, choose your doctor or specialization, pick a date, and select an available green time slot. You will immediately receive an appointment reference number.'],
                ['q' => 'How do you prevent double-booking?', 'a' => 'Our scheduling engine checks live slot availability and enforces atomic database locks so two patients can never reserve the same doctor at the same date and time.'],
                ['q' => 'How do prescription-only (Rx) pharmacy orders work?', 'a' => 'Products marked "Rx Required" require you to upload a clear PDF or image of a valid physician prescription along with the prescriber reference during checkout. Our licensed pharmacist team verifies the prescription before dispatch.'],
                ['q' => 'What payment methods are accepted?', 'a' => 'We support secure online payments via Razorpay (UPI, Netbanking, Cards in test/live gateway mode) as well as Cash on Delivery for eligible orders. We never store raw card details on our servers.'],
                ['q' => 'Can I cancel or view my upcoming appointments?', 'a' => 'Yes. Log in to your Patient Dashboard and navigate to My Appointments to track status updates or cancel pending/confirmed visits.'],
            ];
        @endphp

        <div class="accordion mc-card overflow-hidden" id="faqAccordion">
            @foreach($faqs as $idx => $faq)
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button {{ $idx > 0 ? 'collapsed' : '' }} fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $idx }}">
                            {{ $faq['q'] }}
                        </button>
                    </h2>
                    <div id="faq{{ $idx }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
