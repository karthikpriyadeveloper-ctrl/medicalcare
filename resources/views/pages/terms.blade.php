@extends('layouts.app')

@section('title', 'Terms and Conditions - Medicare Clinic')
@section('meta_description', 'Review the Medicare Clinic website Terms and Conditions governing online appointment requests, medical disclaimers, and clinic consultation guidelines.')

@section('content')
<x-page-header
    title="Terms and Conditions"
    subtitle="Guidelines for using the Medicare Clinic website and submitting online appointment requests."
    :breadcrumbs="['Terms and Conditions' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="mc-card p-4 p-md-5">
                    <h4 class="mb-2">1. General Informational Purpose</h4>
                    <p class="text-secondary">
                        Information published on the Medicare Clinic website—including doctor profiles, departments, specializations, services, and facilities—is provided for general informational purposes only and does not constitute medical advice or replace an in-person clinical evaluation.
                    </p>

                    <h4 class="mt-4 mb-2">2. Online Appointment Requests</h4>
                    <p class="text-secondary">
                        Submitting an online appointment request indicates your preferred doctor, date, and timing and is subject to confirmation by Medicare Clinic reception. For urgent or life-threatening medical emergencies, please call our emergency helpline (+91 80 4123 9911) or visit the nearest emergency center immediately.
                    </p>

                    <h4 class="mt-4 mb-2">3. Consultation Schedules &amp; Fees</h4>
                    <p class="text-secondary">
                        Doctor availability, consultation hours, and indicative service fees listed on the website may be updated periodically. Final consultation timing and applicable charges are confirmed at the clinic reception desk.
                    </p>

                    <h4 class="mt-4 mb-2">4. Website Conduct &amp; Intellectual Property</h4>
                    <p class="text-secondary mb-0">
                        All branding, text, layouts, and photography on this website belong to Medicare Clinic and may not be copied or redistributed without prior written permission. Visitors agree to submit accurate contact information when using our appointment and inquiry forms.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
