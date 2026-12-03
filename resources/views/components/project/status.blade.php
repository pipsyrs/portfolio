@props(['status'])
<x-ui.badge :tone="$status === \App\Enums\ProjectStatus::Published ? 'success' : 'neutral'" dot>{{ $status->label() }}</x-ui.badge>
