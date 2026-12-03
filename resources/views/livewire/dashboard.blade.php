<div class="space-y-6">
    <x-ui.page-header :title="$greeting.', '.$name" :description="now()->translatedFormat('l, j F Y')">
        <x-ui.button variant="secondary" icon="external-link" :href="route('landing.home')" target="_blank" rel="noopener noreferrer">View live site</x-ui.button>
        <x-ui.button icon="plus" :href="route('projects.create')" wire:navigate>Add Project</x-ui.button>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="Total Projects" :value="$stats['projects']" icon="folder" tone="accent" :caption="$stats['published'].' published'" />
        <x-ui.stat-card label="Services" :value="$stats['services']" icon="layers" tone="success" :caption="$stats['activeServices'].' active on site'" />
        <x-ui.stat-card label="Certifications" :value="$stats['certifications']" icon="award" tone="warning"
            :caption="$stats['expiring'] ? $stats['expiring'].' expiring within 3 months' : 'None expiring soon'" />
        <x-ui.stat-card label="Years of Experience" :value="$stats['years'].'+'" icon="trending-up" tone="neutral" caption="From your profile" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        @php
            $completeness = $profile->completeness();
        @endphp
        <x-ui.card title="Profile completeness" description="A complete profile builds trust with visitors." class="lg:col-span-6">
            <div class="flex items-baseline justify-between">
                <span class="text-[28px] font-semibold leading-9 tabular-nums">{{ $completeness }}%</span>
                <span class="text-caption">{{ collect($profile->completenessItems())->where('done', true)->count() }} of {{ count($profile->completenessItems()) }} done</span>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $completeness }}" aria-valuemin="0" aria-valuemax="100" aria-label="Profile completeness">
                <div class="h-full rounded-full bg-accent transition-[width] duration-500" style="width: {{ $completeness }}%"></div>
            </div>
            <ul class="mt-5 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                @foreach ($profile->completenessItems() as $item)
                    <li class="flex items-center gap-2 {{ $item['done'] ? 'text-fg-secondary' : '' }}">
                        <x-icon :name="$item['done'] ? 'check-circle' : 'circle'" :size="18" class="{{ $item['done'] ? 'text-success' : 'text-fg-muted' }}" />
                        <span class="{{ $item['done'] ? 'line-through decoration-fg-muted' : '' }}">{{ $item['label'] }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($completeness < 100)
                <x-ui.button variant="secondary" size="sm" class="mt-6" :href="route('profile')" wire:navigate>Complete profile</x-ui.button>
            @endif
        </x-ui.card>

        @php
            $total = $categories->sum('total');
            $radius = 52; $circumference = 2 * M_PI * $radius; $gap = $total > 1 ? 2 : 0; $offset = 0;
            $slices = $categories->filter(fn ($c) => $c['total'] > 0)->values();
        @endphp
        <x-ui.card title="Projects by category" description="Distribution of all projects, drafts included." class="lg:col-span-6">
            @if ($total === 0)
                <x-ui.empty-state icon="chart" title="No projects yet" text="Your category breakdown appears once you add a project." class="!py-8" />
            @else
                <div class="flex flex-col items-center gap-8 sm:flex-row" x-data="{ active: null }">
                    <div class="relative size-40 shrink-0">
                        <svg viewBox="0 0 128 128" class="size-40 -rotate-90" role="img" aria-label="Projects by category donut chart">
                            <circle cx="64" cy="64" r="{{ $radius }}" fill="none" stroke="var(--surface-muted)" stroke-width="14" />
                            @foreach ($slices as $i => $slice)
                                @php
                                    $length = $slice['total'] / $total * $circumference;
                                @endphp
                                <circle cx="64" cy="64" r="{{ $radius }}" fill="none" stroke="var(--chart-{{ min($i + 1, 5) }})" stroke-width="14"
                                    stroke-dasharray="{{ max($length - $gap, 0.5) }} {{ $circumference - $length + $gap }}" stroke-dashoffset="{{ -$offset }}"
                                    class="cursor-pointer transition-opacity duration-150" :class="active !== null && active !== {{ $i }} && 'opacity-40'"
                                    x-on:mouseenter="active = {{ $i }}" x-on:mouseleave="active = null">
                                    <title>{{ $slice['label'] }}: {{ $slice['total'] }}</title>
                                </circle>
                                @php
                                    $offset += $length;
                                @endphp
                            @endforeach
                        </svg>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-[24px] font-semibold leading-8 tabular-nums" x-text="active === null ? {{ $total }} : @js($slices->pluck('total'))[active]">{{ $total }}</span>
                            <span class="max-w-20 text-caption" x-text="active === null ? 'projects' : @js($slices->pluck('label'))[active]">projects</span>
                        </div>
                    </div>
                    <ul class="w-full space-y-3">
                        @foreach ($slices as $i => $slice)
                            <li class="flex items-center gap-3 rounded-control px-2 py-1 transition-colors" :class="active === {{ $i }} && 'bg-surface-muted'"
                                x-on:mouseenter="active = {{ $i }}" x-on:mouseleave="active = null">
                                <span class="size-2.5 shrink-0 rounded-full" style="background: var(--chart-{{ min($i + 1, 5) }})"></span>
                                <span class="flex-1">{{ $slice['label'] }}</span>
                                <span class="font-medium tabular-nums">{{ $slice['total'] }}</span>
                                <span class="w-10 text-right text-caption tabular-nums">{{ round($slice['total'] / $total * 100) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-ui.card title="Recent projects" flush class="lg:col-span-8">
            <x-slot:actions>
                <x-ui.button variant="ghost" size="sm" :href="route('projects.index')" wire:navigate>View all</x-ui.button>
            </x-slot:actions>
            @if ($recentProjects->isEmpty())
                <x-ui.empty-state icon="folder" title="No projects yet" text="Add your first project to showcase your work.">
                    <x-ui.button icon="plus" :href="route('projects.create')" wire:navigate>Add Project</x-ui.button>
                </x-ui.empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th scope="col">Project</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Updated</th></tr></thead>
                        <tbody>
                            @foreach ($recentProjects as $project)
                                <tr wire:key="recent-{{ $project->id }}">
                                    <td>
                                        <a href="{{ route('projects.edit', $project) }}" wire:navigate class="flex items-center gap-3 font-medium hover:text-accent">
                                            <x-project.thumb :project="$project" />
                                            <span class="truncate">{{ $project->title }}</span>
                                        </a>
                                    </td>
                                    <td class="text-fg-secondary">{{ $project->category->label() }}</td>
                                    <td><x-project.status :status="$project->status" /></td>
                                    <td class="whitespace-nowrap text-fg-secondary">{{ $project->updated_at->format('M j, Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <div class="space-y-6 lg:col-span-4">
            <x-ui.card title="Quick actions">
                <div class="space-y-2">
                    @foreach ([
                        ['Add Project', 'folder', route('projects.create')],
                        ['Add Certification', 'award', route('certifications', ['new' => 1])],
                        ['Edit Profile', 'user', route('profile')],
                    ] as [$label, $icon, $href])
                        <a href="{{ $href }}" wire:navigate class="flex items-center gap-3 rounded-control border border-line px-3 py-2.5 transition-colors hover:bg-surface-muted">
                            <span class="icon-circle size-8 bg-accent-soft text-accent"><x-icon :name="$icon" :size="16" /></span>
                            <span class="flex-1 font-medium">{{ $label }}</span>
                            <x-icon name="chevron-right" :size="16" class="text-fg-muted" />
                        </a>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Recent activity">
                @if ($activities->isEmpty())
                    <p class="text-caption">Changes you make will show up here.</p>
                @else
                    <ol class="relative space-y-5 before:absolute before:bottom-2 before:left-[15px] before:top-2 before:w-px before:bg-line">
                        @foreach ($activities as $activity)
                            <li class="relative flex gap-3">
                                <span class="icon-circle z-10 size-8 border border-line bg-surface text-fg-secondary"><x-icon :name="$activity->icon()" :size="14" /></span>
                                <div class="min-w-0 pt-1">
                                    <p class="text-[13px] leading-[18px]">{{ $activity->verb() }} {{ $activity->subjectName() }} <span class="font-medium">{{ $activity->subject_label }}</span></p>
                                    <p class="text-caption">{{ $activity->created_at->diffForHumans() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
