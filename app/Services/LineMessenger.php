<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * LINE Official Account: ส่งข้อความหาผู้สมัครที่ผูกบัญชีแล้ว + ตรวจตัวตนตอนผูกบัญชี (LINE Login / LIFF)
 * ไม่ได้ตั้งค่าใน .env (services.line) = ปิดฟีเจอร์ทั้งหมด และทุกเมธอดไม่ throw
 */
class LineMessenger
{
    const PUSH_URL = 'https://api.line.me/v2/bot/message/push';
    const VERIFY_URL = 'https://api.line.me/oauth2/v2.1/verify';
    const MAX_TEXT = 5000;

    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('services.line', []);
    }

    private function value(string $key): string
    {
        return trim((string) ($this->config[$key] ?? ''));
    }

    // ส่งข้อความได้ (มี channel access token)
    public function canPush(): bool
    {
        return $this->value('channel_access_token') !== '';
    }

    // เปิดให้ผู้สมัครผูกบัญชีได้ (ต้องครบทั้ง token, LINE Login channel และ LIFF app)
    public function canLink(): bool
    {
        return $this->canPush() && $this->value('login_channel_id') !== '' && $this->value('liff_id') !== '';
    }

    /** ลิงก์เปิด LIFF เพื่อผูกบัญชี LINE กับสมาชิกคนนี้ (null = ปิดฟีเจอร์) */
    public function linkUrl(?Member $member, ?LineLinkToken $tokens = null): ?string
    {
        if (!$member || !$member->id || !$this->canLink()) {
            return null;
        }

        $token = ($tokens ?? new LineLinkToken())->encode((int) $member->id);

        return 'https://liff.line.me/' . $this->value('liff_id') . '?t=' . urlencode($token);
    }

    public function push(string $lineUserId, string $text): bool
    {
        if (!$this->canPush() || $lineUserId === '' || trim($text) === '') {
            return false;
        }

        try {
            $response = Http::withToken($this->value('channel_access_token'))
                ->timeout(10)
                ->post(self::PUSH_URL, [
                    'to' => $lineUserId,
                    'messages' => [['type' => 'text', 'text' => mb_substr($text, 0, self::MAX_TEXT)]],
                ]);

            if (!$response->successful()) {
                // เช่น ผู้ใช้บล็อก/ยังไม่ได้เพิ่มเพื่อน OA, โควตาข้อความหมด
                Log::warning('LINE push failed: HTTP ' . $response->status() . ' ' . $response->body());
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('LINE push error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * ตรวจ ID token จาก LIFF กับ LINE แล้วคืน LINE user id (sub) ของผู้ใช้ (null = ไม่ถูกต้อง)
     * user id นี้เป็นค่าเดียวกับที่ใช้ส่งข้อความ เมื่อ LINE Login channel กับ Messaging API channel อยู่ใน provider เดียวกัน
     */
    public function verifyIdToken(string $idToken): ?string
    {
        if ($this->value('login_channel_id') === '' || $idToken === '') {
            return null;
        }

        try {
            $response = Http::asForm()->timeout(10)->post(self::VERIFY_URL, [
                'id_token' => $idToken,
                'client_id' => $this->value('login_channel_id'),
            ]);

            if (!$response->successful()) {
                return null;
            }

            $sub = trim((string) $response->json('sub'));

            return $sub !== '' ? $sub : null;
        } catch (\Throwable $e) {
            Log::warning('LINE verify error: ' . $e->getMessage());
            return null;
        }
    }
}
