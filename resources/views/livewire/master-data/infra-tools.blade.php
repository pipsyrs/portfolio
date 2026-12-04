<x-master-data.page title="Infra & Tools" description="Cloud, servers, CI/CD and databases you work with." entity="Infra Tool" icon="server" :items="$items" :has-any="$hasAny" route="master.infra" :cols="3">
    <x-slot:head><th scope="col">Name</th><th scope="col">Category</th></x-slot:head>
    <x-slot:rows>
        @foreach ($items as $item)
            <tr wire:key="infra-{{ $item->id }}">
                <td><x-master-data.logo :item="$item" /></td>
                <td><x-ui.badge>{{ $item->category->label() }}</x-ui.badge></td>
                <x-master-data.actions :edit="route('master.infra.edit', $item)" :id="$item->id" :name="$item->name" />
            </tr>
        @endforeach
    </x-slot:rows>
</x-master-data.page>
