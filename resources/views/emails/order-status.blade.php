<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 640px; margin: 0 auto; padding: 24px;">
    <h2 style="color: #0b63ce; margin-bottom: 8px;">{{ config('app.name') }}</h2>
    <p>Dear {{ $order->shipping_name }},</p>
    <p>{{ $summaryMessage }}</p>

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; background: #f8fafc; border: 1px solid #e2e8f0;">
        <tr><td style="padding: 8px 12px; font-weight: bold;">Order #</td><td style="padding: 8px 12px;">{{ $order->order_number }}</td></tr>
        <tr><td style="padding: 8px 12px; font-weight: bold;">Order Status</td><td style="padding: 8px 12px;">{{ $order->status->label() }}</td></tr>
        <tr><td style="padding: 8px 12px; font-weight: bold;">Payment</td><td style="padding: 8px 12px;">{{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</td></tr>
        @if($order->requires_prescription)
            <tr><td style="padding: 8px 12px; font-weight: bold;">Prescription Status</td><td style="padding: 8px 12px;">{{ $order->prescription_status->label() }}</td></tr>
        @endif
        <tr><td style="padding: 8px 12px; font-weight: bold;">Total Amount</td><td style="padding: 8px 12px;">INR {{ number_format((float) $order->total_amount, 2) }}</td></tr>
    </table>

    @if($order->prescription_notes)
        <p><strong>Pharmacist Note:</strong> {{ $order->prescription_notes }}</p>
    @endif

    <p style="font-size: 13px; color: #64748b;">You can view full order details and print your invoice anytime from your Patient Dashboard.</p>
</body>
</html>
