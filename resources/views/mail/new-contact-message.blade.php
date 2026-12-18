@extends('mail.layout')

@section('content')
    <p style="margin:0 0 16px;font-size:18px;color:#ffffff;">New message from {{ $contactMessage->name }}</p>

    <p style="margin:0 0 4px;"><strong>From:</strong> {{ $contactMessage->name }} &lt;{{ $contactMessage->email }}&gt;</p>
    @if ($contactMessage->subject)
        <p style="margin:0 0 4px;"><strong>Subject:</strong> {{ $contactMessage->subject }}</p>
    @endif

    {{-- pre-wrap keeps the visitor's line breaks while the text stays escaped. --}}
    <div style="margin:16px 0;padding:16px;background:#0b0f17;border-left:2px solid #5ee1f2;white-space:pre-wrap;">{{ $contactMessage->body }}</div>

    <p style="margin:0;color:#8b95a7;font-size:13px;">Reply to this email to answer {{ $contactMessage->name }}. The message is also in your dashboard inbox.</p>
@endsection
