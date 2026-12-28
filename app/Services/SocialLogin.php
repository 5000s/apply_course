<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * เข้าสู่ระบบด้วย Google / LINE (OAuth 2.0 / OpenID Connect แบบ authorization code) เรียก REST API ตรง ไม่ใช้ไลบรารีเพิ่ม
 * ไม่ตั้งค่า client id/secret ใน .env (services.social_login) = ผู้ให้บริการนั้นปิดอยู่ ทุกเมธอดไม่ throw
 */
class SocialLogin
{
    const PROVIDERS = ['google', 'line'];

    const GOOGLE_AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';
    const GOOGLE_TOKEN = 'https://oauth2.googleapis.com/token';
    const GOOGLE_TOKENINFO = 'https://oauth2.googleapis.com/tokeninfo';
    const LINE_AUTH = 'https://access.line.me/oauth2/v2.1/authorize';
    const LINE_TOKEN = 'https://api.line.me/oauth2/v2.1/token';
    const LINE_VERIFY = 'https://api.line.me/oauth2/v2.1/verify';

    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('services.social_login', []);
    }

    private function value(string $provider, string $key): string
    {
        return trim((string) ($this->config[$provider][$key] ?? ''));
    }

    public function enabled(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true)
            && $this->value($provider, 'client_id') !== ''
            && $this->value($provider, 'client_secret') !== '';
    }

    /** @return string[] ผู้ให้บริการที่ตั้งค่าครบแล้ว */
    public function enabledProviders(): array
    {
        return array_values(array_filter(self::PROVIDERS, fn($p) => $this->enabled($p)));
    }

    /** แอดมิน/editor ต้องเข้าสู่ระบบด้วยอีเมลและรหัสผ่านเท่านั้น */
    public function canLoginWithSocial(User $user): bool
    {
        return (int) $user->admin !== 1 && (int) $user->editor !== 1;
    }

    public function authorizeUrl(string $provider, string $state, string $nonce, string $redirectUri): string
    {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->value($provider, 'client_id'),
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'nonce' => $nonce,
            'scope' => $provider === 'google' ? 'openid email profile' : 'openid profile',
        ];

        if ($provider === 'google') {
            $params['prompt'] = 'select_account';
        }

        return ($provider === 'google' ? self::GOOGLE_AUTH : self::LINE_AUTH) . '?' . http_build_query($params);
    }

    /**
     * แลก code เป็นข้อมูลผู้ใช้ที่ผู้ให้บริการยืนยันแล้ว
     *
     * @return array{id: string, email: ?string, name: string, given_name: string, family_name: string}|null null = ไม่สำเร็จ/ตรวจไม่ผ่าน
     */
    public function identity(string $provider, string $code, string $redirectUri, string $nonce): ?array
    {
        if (!$this->enabled($provider) || $code === '') {
            return null;
        }

        try {
            return $provider === 'google'
                ? $this->googleIdentity($code, $redirectUri, $nonce)
                : $this->lineIdentity($code, $redirectUri, $nonce);
        } catch (\Throwable $e) {
            Log::warning("Social login ({$provider}) error: " . $e->getMessage());
            return null;
        }
    }

    private function googleIdentity(string $code, string $redirectUri, string $nonce): ?array
    {
        $token = Http::asForm()->timeout(10)->post(self::GOOGLE_TOKEN, [
            'code' => $code,
            'client_id' => $this->value('google', 'client_id'),
            'client_secret' => $this->value('google', 'client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        $idToken = $token->successful() ? (string) $token->json('id_token') : '';
        if ($idToken === '') {
            return null;
        }

        // Google ตรวจลายเซ็นและวันหมดอายุของ ID token ให้ เราตรวจผู้รับ ผู้ออก nonce และการยืนยันอีเมล
        $info = Http::timeout(10)->get(self::GOOGLE_TOKENINFO, ['id_token' => $idToken]);
        if (!$info->successful()) {
            return null;
        }

        $claims = $info->json();
        $issuerOk = in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true);
        $verified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (($claims['aud'] ?? '') !== $this->value('google', 'client_id') || !$issuerOk
            || !hash_equals($nonce, (string) ($claims['nonce'] ?? '')) || !$verified
            || trim((string) ($claims['sub'] ?? '')) === '' || trim((string) ($claims['email'] ?? '')) === '') {
            return null;
        }

        return [
            'id' => (string) $claims['sub'],
            'email' => strtolower(trim((string) $claims['email'])),
            'name' => (string) ($claims['name'] ?? ''),
            'given_name' => (string) ($claims['given_name'] ?? ''),
            'family_name' => (string) ($claims['family_name'] ?? ''),
        ];
    }

    private function lineIdentity(string $code, string $redirectUri, string $nonce): ?array
    {
        $token = Http::asForm()->timeout(10)->post(self::LINE_TOKEN, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $this->value('line', 'client_id'),
            'client_secret' => $this->value('line', 'client_secret'),
        ]);

        $idToken = $token->successful() ? (string) $token->json('id_token') : '';
        if ($idToken === '') {
            return null;
        }

        $verify = Http::asForm()->timeout(10)->post(self::LINE_VERIFY, [
            'id_token' => $idToken,
            'client_id' => $this->value('line', 'client_id'),
            'nonce' => $nonce,
        ]);
        if (!$verify->successful() || trim((string) $verify->json('sub')) === '') {
            return null;
        }

        return [
            'id' => (string) $verify->json('sub'),
            'email' => null, // LINE ไม่ส่งอีเมลมาให้ (ต้องขอสิทธิ์พิเศษ) จึงเชื่อมกับบัญชีเดิมผ่านลิงก์ทางอีเมล
            'name' => (string) $verify->json('name'),
            'given_name' => '',
            'family_name' => '',
        ];
    }
}
