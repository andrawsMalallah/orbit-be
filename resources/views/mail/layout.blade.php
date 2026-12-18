{{-- Shared frame for the site's emails. Email apps ignore style sheets, so styles are written on each element. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $siteName }}</title>
</head>
<body style="margin:0;padding:24px 12px;background:#0b0f17;font-family:Arial,Helvetica,sans-serif;color:#d7dde8;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#111827;border:1px solid #1f3b4d;">
                    <tr>
                        <td style="padding:16px 24px;border-bottom:1px solid #1f3b4d;font-family:'Courier New',monospace;font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#5ee1f2;">
                            {{ $siteName }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;font-size:15px;line-height:1.6;">
                            @yield('content')
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
