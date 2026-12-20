<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ส่ง SMS ผ่าน SMS-KUB (รูปแบบเดียวกับ CourseApplyController::sendSMS ที่ใช้ส่ง OTP)
 */
class SmsSender
{
    // เบอร์ติดต่อมูลนิธิ (ใช้ลงท้าย SMS ถึงผู้สมัคร)
    const CONTACT_PHONE = '02-117-4063';

    // รับเฉพาะเบอร์มือถือไทย 0[689]XXXXXXXX (แปลง +66/66 ให้)
    // เบอร์ที่เก็บไว้โดยไม่มี 0 นำหน้า (9 หลัก เช่น 625565246) จะเติม 0 ให้ที่นี่ตอนส่งเท่านั้น ไม่แก้ข้อมูลที่เก็บ
    public function normalizeThaiMobile(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($digits, '66') && strlen($digits) === 11) {
            $digits = '0' . substr($digits, 2);
        } elseif (strlen($digits) === 9 && preg_match('/^[689]/', $digits) && !str_starts_with($raw, '+')) {
            // ไม่เติมให้เบอร์ที่ขึ้นต้นด้วย + (รหัสประเทศอื่น)
            $digits = '0' . $digits;
        }

        return preg_match('/^0[689]\d{8}$/', $digits) ? $digits : null;
    }

    // เบอร์มือถือไทยของสมาชิก (phone ก่อน แล้วค่อย phone_new)
    public function memberMobile(?Member $member): ?string
    {
        if (!$member) {
            return null;
        }

        // phone / phone_new อาจเก็บหลายเบอร์คั่นด้วย "," (เช่น "เบอร์เดิม , เบอร์ใหม่") → ลองทีละเบอร์ตามลำดับที่เก็บ
        foreach ([$member->phone, $member->phone_new] as $stored) {
            foreach (explode(',', (string) $stored) as $item) {
                $mobile = $this->normalizeThaiMobile($item);
                if ($mobile !== null) {
                    return $mobile;
                }
            }
        }

        return null;
    }

    /**
     * เบอร์ติดต่อที่เก็บไว้ (เบอร์แรกของ members.phone) ใช้ได้หรือไม่ — ใช้ตัดสินว่าต้องให้ผู้สมัครกรอกข้อมูลเพิ่มหรือไม่
     * ผ่านถ้าเป็น: ตัวเลข 9 หลัก (รูปแบบเดิม / ไม่มี 0 นำหน้า), มือถือไทยที่ส่ง SMS ได้ (0XXXXXXXXX, +66), หรือเบอร์ต่างชาติ +XX 9-15 หลัก
     */
    public function isValidContactPhone(?string $storedPhone): bool
    {
        $items = array_values(array_filter(array_map('trim', explode(',', (string) $storedPhone)), 'strlen'));
        if ($items === []) {
            return false;
        }

        $first = $items[0];
        $digits = preg_replace('/\D+/', '', $first);

        if (preg_match('/^\d{9}$/', preg_replace('/[-\s]/', '', $first))) {
            return true;
        }

        if ($this->normalizeThaiMobile($first) !== null) {
            return true;
        }

        return str_starts_with($first, '+') && strlen($digits) >= 9 && strlen($digits) <= 15;
    }

    /**
     * หลังส่ง SMS สำเร็จ: เบอร์ที่ใช้ส่งได้จริงควรเป็นเบอร์แรกของ members.phone ในรูปแบบ 0XXXXXXXXX
     * คืนค่า phone ใหม่ (เบอร์ที่ใช้ได้ , เบอร์อื่นที่เหลือตามเดิม) หรือ null ถ้าไม่ต้องแก้
     * (เบอร์แรกเป็นเบอร์นี้ในรูปตัวเลขล้วนอยู่แล้ว ขีด/เว้นวรรคอย่างเดียวไม่ถือว่าต้องแก้)
     */
    public function promotedPhone(?string $storedPhone, string $mobile): ?string
    {
        $items = array_values(array_filter(array_map('trim', explode(',', (string) $storedPhone)), 'strlen'));

        if ($items !== [] && $this->normalizeThaiMobile($items[0]) === $mobile
            && preg_replace('/\D+/', '', $items[0]) === $mobile) {
            return null;
        }

        $others = array_values(array_filter($items, fn($item) => $this->normalizeThaiMobile($item) !== $mobile));
        $new = implode(' , ', array_merge([$mobile], $others));

        return $new === trim((string) $storedPhone) ? null : $new;
    }

    public function send(string $phone, string $message): bool
    {
        $url    = config('services.smskub.url');
        $apiKey = config('services.smskub.key');
        $from   = config('services.smskub.sender', 'KBO staff');

        if (!$url || !$apiKey) {
            Log::warning("SMSKUB not configured. Skip SMS to {$phone}");
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'key'          => $apiKey,
            ])
                ->timeout(10)
                ->send('POST', $url, [
                    'body' => json_encode(['to' => [$phone], 'from' => $from, 'message' => $message], JSON_UNESCAPED_UNICODE),
                ]);
        } catch (\Throwable $e) {
            Log::error('SMSKUB request failed', ['phone' => $phone, 'error' => $e->getMessage()]);
            return false;
        }

        if (!$response->successful()) {
            Log::error('SMSKUB send error', ['phone' => $phone, 'status' => $response->status(), 'body' => $response->body()]);
            return false;
        }

        return true;
    }
}
