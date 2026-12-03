@php
    $links = array_filter([
        'github' => ['GitHub', $profile['socials']['github'] ?? null],
        'linkedin' => ['LinkedIn', $profile['socials']['linkedin'] ?? null],
        'instagram' => ['Instagram', $profile['socials']['instagram'] ?? null],
        'x-brand' => ['X', $profile['socials']['x'] ?? null],
    ], fn ($link) => filled($link[1]));
@endphp
@if ($links)
    <ul class="flex items-center gap-2" aria-label="{{ __('landing.contact.socials') }}">
        @foreach ($links as $icon => [$label, $url])
            <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer me" class="icon-btn" aria-label="{{ $label }}" title="{{ $label }}"><x-icon :name="$icon" :size="18" /></a></li>
        @endforeach
    </ul>
@endif
