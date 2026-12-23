<?php

namespace Tests\Unit;

use App\Services\PendingMember;
use Carbon\Carbon;
use Illuminate\Encryption\Encrypter;
use PHPUnit\Framework\TestCase;

class PendingMemberTest extends TestCase
{
    private function service(string $key = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'): PendingMember
    {
        return new PendingMember(new Encrypter($key, 'AES-256-CBC'));
    }

    private function data(): array
    {
        return [
            'gender' => 'ชาย',
            'firstname' => 'สมชาย',
            'lastname' => 'ใจดี',
            'birth_date' => '1990-05-01',
            'phone' => '0812345678',
            'buddhism' => 'ฆราวาส',
            'course_id' => 927,
            'ignored' => 'x',
        ];
    }

    public function test_round_trip_keeps_identity_fields_and_drops_others(): void
    {
        $now = Carbon::parse('2026-12-23 10:00:00');
        $svc = $this->service();

        $decoded = $svc->decode($svc->encode($this->data(), $now), $now->copy()->addHour());

        $this->assertSame('สมชาย', $decoded['firstname']);
        $this->assertSame(927, $decoded['course_id']);
        $this->assertArrayNotHasKey('ignored', $decoded);
    }

    public function test_token_expires_after_ttl(): void
    {
        $now = Carbon::parse('2026-12-23 10:00:00');
        $svc = $this->service();
        $token = $svc->encode($this->data(), $now);

        $this->assertNotNull($svc->decode($token, $now->copy()->addHours(PendingMember::TTL_HOURS)));
        $this->assertNull($svc->decode($token, $now->copy()->addHours(PendingMember::TTL_HOURS)->addSecond()));
    }

    public function test_empty_garbage_and_foreign_tokens_are_rejected(): void
    {
        $now = Carbon::parse('2026-12-23 10:00:00');
        $svc = $this->service();

        $this->assertNull($svc->decode(null, $now));
        $this->assertNull($svc->decode('  ', $now));
        $this->assertNull($svc->decode('not-a-token', $now));
        // โทเคนที่เข้ารหัสด้วยคีย์อื่น (ปลอม) ต้องถูกปฏิเสธ
        $this->assertNull($svc->decode($this->service('bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb')->encode($this->data(), $now), $now));
    }

    public function test_token_missing_a_field_is_rejected(): void
    {
        $now = Carbon::parse('2026-12-23 10:00:00');
        $svc = $this->service();
        $data = $this->data();
        unset($data['phone']);

        $this->assertNull($svc->decode($svc->encode($data, $now), $now));
    }
}
