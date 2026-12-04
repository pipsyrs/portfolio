<x-master-data.page title="Tech Stack" description="Languages, frameworks and libraries you can tag on projects and careers." entity="Tech Stack" icon="code" :items="$items" :has-any="$hasAny" route="master.tech" :cols="4">
    <x-slot:head><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Brand color</th></x-slot:head>
    <x-slot:rows>
        @foreach ($items as $item)
            <tr wire:key="tech-{{ $item->id }}">
                <td><x-master-data.logo :item="$item" /></td>
                <td><x-ui.badge>{{ $item->type->label() }}</x-ui.badge></td>
                <td>
                    @if ($item->color)
                        <span class="inline-flex items-center gap-2 font-mono text-[12px] text-fg-secondary"><span class="size-4 rounded border border-line" style="background: {{ $item->color }}"></span>{{ $item->color }}</span>
                    @else<span class="text-fg-muted">—</span>@endif
                </td>
                <x-master-data.actions :edit="route('master.tech.edit', $item)" :id="$item->id" :name="$item->name" />
            </tr>
        @endforeach
    </x-slot:rows>
</x-master-data.page>
