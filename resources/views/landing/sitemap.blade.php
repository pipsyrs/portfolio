{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $alternates)
@foreach ($alternates as $locale => $url)
    <url>
        <loc>{{ $url }}</loc>
@foreach ($alternates as $code => $href)
        <xhtml:link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}"/>
@endforeach
    </url>
@endforeach
@endforeach
</urlset>
