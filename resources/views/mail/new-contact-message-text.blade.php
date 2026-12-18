{{-- Plain-text email: no HTML is read here, so escaping would only turn quotes into codes like &#039;. --}}
New message from {!! $contactMessage->name !!}

From: {!! $contactMessage->name !!} <{!! $contactMessage->email !!}>
@if ($contactMessage->subject)
Subject: {!! $contactMessage->subject !!}
@endif

{!! $contactMessage->body !!}

Reply to this email to answer {!! $contactMessage->name !!}. The message is also in your dashboard inbox.

{!! $siteName !!}
