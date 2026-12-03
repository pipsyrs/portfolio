@props(['project', 'size' => 'size-10'])
<span {{ $attributes->merge(['class' => "thumb $size"]) }}>
    @if ($project->thumbnail_path)
        <img src="{{ \App\Support\Uploads::url($project->thumbnail_path) }}" alt="" loading="lazy" decoding="async">
    @else
        <x-icon name="image" :size="18" />
    @endif
</span>
