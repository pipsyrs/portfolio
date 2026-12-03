<?php

namespace App\Support;

use App\Models\InfraTool;
use App\Models\TechStack;

/** Option lists for multi-selects fed by Master Data. */
final class Options
{
    /** @return list<array{id: int, label: string, color: ?string}> */
    public static function techStacks(): array
    {
        return TechStack::query()->orderBy('name')->get(['id', 'name', 'color'])
            ->map(fn ($t) => ['id' => $t->id, 'label' => $t->name, 'color' => $t->color])->all();
    }

    /** @return list<array{id: int, label: string, color: null}> */
    public static function infraTools(): array
    {
        return InfraTool::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn ($t) => ['id' => $t->id, 'label' => $t->name, 'color' => null])->all();
    }

    /** @return array<string, string> icon key => label */
    public static function icons(): array
    {
        $icons = [];
        foreach (config('portfolio.icon_choices') as $key) {
            $icons[$key] = ucfirst(str_replace('-', ' ', $key));
        }

        return $icons;
    }
}
