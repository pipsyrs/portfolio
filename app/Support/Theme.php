<?php

namespace App\Support;

final class Theme
{
    public const DEFAULT_ACCENT = '#4F46E5';

    /** CSS overriding the accent tokens, or null for the default accent. Only strict #RRGGBB is accepted. */
    public static function accentCss(?string $hex): ?string
    {
        if (! is_string($hex) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) || strcasecmp($hex, self::DEFAULT_ACCENT) === 0) {
            return null;
        }

        return ":root{--accent:{$hex};--accent-hover:color-mix(in srgb,{$hex} 85%,#000);--accent-soft:color-mix(in srgb,{$hex} 10%,#fff)}"
            .".dark{--accent:color-mix(in srgb,{$hex} 65%,#fff);--accent-hover:color-mix(in srgb,{$hex} 50%,#fff);--accent-soft:color-mix(in srgb,{$hex} 18%,transparent)}";
    }
}
