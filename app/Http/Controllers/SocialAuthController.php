<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\EmailService;
use App\Services\SocialLinkToken;
use App\Services\SocialLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * เข้าสู่ระบบด้วย Google / LINE โดยไม่ต้องจำรหัสผ่าน
 * - Google: อีเมลที่ Google ยืนยันแล้วต้องตรงกับ users.email
 * - LINE: ไม่ให้อีเมล ครั้งแรกต้องยืนยันผ่านลิงก์ทางอีเมลของบัญชีเดิม แล้วผูก LINE กับบัญชีนั้น ครั้งต่อไปกดปุ่มเดียว
 * - ไม่พบบัญชี: ไม่สร้างให้ ให้ติดต่อแอดมิน | แอดมิน/editor ใช้อีเมล+รหัสผ่านเท่านั้น
 */
class SocialAuthController extends Controller
{
    const ADMIN_CONTACT = 'LINE OA @bodhidhammayan';
    const SESSION_AUTH = 'social_auth';
    const SESSION_PENDING = 'social_pending';
    const PENDING_MINUTES = 15;

    private function en(): bool
    {
        return app()->getLocale() === 'en';
    }

    private function t(string $th, string $en): string
    {
        return $this->en() ? $en : $th;
    }

    private function fail(string $message)
    {
        return redirect()->route('login')->withErrors(['social' => $message]);
    }

    private function notFoundMessage(): string
    {
        return $this->t(
            'ไม่พบบัญชีผู้ใช้ที่ตรงกับบัญชีนี้ กรุณาติดต่อแอดมินที่ ' . self::ADMIN_CONTACT,
            'No account was found for this login. Please contact the admin at ' . self::ADMIN_CONTACT
        );
    }

    private function adminMessage(): string
    {
        return $this->t(
            'บัญชีนี้ต้องเข้าสู่ระบบด้วยอีเมลและรหัสผ่านเท่านั้น',
            'This account must sign in with email and password.'
        );
    }

