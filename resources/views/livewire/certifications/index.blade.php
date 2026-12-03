<div>
    <x-ui.page-header title="Certifications" description="Credentials shown in the Certifications section of your site.">
        <x-ui.button icon="plus" wire:click="create" loading="create">Add Certification</x-ui.button>
    </x-ui.page-header>

    <x-ui.card flush>
        @if (! $hasAny)
            <x-ui.empty-state icon="award" title="No certifications yet" text="Add certificates that prove your skills.">
                <x-ui.button icon="plus" wire:click="create">Add Certification</x-ui.button>
            </x-ui.empty-state>
        @else
            <div class="px-6 py-4">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Search name, issuer or ID" />
            </div>
            <div class="overflow-x-auto border-t border-line">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Certificate</th>
                            <th scope="col">Issuer</th>
                            <th scope="col">Issued</th>
                            <th scope="col">Expires</th>
                            <th scope="col">Credential ID</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="hidden" wire:loading.delay.class.remove="hidden" wire:target="search, gotoPage, nextPage, previousPage">
                        <x-ui.skeleton-rows :cols="6" />
                    </tbody>
                    <tbody wire:loading.delay.class="hidden" wire:target="search, gotoPage, nextPage, previousPage">
                        @forelse ($certifications as $cert)
                            <tr wire:key="cert-{{ $cert->id }}">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="icon-circle size-10 bg-warning-soft text-warning"><x-icon name="award" /></span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium">{{ $cert->name }}</p>
                                            @if ($cert->credential_url)
                                                <a href="{{ $cert->credential_url }}" target="_blank" rel="noopener noreferrer nofollow" class="inline-flex items-center gap-1 text-caption !text-accent hover:underline">Verify<x-icon name="external-link" :size="12" /></a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <x-ui.avatar :name="$cert->issuer" :size="28" rounded="control" class="!bg-surface-muted !text-fg-secondary" />
                                        <span class="truncate">{{ $cert->issuer }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-fg-secondary">{{ $cert->issue_date->format('M j, Y') }}</td>
                                <td class="whitespace-nowrap">
                                    @if (! $cert->expiry_date)
                                        <span class="text-fg-muted">No expiration</span>
                                    @elseif ($cert->isExpired())
                                        <span class="text-fg-secondary">{{ $cert->expiry_date->format('M j, Y') }}</span>
                                        <x-ui.badge tone="warning" class="ml-2">Expired</x-ui.badge>
                                    @else
                                        <span class="text-fg-secondary">{{ $cert->expiry_date->format('M j, Y') }}</span>
                                    @endif
                                </td>
                                <td><span class="font-mono text-[12px] text-fg-secondary">{{ $cert->credential_id ?: '—' }}</span></td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        @if ($cert->file_path)
                                            @php $fileUrl = \App\Support\Uploads::url($cert->file_path); @endphp
                                            <x-ui.button variant="ghost" size="sm" square icon="eye" :href="$fileUrl" target="_blank" rel="noopener" aria-label="View certificate file"
                                                x-on:click.prevent="$dispatch('view-file', {{ Js::from(['url' => $fileUrl, 'title' => $cert->name]) }})" />
                                        @endif
                                        <x-ui.button variant="ghost" size="sm" square icon="pencil" wire:click="edit({{ $cert->id }})" aria-label="Edit {{ $cert->name }}" />
                                        <x-ui.button variant="ghost" size="sm" square icon="trash" wire:click="confirmDelete({{ $cert->id }})" aria-label="Delete {{ $cert->name }}" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state icon="search" title="No matching certifications" text="Try another name, issuer or credential ID." class="!py-10" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $certifications->links('components.ui.pagination') }}
        @endif
    </x-ui.card>

    <x-ui.drawer model="showForm" :title="$form->isNew() ? 'Add certification' : 'Edit certification'" description="Shown in the Certifications section of your site.">
        <form id="cert-form" wire:submit="save" class="space-y-5">
            <x-ui.input label="Certificate name" wire:model="form.name" placeholder="e.g. Junior Web Developer" />
            <x-ui.input label="Issuer" wire:model="form.issuer" icon="building" placeholder="e.g. LSP Informatika · BNSP" />
            <x-ui.textarea label="Description" wire:model="form.description" :max="500" rows="3" placeholder="What this certification proves" optional />
            <x-ui.input label="Skills" wire:model="form.skills" icon="tag" placeholder="e.g. OOP, Database design, Web app development" hint="Separate skills with commas" optional />
            <div class="grid grid-cols-2 gap-4">
                <x-ui.input type="date" label="Issue date" wire:model="form.issue_date" />
                <x-ui.input type="date" label="Expiry date" wire:model="form.expiry_date" x-bind:disabled="$wire.form.no_expiry" />
            </div>
            <x-ui.checkbox label="No expiration" description="This credential does not expire" wire:model="form.no_expiry" />
            <x-ui.input label="Credential ID" wire:model="form.credential_id" icon="key" optional />
            <x-ui.input type="url" label="Credential URL" wire:model="form.credential_url" icon="link" placeholder="https://" optional />
            <x-ui.dropzone label="Certificate file" wire:model="form.file" accept="application/pdf,image/png,image/jpeg,image/webp"
                :preview="$filePreview" :file-name="$fileName" hint="PDF, JPG, PNG or WebP · max 5 MB" optional />
            <x-ui.translations prefix="form.translations">
                <x-ui.textarea label="Description" wire:model="form.translations.description" :max="500" rows="3" optional />
            </x-ui.translations>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" form="cert-form" loading="save">Save certification</x-ui.button>
        </x-slot:footer>
    </x-ui.drawer>

    <x-ui.confirm title="Delete this certification?" message="It will be removed from your site, including any uploaded file." />
</div>
