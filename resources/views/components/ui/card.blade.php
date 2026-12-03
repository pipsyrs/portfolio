@props(['title' => null, 'description' => null, 'flush' => false])
<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($actions))
        <div class="card-header {{ $flush ? 'pb-5' : '' }}">
            <div>
                @if ($title)<h2 class="text-section-title">{{ $title }}</h2>@endif
                @if ($description)<p class="text-caption mt-0.5">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="flex items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body">{{ $slot }}</div>
    @endif
</section>
