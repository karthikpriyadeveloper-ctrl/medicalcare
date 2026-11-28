<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Reply from {{ config('app.name') }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 620px; margin: 0 auto; padding: 24px;">
    <h2 style="color: #0b63ce; margin-bottom: 8px;">{{ config('app.name') }}</h2>
    <p>Dear {{ $contactMessage->name }},</p>
    <p>Thank you for contacting us regarding <strong>{{ $contactMessage->subject }}</strong>. Here is our response:</p>
    <div style="background: #f8fafc; border-left: 4px solid #0b63ce; padding: 14px 16px; margin: 16px 0;">
        {{ $contactMessage->admin_reply }}
    </div>
    <p style="font-size: 13px; color: #64748b;">Warm regards,<br>{{ config('app.name') }} Support Team</p>
</body>
</html>
