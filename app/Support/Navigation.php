<?php

namespace App\Support;

/** Sidebar menu and breadcrumbs share one definition. */
final class Navigation
{
    /** @return list<array{label: string, icon: string, route?: string, exact?: bool, children?: list<array{label: string, icon: string, route: string}>}> */
    public static function items(): array
    {
        return [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'exact' => true],
            ['label' => 'Personal Profile', 'icon' => 'user', 'route' => 'profile'],
            ['label' => 'Careers', 'icon' => 'briefcase', 'route' => 'careers'],
            ['label' => 'Services', 'icon' => 'layers', 'route' => 'services'],
            ['label' => 'Projects', 'icon' => 'folder', 'route' => 'projects.index'],
            ['label' => 'Certifications', 'icon' => 'award', 'route' => 'certifications'],
            ['label' => 'Master Data', 'icon' => 'database', 'children' => [
                ['label' => 'Infra & Tools', 'icon' => 'server', 'route' => 'master.infra'],
                ['label' => 'Tech Stack', 'icon' => 'code', 'route' => 'master.tech'],
                ['label' => 'Specialist', 'icon' => 'target', 'route' => 'master.specialists'],
            ]],
            ['label' => 'Settings', 'icon' => 'settings', 'route' => 'settings'],
        ];
    }

    /** @return list<string> labels from the section down to the current page */
    public static function breadcrumb(?string $route): array
    {
        $extra = [
            'projects.create' => ['Projects', 'New project'],
            'projects.edit' => ['Projects', 'Edit project'],
            'account' => ['Account Setting'],
        ];
        if ($route && isset($extra[$route])) {
            return $extra[$route];
        }

        foreach (self::items() as $item) {
            if (($item['route'] ?? null) === $route) {
                return [$item['label']];
            }
            foreach ($item['children'] ?? [] as $child) {
                if ($child['route'] === $route) {
                    return [$item['label'], $child['label']];
                }
            }
        }

        return [];
    }
}
