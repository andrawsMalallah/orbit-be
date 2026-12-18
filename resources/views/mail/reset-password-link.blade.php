@extends('mail.layout')

@section('content')
    <p style="margin:0 0 16px;font-size:18px;color:#ffffff;">Choose a new password</p>

    <p style="margin:0 0 24px;">Someone asked to reset the password for your {{ $siteName }} dashboard. Use the button below to choose a new one.</p>

    <p style="margin:0 0 24px;">
        <a href="{{ $resetUrl }}" style="display:inline-block;padding:12px 24px;background:#5ee1f2;color:#0b0f17;font-weight:bold;text-decoration:none;">Choose a new password</a>
    </p>

    <p style="margin:0 0 8px;color:#8b95a7;font-size:13px;">The link works once and stops working after {{ $minutesValid }} minutes.</p>
    <p style="margin:0 0 8px;color:#8b95a7;font-size:13px;">If you didn't ask for this, you can ignore this email. Your password stays the same.</p>
    <p style="margin:0;color:#8b95a7;font-size:12px;word-break:break-all;">If the button doesn't work, open this address: {{ $resetUrl }}</p>
@endsection
