{{-- Plain-text email: no HTML is read here, so escaping would only turn quotes into codes like &#039;. --}}
Choose a new password

Someone asked to reset the password for your {!! $siteName !!} dashboard. Open this link to choose a new one:

{!! $resetUrl !!}

The link works once and stops working after {!! $minutesValid !!} minutes.
If you didn't ask for this, you can ignore this email. Your password stays the same.

{!! $siteName !!}
