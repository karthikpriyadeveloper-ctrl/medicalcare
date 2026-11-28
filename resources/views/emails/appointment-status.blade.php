<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $isNewBooking ? 'Appointment Confirmation' : 'Appointment Update' }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 620px; margin: 0 auto; padding: 24px;">
    <h2 style="color: #0b63ce; margin-bottom: 8px;">{{ config('app.name') }}</h2>
    <p>Dear {{ $appointment->patient_name }},</p>

    @if($isNewBooking)
        <p>Your clinic appointment request has been recorded. Here are your appointment details:</p>
    @else
        <p>The status of your appointment <strong>{{ $appointment->appointment_number }}</strong> has been updated to <strong>{{ $appointment->status->label() }}</strong>.</p>
    @endif

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; background: #f8fafc; border: 1px solid #e2e8f0;">
        <tr><td style="padding: 8px 12px; font-weight: bold;">Reference #</td><td style="padding: 8px 12px;">{{ $appointment->appointment_number }}</td></tr>
        <tr><td style="padding: 8px 12px; font-weight: bold;">Doctor</td><td style="padding: 8px 12px;">{{ $appointment->doctor?->name }} ({{ $appointment->specialization }})</td></tr>
        <tr><td style="padding: 8px 12px; font-weight: bold;">Date &amp; Time</td><td style="padding: 8px 12px;">{{ $appointment->appointment_date->format('D, d M Y') }} at {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</td></tr>
        <tr><td style="padding: 8px 12px; font-weight: bold;">Status</td><td style="padding: 8px 12px;">{{ $appointment->status->label() }}</td></tr>
        <tr><td style="padding: 8px 12px; font-weight: bold;">Consultation Fee</td><td style="padding: 8px 12px;">INR {{ number_format((float) $appointment->consultation_fee, 2) }}</td></tr>
    </table>

    @if($appointment->notes)
        <p><strong>Clinic Note:</strong> {{ $appointment->notes }}</p>
    @endif

    <p style="font-size: 13px; color: #64748b;">Please arrive 10 minutes before your scheduled slot. Thank you for choosing {{ config('app.name') }}.</p>
</body>
</html>
