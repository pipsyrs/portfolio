<div>
    <x-ui.page-header title="Personal Profile" description="The information visitors see about you on the landing page." />

    <form wire:submit="save" class="space-y-6" novalidate>
        <x-ui.card title="Basic info" description="Your name, headline and a short introduction.">
            <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                <x-ui.dropzone label="Profile photo" wire:model="avatar" shape="circle" :preview="$avatarPreview" hint="Square JPG, PNG or WebP · max 2 MB" class="md:col-span-2" />
                <x-ui.input label="Full name" wire:model="full_name" autocomplete="name" />
                <x-ui.input label="Headline" wire:model="headline" placeholder="e.g. Full-stack Developer (Laravel & Next.js)" optional />
                <x-ui.textarea label="Short bio" wire:model="bio" :max="500" rows="4" class="md:col-span-2" placeholder="A few sentences about what you do and how you work" optional />
                <x-ui.input label="Location" wire:model="location" icon="map-pin" placeholder="Bandung, Indonesia" optional />
                <x-ui.input type="number" label="Years of experience" wire:model="years_experience" icon="trending-up" min="0" max="60" />
                <x-ui.rich-editor label="About me" wire:model="about" class="md:col-span-2"
                    placeholder="Your story for the About section: how you started, what you focus on, how you work."
                    hint="Shown in the About section of the landing page. Falls back to the short bio when empty." optional />
                <x-ui.translations id="tr-basic" class="md:col-span-2">
                    <x-ui.input label="Headline" wire:model="translations.headline" optional />
                    <x-ui.textarea label="Short bio" wire:model="translations.bio" :max="500" rows="4" optional />
                    <x-ui.input label="Location" wire:model="translations.location" icon="map-pin" optional />
                    <x-ui.rich-editor label="About me" wire:model="translations.about" optional />
                </x-ui.translations>
            </div>
        </x-ui.card>

        <x-ui.card title="Landing highlights" description="The availability badge and key numbers in the hero. Empty fields keep the site's default text.">
            <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                <x-ui.input label="Availability" wire:model="availability" icon="calendar" placeholder="e.g. Available for freelance · Q1 2027" class="md:col-span-2" optional />
                <x-ui.input label="Projects delivered" wire:model="stat_projects" icon="briefcase" placeholder="e.g. 40+" optional />
                <x-ui.input label="Clients" wire:model="stat_clients" icon="users" placeholder="e.g. 25" optional />
                <x-ui.input label="Average uptime" wire:model="stat_uptime" icon="trending-up" placeholder="e.g. 99.9%" optional />
                <x-ui.translations id="tr-highlights" class="md:col-span-2">
                    <x-ui.input label="Availability" wire:model="translations.availability" icon="calendar" optional />
                </x-ui.translations>
            </div>
        </x-ui.card>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-ui.card title="Contact" description="How clients can reach you.">
                <div class="space-y-5">
                    <x-ui.input type="email" label="Email" wire:model="email" icon="mail" autocomplete="email" optional />
                    <x-ui.input type="tel" label="Phone" wire:model="phone" icon="phone" autocomplete="tel" placeholder="+62 812 3456 7890" optional />
                    <x-ui.input type="url" label="Website" wire:model="website" icon="globe" placeholder="https://" optional />
                </div>
            </x-ui.card>

            <x-ui.card title="Social links" description="Full profile URLs.">
                <div class="space-y-5">
                    <x-ui.input type="url" label="GitHub" wire:model="github_url" icon="github" placeholder="https://github.com/username" optional />
                    <x-ui.input type="url" label="LinkedIn" wire:model="linkedin_url" icon="linkedin" placeholder="https://linkedin.com/in/username" optional />
                    <x-ui.input type="url" label="Instagram" wire:model="instagram_url" icon="instagram" placeholder="https://instagram.com/username" optional />
                    <x-ui.input type="url" label="X" wire:model="x_url" icon="x-brand" placeholder="https://x.com/username" optional />
                </div>
            </x-ui.card>
        </div>

        <x-ui.card title="Resume" description="The CV visitors can view or download from the Career section.">
            <x-ui.dropzone wire:model="resume" accept="application/pdf" :file-name="$resumeName" :remove="$resumeName ? 'removeResume' : null" hint="PDF only · max 5 MB" />
            @if ($resumeUrl && ! $resume)
                <a href="{{ $resumeUrl }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-1 text-label text-accent hover:underline"
                    x-on:click.prevent="$dispatch('view-file', {{ Js::from(['url' => $resumeUrl, 'title' => 'Resume']) }})">View current resume<x-icon name="eye" :size="14" /></a>
            @endif
        </x-ui.card>

        <div class="sticky bottom-0 z-20 -mx-8 flex items-center justify-end gap-2 border-t border-line bg-surface/95 px-8 py-4 backdrop-blur">
            <p class="mr-auto text-caption" wire:dirty>You have unsaved changes</p>
            <x-ui.button variant="secondary" wire:click="cancel">Cancel</x-ui.button>
            <x-ui.button type="submit" loading="save">Save changes</x-ui.button>
        </div>
    </form>
</div>
