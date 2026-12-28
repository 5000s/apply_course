<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;

/**
 * โทเคนในลิงก์ "รับแจ้งเตือนทาง LINE" ที่ส่งให้ผู้สมัครทางอีเมล/หน้าสรุปการสมัคร
 * เข้ารหัสด้วยคีย์ของแอป มีอายุจำกัด เดาหรือแก้ member_id ไม่ได้
 * ผู้ที่ถือลิงก์ = ผู้ที่ได้รับอีเมล/หน้าสรุปของผู้สมัครนั้น จึงใช้ผูกบัญชี LINE กับสมาชิกได้โดยไม่ต้องล็อกอิน
 */
class LineLinkToken
{
    const TTL_DAYS = 30;

    private ?Encrypter $encrypter;

    public function __construct(?Encrypter $encrypter = null)
    {
        $this->encrypter = $encrypter;
    }

    private function crypt(): Encrypter
    {
        return $this->encrypter ?? app('encrypter');
    }

    public function encode(int $memberId, ?Carbon $now = null): string
    {
        $now = $now ?? Carbon::now();

        return $this->crypt()->encrypt([
            'm' => $memberId,
            'exp' => $now->copy()->addDays(self::TTL_DAYS)->timestamp,
        ]);
    }

    /** @return int|null member id หรือ null ถ้าโทเคนไม่ถูกต้อง/หมดอายุ */
    public function decode(?string $token, ?Carbon $now = null): ?int
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $data = $this->crypt()->decrypt($token);
        } catch (DecryptException $e) {
            return null;
        }

        if (!is_array($data) || !isset($data['m'], $data['exp']) || (int) $data['m'] <= 0) {
            return null;
        }

        if (($now ?? Carbon::now())->timestamp > (int) $data['exp']) {
            return null;
        }

        return (int) $data['m'];
    }
}
