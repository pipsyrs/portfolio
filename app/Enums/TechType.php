<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TechType: string
{
    use HasOptions;

    case Language = 'language';
    case Framework = 'framework';
    case Library = 'library';

    public function label(): string
    {
        return match ($this) {
            self::Language => 'Language',
            self::Framework => 'Framework',
            self::Library => 'Library',
        };
    }
}
