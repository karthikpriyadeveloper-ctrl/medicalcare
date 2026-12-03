@extends('layouts.app')

@section('title', 'Privacy Policy - Medicare Clinic')
@section('meta_description', 'Read the Medicare Clinic Privacy Policy covering how patient appointment requests and contact inquiry details are collected, protected, and used.')

@section('content')
<x-page-header
    title="Privacy Policy"
    subtitle="How Medicare Clinic collects, uses, and protects your personal information."
    :breadcrumbs="['Privacy Policy' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="mc-card p-4 p-md-5">
                    <h4 class="mb-2">1. Information We Collect</h4>
                    <p class="text-secondary">
                        When you submit an appointment request or contact inquiry through the Medicare Clinic website, we collect the contact details you provide—such as your full name, phone number, email address, preferred doctor, preferred appointment date and time, and any brief health notes you choose to share.
                    </p>

                    <h4 class="mt-4 mb-2">2. How We Use Your Information</h4>
                    <p class="text-secondary">
                        Your submitted details are used strictly to schedule and confirm clinic consultations, respond to your inquiries, and coordinate patient care. Medicare Clinic never sells, rents, or trades your personal information to third-party marketers.
                    </p>

                    <h4 class="mt-4 mb-2">3. Data Protection &amp; Access</h4>
                    <p class="text-secondary">
                        All appointment requests and contact messages submitted on this website are transmitted over encrypted connections and are accessible only to authorized clinic administration for scheduling and patient support purposes.
                    </p>

                    <h4 class="mt-4 mb-2">4. Retention &amp; Updates</h4>
                    <p class="text-secondary">
                        We retain appointment request records and inquiry logs only for as long as necessary to provide clinical coordination and meet applicable healthcare administration standards.
                    </p>

                    <h4 class="mt-4 mb-2">5. Contact Regarding Privacy</h4>
                    <p class="text-secondary mb-0">
                        If you have questions about how your information is handled or would like to request a correction or removal of an online inquiry, please contact us at <a href="mailto:care@medicareclinic.com">care@medicareclinic.com</a> or call +91 80 4123 8900.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
