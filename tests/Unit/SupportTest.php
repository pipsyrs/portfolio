<?php

namespace Tests\Unit;

use App\Support\Theme;
use App\Support\Totp;
use App\Support\UserAgent;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_totp_matches_rfc6238_vector(): void
    {
        // RFC 6238 SHA1 secret "12345678901234567890", T = 59s → 94287082 (6 digits: 287082)
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', Totp::at($secret, 1));
        $this->assertTrue(Totp::verify($secret, '287082', 1, 59));
        $this->assertFalse(Totp::verify($secret, '287083', 1, 59));
        $this->assertFalse(Totp::verify($secret, 'abcdef', 1, 59));
    }

    public function test_accent_css_only_accepts_strict_hex(): void
    {
        $this->assertNull(Theme::accentCss('red'));
        $this->assertNull(Theme::accentCss('#123;}body{'));
        $this->assertNull(Theme::accentCss('#4F46E5'));
        $this->assertStringContainsString('#0891B2', Theme::accentCss('#0891B2'));
    }

    public function test_user_agent_parsing(): void
    {
        $ua = UserAgent::parse('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1');
        $this->assertSame(['browser' => 'Safari', 'platform' => 'iOS', 'mobile' => true], $ua);
    }
}
