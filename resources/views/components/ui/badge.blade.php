@props(['tone' => 'neutral', 'dot' => false])
<span {{ $attributes->merge(['class' => 'badge badge-'.$tone.($dot ? ' badge-dot' : '')]) }}>{{ $slot }}</span>
