<?php

namespace Tests\Unit;

use App\Services\LineLinkToken;
use Carbon\Carbon;
use Illuminate\Encryption\Encrypter;
use PHPUnit\Framework\TestCase;

class LineLinkTokenTest extends TestCase
{
    private function tokens(?string $key = null): LineLinkToken
    {
        return new LineLinkToken(new Encrypter($key ?? str_repeat('a', 32), 'AES-256-CBC'));
    }

    public function test_round_trip_returns_the_member_id(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        $token = $this->tokens()->encode(123, $now);

        $this->assertSame(123, $this->tokens()->decode($token, $now->copy()->addDays(29)));
    }

    public function test_expires_after_ttl(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        $token = $this->tokens()->encode(123, $now);

        $this->assertNull($this->tokens()->decode($token, $now->copy()->addDays(LineLinkToken::TTL_DAYS)->addSecond()));
    }

    public function test_garbage_empty_and_foreign_key_tokens_are_rejected(): void
    {
        $token = $this->tokens()->encode(123);

        $this->assertNull($this->tokens()->decode(null));
        $this->assertNull($this->tokens()->decode(''));
        $this->assertNull($this->tokens()->decode('not-a-token'));
        $this->assertNull($this->tokens(str_repeat('b', 32))->decode($token));
    }
}
