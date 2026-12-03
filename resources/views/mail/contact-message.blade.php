{{-- Plain-text mail: values are printed raw on purpose (no HTML is rendered). --}}
New message from the contact form on {!! $siteName !!}.

Name:    {!! $senderName !!}
Email:   {!! $senderEmail !!}
Subject: {!! $topic ?: '—' !!}

{!! $body !!}

—
Reply to this email to answer {!! $senderName !!} directly.
