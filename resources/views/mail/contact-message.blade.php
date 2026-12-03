{{-- Plain-text part: values are printed raw on purpose (no HTML is rendered). --}}
{!! __('mail.contact.eyebrow') !!} — {!! $siteName !!}

{!! __('mail.contact.from') !!}: {!! $senderName !!} <{!! $senderEmail !!}>
{!! $topic ?: __('mail.contact.no_subject') !!}
{!! $sentAt !!}

{!! __('mail.contact.message') !!}:
{!! $body !!}

—
{!! __('mail.contact.reply_hint', ['email' => $senderEmail]) !!}
{!! __('mail.contact.footer', ['site' => $siteName]) !!} {!! $siteUrl !!}
