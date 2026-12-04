<x-master-data.page title="Specialist" description="Areas of expertise you highlight across your site." entity="Specialist" icon="target" :items="$items" :has-any="$hasAny" route="master.specialists" :cols="3">
    <x-slot:head><th scope="col">Name</th><th scope="col">Description</th></x-slot:head>
    <x-slot:rows>
        @foreach ($items as $item)
            <tr wire:key="spec-{{ $item->id }}">
                <td>
                    <div class="flex items-center gap-3">
                        <span class="icon-circle size-9 bg-accent-soft text-accent"><x-icon :name="$item->icon" :size="18" /></span>
                        <span class="font-medium">{{ $item->name }}</span>
                    </div>
                </td>
                <td class="max-w-md truncate text-fg-secondary">{{ \App\Support\RichText::toText($item->description) ?: '—' }}</td>
                <x-master-data.actions :edit="route('master.specialists.edit', $item)" :id="$item->id" :name="$item->name" />
            </tr>
        @endforeach
    </x-slot:rows>
</x-master-data.page>