    private function findUserByEmail(string $email): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [strtolower(trim($email))])->first();
    }

    private function loginAs(Request $request, User $user)
    {
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    public function redirect(Request $request, string $provider, SocialLogin $social)
    {
        abort_unless($social->enabled($provider), 404);

        $state = Str::random(40);
        $nonce = Str::random(32);
        $request->session()->put(self::SESSION_AUTH, compact('provider', 'state', 'nonce'));

        return redirect()->away($social->authorizeUrl($provider, $state, $nonce, route('auth.social.callback', $provider)));
    }

    public function callback(Request $request, string $provider, SocialLogin $social)
    {
        abort_unless($social->enabled($provider), 404);

        $saved = $request->session()->pull(self::SESSION_AUTH);
        $stateOk = is_array($saved)
            && ($saved['provider'] ?? null) === $provider
            && hash_equals((string) ($saved['state'] ?? ''), (string) $request->query('state', ''));

        if (!$stateOk || $request->filled('error') || !$request->filled('code')) {
            return $this->fail($this->t('เข้าสู่ระบบไม่สำเร็จ กรุณาลองใหม่อีกครั้ง', 'Sign-in failed. Please try again.'));
        }

        $identity = $social->identity($provider, (string) $request->query('code'), route('auth.social.callback', $provider), $saved['nonce']);
        if (!$identity) {
            return $this->fail($this->t('เข้าสู่ระบบไม่สำเร็จ กรุณาลองใหม่อีกครั้ง', 'Sign-in failed. Please try again.'));
        }

        if ($provider === 'google') {
            $user = $this->findUserByEmail((string) $identity['email']);
            if (!$user) {
                return $this->fail($this->notFoundMessage());
            }
            if (!$social->canLoginWithSocial($user)) {
                return $this->fail($this->adminMessage());
            }

            return $this->loginAs($request, $user);
        }

        // LINE: เคยผูกแล้ว → เข้าสู่ระบบได้เลย
        $linked = SocialAccount::where('provider', $provider)->where('provider_user_id', $identity['id'])->first();
        $user = $linked ? $linked->user : null;
        if ($user) {
            return $social->canLoginWithSocial($user) ? $this->loginAs($request, $user) : $this->fail($this->adminMessage());
        }

        // ยังไม่เคยผูก → เก็บผลไว้ในเซสชันชั่วคราว แล้วให้กรอกอีเมลเพื่อรับลิงก์ยืนยัน
        $request->session()->put(self::SESSION_PENDING, [
            'provider' => $provider,
            'id' => $identity['id'],
            'name' => $identity['name'],
            'exp' => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
        ]);

        return redirect()->route('auth.social.link.form');
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_PENDING);

        return is_array($pending) && ($pending['exp'] ?? 0) >= now()->timestamp ? $pending : null;
    }

    // หน้ากรอกอีเมลเพื่อรับลิงก์ผูกบัญชี LINE กับบัญชีเดิม
    public function linkForm(Request $request)
    {
        $pending = $this->pending($request);
        if (!$pending) {
            return $this->fail($this->t('หมดเวลา กรุณาเข้าสู่ระบบด้วย LINE อีกครั้ง', 'Timed out. Please sign in with LINE again.'));
        }

        return view('auth.social_link', ['name' => $pending['name']]);
    }

    // ส่งลิงก์ยืนยันไปที่อีเมลของบัญชีเดิม ตอบเหมือนกันทุกกรณี ไม่บอกว่าอีเมลนั้นมีบัญชีหรือไม่
    public function sendLink(Request $request, SocialLogin $social, SocialLinkToken $tokens)
    {
        $pending = $this->pending($request);
        if (!$pending) {
            return $this->fail($this->t('หมดเวลา กรุณาเข้าสู่ระบบด้วย LINE อีกครั้ง', 'Timed out. Please sign in with LINE again.'));
        }

        $data = $request->validate(['email' => 'required|email|max:191']);

        $user = $this->findUserByEmail($data['email']);
        if ($user && $social->canLoginWithSocial($user)) {
            try {
                $token = $tokens->encode($user->id, $pending['provider'], $pending['id'], (string) $pending['name']);
                $html = view('emails.social_link', [
                    'name' => $user->name,
                    'providerName' => (string) $pending['name'],
                    'url' => route('auth.social.link.confirm', ['token' => $token]),
                    'minutes' => SocialLinkToken::TTL_MINUTES,
                    'en' => $this->en(),
                ])->render();

                (new EmailService())->sendemail(
                    $html,
                    $user->email,
                    $this->t('ยืนยันการผูกบัญชี LINE', 'Confirm linking your LINE account')
                );
            } catch (\Throwable $e) {
                Log::error('Social link email failed: ' . $e->getMessage());
            }
        }

        $request->session()->forget(self::SESSION_PENDING);

        return redirect()->route('login')->with('social_status', $this->t(
            'หากอีเมลนี้มีบัญชีในระบบ เราได้ส่งลิงก์ยืนยันไปให้แล้ว (ลิงก์มีอายุ ' . SocialLinkToken::TTL_MINUTES . ' นาที) หากไม่ได้รับอีเมล กรุณาติดต่อแอดมินที่ ' . self::ADMIN_CONTACT,
            'If an account exists for this email, we have sent a confirmation link (valid for ' . SocialLinkToken::TTL_MINUTES . ' minutes). If you do not receive it, please contact the admin at ' . self::ADMIN_CONTACT
        ));
    }

    // เปิดจากลิงก์ในอีเมล: แสดงหน้ายืนยันก่อน (ไม่ผูกทันที กันคนอื่นกรอกอีเมลของเราแล้วหลอกให้กดลิงก์)
    public function confirmForm(Request $request, string $token, SocialLinkToken $tokens)
    {
        $data = $tokens->decode($token);
        $user = $data ? User::find($data['user_id']) : null;
        if (!$user) {
            return $this->fail($this->t('ลิงก์ไม่ถูกต้องหรือหมดอายุ กรุณาเข้าสู่ระบบด้วย LINE ใหม่', 'This link is invalid or has expired. Please sign in with LINE again.'));
        }

        return view('auth.social_confirm', [
            'token' => $token,
            'providerName' => $data['display_name'],
            'email' => $user->email,
        ]);
    }

    public function confirm(Request $request, SocialLogin $social, SocialLinkToken $tokens)
    {
        $request->validate(['token' => 'required|string|max:2000']);

        $data = $tokens->decode($request->input('token'));
        $user = $data ? User::find($data['user_id']) : null;
        if (!$user || !in_array($data['provider'], SocialLogin::PROVIDERS, true)) {
            return $this->fail($this->t('ลิงก์ไม่ถูกต้องหรือหมดอายุ กรุณาเข้าสู่ระบบด้วย LINE ใหม่', 'This link is invalid or has expired. Please sign in with LINE again.'));
        }
        if (!$social->canLoginWithSocial($user)) {
            return $this->fail($this->adminMessage());
        }

        $existing = SocialAccount::where('provider', $data['provider'])->where('provider_user_id', $data['provider_user_id'])->first();
        if ($existing && (int) $existing->user_id !== (int) $user->id) {
            return $this->fail($this->t('บัญชี LINE นี้ผูกกับผู้ใช้อื่นแล้ว กรุณาติดต่อแอดมินที่ ' . self::ADMIN_CONTACT, 'This LINE account is already linked to another user. Please contact the admin at ' . self::ADMIN_CONTACT));
        }

        SocialAccount::firstOrCreate(
            ['provider' => $data['provider'], 'provider_user_id' => $data['provider_user_id']],
            ['user_id' => $user->id, 'display_name' => $data['display_name']]
        );
        Log::info("Social account linked: user {$user->id} ({$data['provider']})");

        return $this->loginAs($request, $user);
    }
}
