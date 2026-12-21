<?php

namespace App\Services;

use App\Models\Member;

/**
 * อัปเดตเบอร์โทรของสมาชิกตอนสมัครคอร์ส
 *
 * - เบอร์ที่กรอกใหม่ → เป็นเบอร์หลัก (members.phone) แบบแทนที่ ไม่ต่อท้าย
 * - เบอร์หลักเดิม → ย้ายไปเป็นเบอร์สำรอง (members.phone_2) เบอร์สำรองเดิมถูกทับ
 * - ถ้าผู้สมัครแก้ช่องเบอร์สำรองเองในฟอร์ม ให้ใช้ค่าที่กรอก ไม่ทับด้วยเบอร์เดิม
 */
class MemberPhoneUpdater
{
    // ความยาวสูงสุดของ phone_2 ตามที่ MemberController ตรวจไว้
    private const BACKUP_MAX_LENGTH = 20;

    // เทียบแบบ canonical: เอาเฉพาะตัวเลข ตัดรหัสประเทศไทย (66) และ 0 นำหน้า
    // เพื่อให้ 0897xxxx88 = 897xxxx88 = 66897xxxx88 ถือเป็นเบอร์เดียวกัน
    public static function canonical(?string $phone): string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($d, '66')) {
            $d = substr($d, 2);
        }
        return ltrim($d, '0');
    }

    public function apply(Member $member, string $newPhone, string $phone2Input = ''): void
    {
        $newPhone = trim($newPhone);
        $phone2Input = trim($phone2Input);
        $currentBackup = trim((string) $member->phone_2);

        if ($newPhone !== '') {
            // ข้อมูลเก่าอาจเก็บหลายเบอร์ "เดิม , ใหม่" → เบอร์ล่าสุดคือเบอร์ท้ายสุด
            $stored = array_values(array_filter(array_map('trim', explode(',', (string) $member->phone)), 'strlen'));
            $oldMain = $stored ? end($stored) : '';

            if ($oldMain === '') {
                $member->phone = $newPhone;
            } elseif (self::canonical($newPhone) === self::canonical($oldMain) && count($stored) === 1) {
                // เบอร์เดียวกับที่มีอยู่ ไม่แตะรูปแบบเดิม
            } else {
                $member->phone = $newPhone;
                if (self::canonical($newPhone) !== self::canonical($oldMain)
                    && strlen($oldMain) <= self::BACKUP_MAX_LENGTH) {
                    $currentBackup = $oldMain;
                }
            }
        }

        // ผู้สมัครกรอก/แก้ช่องเบอร์สำรองเอง → ใช้ค่านั้น (ฟอร์มใส่ค่าเดิมมาให้ จึงเทียบก่อน)
        $existingBackup = trim((string) $member->phone_2);
        if ($phone2Input !== '' && self::canonical($phone2Input) !== self::canonical($existingBackup)) {
            $currentBackup = $phone2Input;
        }

        if ($currentBackup !== '' && $currentBackup !== $existingBackup) {
            $member->phone_2 = $currentBackup;
        }
    }
}
