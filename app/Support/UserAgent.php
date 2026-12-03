<?php

namespace App\Support;

/** Minimal browser/OS detection for the active sessions list. */
final class UserAgent
{
    /** @return array{browser: string, platform: string, mobile: bool} */
    public static function parse(?string $agent): array
    {
        $agent = (string) $agent;
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Unknown browser',
        };
        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return ['browser' => $browser, 'platform' => $platform, 'mobile' => (bool) preg_match('/Mobile|Android|iPhone/i', $agent)];
    }
}
