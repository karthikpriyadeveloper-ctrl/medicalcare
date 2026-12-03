@extends('layouts.app')

@section('title', $clinicSettings['seo_privacy_title'] ?? ('Privacy Policy - ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic')))
@section('meta_description', $clinicSettings['seo_privacy_description'] ?? ($clinicSettings['seo_default_description'] ?? ''))

@section('content')
<x-page-header
    title="Privacy Policy"
    :subtitle="'How ' . ($clinicSettings['clinic_name'] ?? 'Medicare Clinic') . ' collects, uses, and protects your information.'"
    :breadcrumbs="['Privacy Policy' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="mc-card p-4 p-md-5">
                    @php
                        $rawContent = (string) ($clinicSettings['privacy_policy_content'] ?? '');
                        $blocks = preg_split("/\r?\n\r?\n/", trim($rawContent)) ?: [];
                    @endphp

                    @foreach($blocks as $block)
                        @php($trimmed = trim($block))
                        @if(str_starts_with($trimmed, '## '))
                            @php($lines = preg_split("/\r?\n/", $trimmed))
                            <h4 class="mt-4 mb-2">{{ trim(substr((string) ($lines[0] ?? ''), 3)) }}</h4>
                            @if(count($lines) > 1)
                                <p class="text-secondary">{{ implode(' ', array_slice($lines, 1)) }}</p>
                            @endif
                        @elseif($trimmed !== '')
                            <p class="text-secondary">{!! nl2br(e($trimmed)) !!}</p>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
