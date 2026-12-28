<?php

namespace Tests\Unit;

use App\Services\SocialLinkToken;
use Carbon\Carbon;
use Illuminate\Encryption\Encrypter;
use PHPUnit\Framework\TestCase;

class SocialLinkTokenTest extends TestCase
{
    private function tokens(?string $key = null): SocialLinkToken
    {
        return new SocialLinkToken(new Encrypter($key ?? str_repeat('a', 32), 'AES-256-CBC'));
    }

    public function test_round_trip(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        $token = $this->tokens()->encode(7, 'line', 'U123', 'สมชาย', $now);

        $this->assertSame(
            ['user_id' => 7, 'provider' => 'line', 'provider_user_id' => 'U123', 'display_name' => 'สมชาย'],
            $this->tokens()->decode($token, $now->copy()->addMinutes(SocialLinkToken::TTL_MINUTES))
        );
    }

    public function test_expires_after_ttl(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        $token = $this->tokens()->encode(7, 'line', 'U123', '', $now);

        $this->assertNull($this->tokens()->decode($token, $now->copy()->addMinutes(SocialLinkToken::TTL_MINUTES)->addSecond()));
    }

    public function test_garbage_empty_and_foreign_key_are_rejected(): void
    {
        $token = $this->tokens()->encode(7, 'line', 'U123');

        $this->assertNull($this->tokens()->decode(null));
        $this->assertNull($this->tokens()->decode(''));
        $this->assertNull($this->tokens()->decode('nope'));
        $this->assertNull($this->tokens(str_repeat('b', 32))->decode($token));
    }
}
