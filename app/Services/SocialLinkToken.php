<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;

/**
 * โทเคนในลิงก์ยืนยันทางอีเมล เพื่อผูกบัญชี LINE (ครั้งแรก) กับผู้ใช้เดิม
 * เข้ารหัสด้วยคีย์ของแอป อายุสั้น แก้ไขหรือเดา user/provider id ไม่ได้
 */
class SocialLinkToken
{
    const TTL_MINUTES = 30;

    private ?Encrypter $encrypter;

    public function __construct(?Encrypter $encrypter = null)
    {
        $this->encrypter = $encrypter;
    }

    private function crypt(): Encrypter
    {
        return $this->encrypter ?? app('encrypter');
    }

    public function encode(int $userId, string $provider, string $providerUserId, string $displayName = '', ?Carbon $now = null): string
    {
        $now = $now ?? Carbon::now();

        return $this->crypt()->encrypt([
            'u' => $userId,
            'p' => $provider,
            's' => $providerUserId,
            'n' => $displayName,
            'exp' => $now->copy()->addMinutes(self::TTL_MINUTES)->timestamp,
        ]);
    }

    /** @return array{user_id: int, provider: string, provider_user_id: string, display_name: string}|null */
    public function decode(?string $token, ?Carbon $now = null): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $data = $this->crypt()->decrypt($token);
        } catch (DecryptException $e) {
            return null;
        }

        if (!is_array($data) || !isset($data['u'], $data['p'], $data['s'], $data['exp'])
            || (int) $data['u'] <= 0 || $data['p'] === '' || $data['s'] === '') {
            return null;
        }

        if (($now ?? Carbon::now())->timestamp > (int) $data['exp']) {
            return null;
        }

        return [
            'user_id' => (int) $data['u'],
            'provider' => (string) $data['p'],
            'provider_user_id' => (string) $data['s'],
            'display_name' => (string) ($data['n'] ?? ''),
        ];
    }

    /**
     * โทเคนสมัครผู้ใช้ใหม่ (ศิษย์ใหม่ที่เข้าด้วย LINE): ยืนยันอีเมลแล้วจึงสร้างบัญชี + ผูก LINE
     */
    public function encodeSignup(string $provider, string $providerUserId, string $displayName, string $email, string $name, string $surname, ?Carbon $now = null): string
    {
        $now = $now ?? Carbon::now();

        return $this->crypt()->encrypt([
            'type' => 'signup',
            'p' => $provider,
            's' => $providerUserId,
            'n' => $displayName,
            'email' => strtolower(trim($email)),
            'fn' => $name,
            'ln' => $surname,
            'exp' => $now->copy()->addMinutes(self::TTL_MINUTES)->timestamp,
        ]);
    }

    /** @return array{provider: string, provider_user_id: string, display_name: string, email: string, name: string, surname: string}|null */
    public function decodeSignup(?string $token, ?Carbon $now = null): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $data = $this->crypt()->decrypt($token);
        } catch (DecryptException $e) {
            return null;
        }

        if (!is_array($data) || ($data['type'] ?? '') !== 'signup' || !isset($data['p'], $data['s'], $data['email'], $data['fn'], $data['ln'], $data['exp'])
            || $data['p'] === '' || $data['s'] === '' || $data['email'] === '') {
            return null;
        }

        if (($now ?? Carbon::now())->timestamp > (int) $data['exp']) {
            return null;
        }

        return [
            'provider' => (string) $data['p'],
            'provider_user_id' => (string) $data['s'],
            'display_name' => (string) ($data['n'] ?? ''),
            'email' => (string) $data['email'],
            'name' => (string) $data['fn'],
            'surname' => (string) $data['ln'],
        ];
    }

    /**
     * โทเคนเข้าสู่ระบบด้วยลิงก์ทางอีเมล (ไม่มี Google/LINE เกี่ยวข้อง) ใช้ได้ครั้งเดียว ตัวควบคุมเป็นผู้จำว่าใช้แล้ว
     */
    public function encodeLogin(int $userId, ?Carbon $now = null): string
    {
        $now = $now ?? Carbon::now();

        return $this->crypt()->encrypt([
            'type' => 'login',
            'u' => $userId,
            'jti' => bin2hex(random_bytes(8)),
            'exp' => $now->copy()->addMinutes(self::TTL_MINUTES)->timestamp,
        ]);
    }

    /** @return array{user_id: int, id: string}|null */
    public function decodeLogin(?string $token, ?Carbon $now = null): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $data = $this->crypt()->decrypt($token);
        } catch (DecryptException $e) {
            return null;
        }

        if (!is_array($data) || ($data['type'] ?? '') !== 'login' || !isset($data['u'], $data['jti'], $data['exp'])
            || (int) $data['u'] <= 0 || $data['jti'] === '') {
            return null;
        }

        if (($now ?? Carbon::now())->timestamp > (int) $data['exp']) {
            return null;
        }

        return ['user_id' => (int) $data['u'], 'id' => (string) $data['jti']];
    }
}
