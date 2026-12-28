<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\SocialLogin;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    private const REDIRECT = 'https://apply.example.org/auth/google/callback';

    private function social(): SocialLogin
    {
        return new SocialLogin([
            'google' => ['client_id' => 'gid', 'client_secret' => 'gsec'],
            'line' => ['client_id' => 'lid', 'client_secret' => 'lsec'],
        ]);
    }

    public function test_providers_are_off_without_config(): void
    {
        Http::fake();
        $off = new SocialLogin([]);

        $this->assertSame([], $off->enabledProviders());
        $this->assertNull($off->identity('google', 'code', self::REDIRECT, 'n'));
        Http::assertNothingSent();
        $this->assertSame(['google', 'line'], $this->social()->enabledProviders());
        $this->assertSame(['line'], (new SocialLogin(['line' => ['client_id' => 'a', 'client_secret' => 'b']]))->enabledProviders());
    }

    public function test_admin_and_editor_cannot_use_social_login(): void
    {
        $user = new User();
        $this->assertTrue($this->social()->canLoginWithSocial($user));

        $admin = new User();
        $admin->admin = 1;
        $this->assertFalse($this->social()->canLoginWithSocial($admin));

        $editor = new User();
        $editor->editor = 1;
        $this->assertFalse($this->social()->canLoginWithSocial($editor));
    }

    public function test_authorize_url_carries_state_nonce_and_scopes(): void
    {
        $url = $this->social()->authorizeUrl('google', 'ST', 'NO', self::REDIRECT);
        parse_str(parse_url($url, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith(SocialLogin::GOOGLE_AUTH, $url);
        $this->assertSame('ST', $q['state']);
        $this->assertSame('NO', $q['nonce']);
        $this->assertSame('openid email profile', $q['scope']);

        $line = $this->social()->authorizeUrl('line', 'ST', 'NO', self::REDIRECT);
        $this->assertStringStartsWith(SocialLogin::LINE_AUTH, $line);
        $this->assertStringContainsString('scope=openid+profile', $line);
    }

    private function googleClaims(array $override = []): array
    {
        return array_merge([
            'iss' => 'https://accounts.google.com', 'aud' => 'gid', 'sub' => 'G1', 'nonce' => 'NO',
            'email' => 'Somchai@Example.com', 'email_verified' => 'true', 'name' => 'Somchai Jai',
            'given_name' => 'Somchai', 'family_name' => 'Jai',
        ], $override);
    }

    private function fakeGoogle(array $claims): void
    {
        Http::fake([
            SocialLogin::GOOGLE_TOKEN => Http::response(['id_token' => 'idt'], 200),
            SocialLogin::GOOGLE_TOKENINFO . '*' => Http::response($claims, 200),
        ]);
    }

    public function test_google_identity_returns_lowercase_verified_email(): void
    {
        $this->fakeGoogle($this->googleClaims());

        $this->assertSame(
            ['id' => 'G1', 'email' => 'somchai@example.com', 'name' => 'Somchai Jai', 'given_name' => 'Somchai', 'family_name' => 'Jai'],
            $this->social()->identity('google', 'code', self::REDIRECT, 'NO')
        );
    }

    public function test_google_identity_rejects_wrong_audience_nonce_or_unverified_email(): void
    {
        foreach ([['aud' => 'other'], ['nonce' => 'bad'], ['email_verified' => 'false'], ['iss' => 'https://evil.example']] as $override) {
            $this->fakeGoogle($this->googleClaims($override));
            $this->assertNull($this->social()->identity('google', 'code', self::REDIRECT, 'NO'), json_encode($override));
        }
    }

    public function test_line_identity_has_no_email(): void
    {
        Http::fake([
            SocialLogin::LINE_TOKEN => Http::response(['id_token' => 'idt'], 200),
            SocialLogin::LINE_VERIFY => Http::response(['sub' => 'U9', 'name' => 'Somchai'], 200),
        ]);

        $this->assertSame(
            ['id' => 'U9', 'email' => null, 'name' => 'Somchai', 'given_name' => '', 'family_name' => ''],
            $this->social()->identity('line', 'code', self::REDIRECT, 'NO')
        );
        Http::assertSent(fn($r) => $r->url() === SocialLogin::LINE_VERIFY && $r['nonce'] === 'NO' && $r['client_id'] === 'lid');
    }

    public function test_failed_token_exchange_returns_null(): void
    {
        Http::fake([SocialLogin::GOOGLE_TOKEN => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->assertNull($this->social()->identity('google', 'code', self::REDIRECT, 'NO'));
    }
}
