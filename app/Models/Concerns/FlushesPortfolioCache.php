<?php

namespace App\Models\Concerns;

use App\Support\PortfolioContent;

/** Any change to public content invalidates the cached landing-page content. */
trait FlushesPortfolioCache
{
    protected static function bootFlushesPortfolioCache(): void
    {
        static::saved(fn () => PortfolioContent::flush());
        static::deleted(fn () => PortfolioContent::flush());
    }
}
