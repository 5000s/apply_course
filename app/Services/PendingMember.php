<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;

/**
 * ข้อมูลระบุตัวผู้สมัครใหม่ที่ยังไม่ได้บันทึกเป็นสมาชิก (ยังกรอกฟอร์มเต็มไม่จบ)
 * เก็บเป็นโทเคนที่เข้ารหัส+หมดอายุ ส่งไปกลับกับฟอร์ม จึงไม่ต้องพึ่ง session (หน้าสมัครอาจถูกฝังใน iframe)
 * สมาชิกจริงจะถูกสร้างตอนผู้สมัครกดยืนยันสำเร็จเท่านั้น
 */
class PendingMember
{
    public const TTL_HOURS = 6;

    private const FIELDS = ['gender', 'firstname', 'lastname', 'birth_date', 'phone', 'buddhism', 'course_id'];

    private Encrypter $encrypter;

    public function __construct(?Encrypter $encrypter = null)
    {
        $this->encrypter = $encrypter ?? app('encrypter');
    }

    public function encode(array $data, ?Carbon $now = null): string
    {
        $payload = array_intersect_key($data, array_flip(self::FIELDS));
        $payload['exp'] = ($now ?? Carbon::now())->copy()->addHours(self::TTL_HOURS)->getTimestamp();

        return $this->encrypter->encryptString(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    /** @return array<string, mixed>|null null = โทเคนว่าง เสีย ปลอม หรือหมดอายุ */
    public function decode(?string $token, ?Carbon $now = null): ?array
    {
        if ($token === null || trim($token) === '') {
            return null;
        }

        try {
            $payload = json_decode($this->encrypter->decryptString($token), true);
        } catch (DecryptException $e) {
            return null;
        }

        if (!is_array($payload) || ($payload['exp'] ?? 0) < ($now ?? Carbon::now())->getTimestamp()) {
            return null;
        }

        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $payload)) {
                return null;
            }
        }

        return $payload;
    }
}
