<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ProjectCategory: string
{
    use HasOptions;

    case WebApp = 'web_app';
    case MobileApp = 'mobile_app';
    case Api = 'api';
    case LandingPage = 'landing_page';
    case UiUx = 'ui_ux';

    public function label(): string
    {
        return match ($this) {
            self::WebApp => 'Web App',
            self::MobileApp => 'Mobile App',
            self::Api => 'API & Backend',
            self::LandingPage => 'Landing Page',
            self::UiUx => 'UI/UX',
        };
    }
}
