<x-ui.form-page :$record :$entity :$heading :$indexRoute back="Certifications" description="A credential in the Certifications section of your site."
    delete-message="It will be removed from your site, including any uploaded file.">
    <x-ui.card title="Certificate details">
        <div class="space-y-5">
            <x-ui.input label="Certificate name" wire:model="form.name" placeholder="e.g. Junior Web Developer" />
            <x-ui.input label="Issuer" wire:model="form.issuer" icon="building" placeholder="e.g. LSP Informatika · BNSP" />
            <x-ui.rich-editor label="Description" wire:model="form.description" placeholder="What this certification proves" compact optional />
            <x-ui.input label="Skills" wire:model="form.skills" icon="tag" placeholder="e.g. OOP, Database design, Web app development" hint="Separate skills with commas" optional />
            <x-ui.translations prefix="form.translations">
                <x-ui.rich-editor label="Description" wire:model="form.translations.description" compact optional />
            </x-ui.translations>
        </div>
    </x-ui.card>

    <x-ui.card title="Certificate file">
        <x-ui.dropzone wire:model="form.file" accept="application/pdf,image/png,image/jpeg,image/webp"
            :preview="$filePreview" :file-name="$fileName" hint="PDF, JPG, PNG or WebP · max 5 MB" optional />
    </x-ui.card>

    <x-slot:aside>
        <x-ui.card title="Validity">
            <div class="space-y-5">
                <x-ui.input type="date" label="Issue date" wire:model="form.issue_date" />
                <x-ui.input type="date" label="Expiry date" wire:model="form.expiry_date" x-bind:disabled="$wire.form.no_expiry" />
                <x-ui.checkbox label="No expiration" description="This credential does not expire" wire:model="form.no_expiry" />
            </div>
        </x-ui.card>

        <x-ui.card title="Credential">
            <div class="space-y-5">
                <x-ui.input label="Credential ID" wire:model="form.credential_id" icon="key" optional />
                <x-ui.input type="url" label="Credential URL" wire:model="form.credential_url" icon="link" placeholder="https://" optional />
            </div>
        </x-ui.card>
    </x-slot:aside>
</x-ui.form-page>
