<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum InfraCategory: string
{
    use HasOptions;

    case Cloud = 'cloud';
    case Server = 'server';
    case CiCd = 'ci_cd';
    case Database = 'database';
    case Container = 'container';
    case Monitoring = 'monitoring';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cloud => 'Cloud',
            self::Server => 'Server',
            self::CiCd => 'CI/CD',
            self::Database => 'Database',
            self::Container => 'Container',
            self::Monitoring => 'Monitoring',
            self::Other => 'Other',
        };
    }
}
