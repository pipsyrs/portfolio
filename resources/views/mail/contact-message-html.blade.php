{{--
    Contact form mail in the landing page's dark theme. Email clients ignore <style> blocks,
    CSS variables and flex/grid, so layout is tables and every style is inline.
    Every visitor value is escaped ({{ }}).
--}}
@php
    $font = "Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
    $mono = "ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace";
    $initial = Str::upper(Str::substr($senderName, 0, 1)) ?: '?';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="supported-color-schemes" content="dark">
    <title>{{ $topic ?: __('mail.contact.subject', ['name' => $senderName]) }}</title>
</head>
<body style="margin:0; padding:0; background-color:#06080d; color:#e8eaf0; -webkit-text-size-adjust:100%;">
    {{-- Inbox preview line. --}}
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; mso-hide:all;">{{ Str::limit(preg_replace('/\s+/', ' ', $body), 140) }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#06080d;">
        <tr>
            <td align="center" style="padding:40px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">

                    {{-- Brand --}}
                    <tr>
                        <td style="padding:0 4px 24px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="36" height="36" align="center" valign="middle" style="width:36px; height:36px; border-radius:10px; border:1px solid #252b36; background-color:#0b0f17; font-family:{{ $mono }}; font-size:14px; font-weight:700; color:{{ $accent }};">{{ Str::upper(Str::substr($siteName, 0, 1)) }}</td>
                                    <td style="padding-left:12px; font-family:{{ $font }}; font-size:15px; font-weight:600; color:#e8eaf0;">
                                        <a href="{{ $siteUrl }}" style="color:#e8eaf0; text-decoration:none;">{{ $siteName }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Card --}}
                    <tr>
                        <td style="border:1px solid #1a1f2a; border-radius:20px; background-color:#0b0f17; overflow:hidden;">
                            {{-- Brand line on top of the card. --}}
                            <div style="height:3px; line-height:3px; font-size:0; background-color:{{ $brand }}; background-image:linear-gradient(90deg, {{ $brand }}, {{ $accent }}, #67e8f9); border-radius:20px 20px 0 0;">&nbsp;</div>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="padding:32px 32px 8px;">
                                        <p style="margin:0; font-family:{{ $mono }}; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:{{ $accent }};">{{ __('mail.contact.eyebrow') }}</p>
                                        <h1 style="margin:14px 0 0; font-family:{{ $font }}; font-size:24px; line-height:1.25; font-weight:650; letter-spacing:-0.4px; color:#ffffff;">{{ $topic ?: __('mail.contact.no_subject') }}</h1>
                                    </td>
                                </tr>

                                {{-- Sender --}}
                                <tr>
                                    <td style="padding:20px 32px 0;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #1a1f2a; border-radius:14px; background-color:#0e131c;">
                                            <tr>
                                                <td width="44" valign="middle" style="padding:14px 0 14px 16px; width:44px;">
                                                    <div style="width:44px; height:44px; line-height:44px; border-radius:22px; background-color:{{ $brand }}; text-align:center; font-family:{{ $font }}; font-size:18px; font-weight:700; color:#ffffff;">{{ $initial }}</div>
                                                </td>
                                                <td valign="middle" style="padding:14px 16px;">
                                                    <p style="margin:0; font-family:{{ $mono }}; font-size:10px; letter-spacing:1.5px; text-transform:uppercase; color:#7d8597;">{{ __('mail.contact.from') }}</p>
                                                    <p style="margin:3px 0 0; font-family:{{ $font }}; font-size:16px; font-weight:600; color:#e8eaf0;">{{ $senderName }}</p>
                                                    <p style="margin:2px 0 0; font-family:{{ $font }}; font-size:14px; word-break:break-all;"><a href="mailto:{{ $senderEmail }}" style="color:{{ $accent }}; text-decoration:none;">{{ $senderEmail }}</a></p>
                                                    <p style="margin:6px 0 0; font-family:{{ $mono }}; font-size:11px; color:#7d8597;">{{ $sentAt }}</p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                {{-- Message --}}
                                <tr>
                                    <td style="padding:28px 32px 0;">
                                        <p style="margin:0 0 10px; font-family:{{ $mono }}; font-size:10px; letter-spacing:1.5px; text-transform:uppercase; color:#7d8597;">{{ __('mail.contact.message') }}</p>
                                        <div style="border-left:2px solid {{ $brand }}; padding:2px 0 2px 18px; font-family:{{ $font }}; font-size:15px; line-height:1.7; color:#c9ceda; word-break:break-word;">{!! nl2br(e($body), false) !!}</div>
                                    </td>
                                </tr>

                                {{-- Reply --}}
                                <tr>
                                    <td style="padding:32px 32px 36px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="border-radius:999px; background-color:#ffffff;">
                                                    <a href="{{ $replyUrl }}" style="display:inline-block; padding:13px 24px; font-family:{{ $font }}; font-size:14px; font-weight:600; color:#06080d; text-decoration:none; border-radius:999px;">{{ __('mail.contact.reply', ['name' => $senderName]) }} &rarr;</a>
                                                </td>
                                            </tr>
                                        </table>
                                        <p style="margin:14px 0 0; font-family:{{ $font }}; font-size:13px; line-height:1.6; color:#7d8597;">{{ __('mail.contact.reply_hint', ['email' => $senderEmail]) }}</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="padding:24px 16px 0; font-family:{{ $font }}; font-size:12px; line-height:1.6; color:#626b7e;">
                            {{ __('mail.contact.footer', ['site' => $siteName]) }}<br>
                            <a href="{{ $siteUrl }}" style="color:#7d8597; text-decoration:underline;">{{ preg_replace('#^https?://#', '', $siteUrl) }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
