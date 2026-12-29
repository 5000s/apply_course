<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\SocialAccount;
use App\Services\MemberAccount;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\EmailService;
use App\Services\SocialLinkToken;
use App\Services\SocialLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * เข้าสู่ระบบด้วย Google / LINE โดยไม่ต้องจำรหัสผ่าน
 * - Google: อีเมลที่ Google ยืนยันแล้วต้องตรงกับ users.email
 * - LINE: ไม่ให้อีเมล ครั้งแรกต้องยืนยันผ่านลิงก์ทางอีเมลของบัญชีเดิม แล้วผูก LINE กับบัญชีนั้น ครั้งต่อไปกดปุ่มเดียว
 * - ไม่พบบัญชี: ถามว่าเป็นศิษย์ใหม่หรือศิษย์เก่า
 *     ศิษย์ใหม่ → สร้างบัญชี (Google: อีเมลที่ยืนยันแล้ว / LINE: ยืนยันอีเมลผ่านลิงก์) แล้วไปหน้ากรอกข้อมูลส่วนตัว (member.create)
 *     ศิษย์เก่า → กรอกอีเมลเพื่อรับลิงก์ยืนยัน แล้วผูก Google/LINE กับบัญชีเดิม
 * - หน้า login ไม่มีช่องรหัสผ่านแล้ว: ศิษย์เข้าด้วย Google / LINE / ลิงก์ที่ส่งทางอีเมล (ใช้ได้ครั้งเดียว)
 * - แอดมิน/editor ใช้อีเมล+รหัสผ่านเท่านั้น ที่ /staff/login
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

    private function adminMessage(): string
    {
        return $this->t(
            'บัญชีนี้ต้องเข้าสู่ระบบด้วยอีเมลและรหัสผ่านที่หน้าสำหรับเจ้าหน้าที่ (' . url('/staff/login') . ')',
            'This account must sign in with email and password on the staff page (' . url('/staff/login') . ').'
        );
    }

    private function findUserByEmail(string $email): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [strtolower(trim($email))])->first();
    }

    // ทุกทางเข้าสู่ระบบที่นี่พิสูจน์แล้วว่าเป็นเจ้าของอีเมล (Google ยืนยัน / ลิงก์ทางอีเมล / ผูกผ่านลิงก์) จึงถือว่ายืนยันอีเมลแล้ว
    // ไม่เช่นนั้นผู้ใช้เดิมที่ email_verified_at ว่างจะติด middleware verified ที่หน้า member.create
    private function markVerified(User $user): void
    {
        if (!$user->email_verified_at) {
            $user->email_verified_at = now();
            $user->save();
        }
    }

    private function loginAs(Request $request, User $user)
    {
        $this->markVerified($user);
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
            // เคยผูก Google นี้กับบัญชีแล้ว (เช่น ศิษย์เก่าที่ใช้ Google คนละอีเมลกับที่สมัครไว้) → เข้าบัญชีนั้น
            $linked = SocialAccount::where('provider', $provider)->where('provider_user_id', $identity['id'])->first();
            $user = $linked ? $linked->user : $this->findUserByEmail((string) $identity['email']);
            if (!$user) {
                return $this->startPending($request, $provider, $identity);
            }
            if (!$social->canLoginWithSocial($user)) {
                return $this->fail($this->adminMessage());
            }
            // จับคู่ด้วยอีเมลได้ (Google ยืนยันอีเมลแล้ว) → ผูก Google ID ไว้เลย ครั้งต่อไปยังเข้าได้แม้ศิษย์เปลี่ยนอีเมลในโปรไฟล์
            if (!$linked) {
                $this->bindSocial($user, $provider, (string) $identity['id'], (string) $identity['name']);
            }

            return $this->loginAs($request, $user);
        }

        // LINE: เคยผูกแล้ว → เข้าสู่ระบบได้เลย
        $linked = SocialAccount::where('provider', $provider)->where('provider_user_id', $identity['id'])->first();
        $user = $linked ? $linked->user : null;
        if ($user) {
            return $social->canLoginWithSocial($user) ? $this->loginAs($request, $user) : $this->fail($this->adminMessage());
        }

        // ยังไม่เคยผูก → ถามว่าเป็นศิษย์ใหม่หรือศิษย์เก่า
        return $this->startPending($request, $provider, $identity);
    }

    // เก็บผลจากผู้ให้บริการไว้ในเซสชันชั่วคราว แล้วไปหน้าถามว่าเป็นศิษย์ใหม่หรือศิษย์เก่า
    private function startPending(Request $request, string $provider, array $identity)
    {
        $request->session()->put(self::SESSION_PENDING, [
            'provider' => $provider,
            'id' => $identity['id'],
            'name' => $identity['name'],
            'email' => $identity['email'],
            'given_name' => $identity['given_name'] ?? '',
            'family_name' => $identity['family_name'] ?? '',
            'exp' => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
        ]);

        return redirect()->route('auth.social.choose');
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_PENDING);

        return is_array($pending) && ($pending['exp'] ?? 0) >= now()->timestamp ? $pending : null;
    }

    private function timedOut()
    {
        return $this->fail($this->t('หมดเวลา กรุณาเข้าสู่ระบบอีกครั้ง', 'Timed out. Please sign in again.'));
    }

    // ถามว่าเป็นศิษย์ใหม่หรือศิษย์เก่า
    public function choose(Request $request)
    {
        $pending = $this->pending($request);

        return $pending ? view('auth.social_choose', ['provider' => $pending['provider'], 'name' => $pending['name']]) : $this->timedOut();
    }

    // ศิษย์เก่า: กรอกอีเมลเพื่อรับลิงก์ยืนยัน แล้วผูกบัญชี Google/LINE นี้กับบัญชีเดิม
    public function existingStudent(Request $request)
    {
        if (!$this->pending($request)) {
            return $this->timedOut();
        }

        return redirect()->route('auth.social.link.form');
    }

    // ศิษย์ใหม่: กรอกชื่อ-นามสกุล (+ อีเมลสำหรับ LINE) เพื่อสร้างบัญชี แล้วไปหน้ากรอกข้อมูลส่วนตัว
    public function newStudentForm(Request $request)
    {
        $pending = $this->pending($request);
        if (!$pending) {
            return $this->timedOut();
        }

        return view('auth.social_new', [
            'provider' => $pending['provider'],
            'email' => $pending['email'],
            'givenName' => $pending['given_name'] ?? '',
            'familyName' => $pending['family_name'] ?? '',
        ]);
    }

    private function createStudent(string $name, string $surname, string $email): User
    {
        $user = new User();
        $user->name = $name;
        $user->surname = $surname;
        $user->email = strtolower(trim($email));
        $user->role = 'student';
        $user->password = Hash::make(Str::random(40)); // ไม่ใช้รหัสผ่าน: ตั้งภายหลังได้ด้วย "ลืมรหัสผ่าน"
        $user->email_verified_at = now(); // อีเมลผ่านการยืนยันแล้ว (Google ยืนยัน / LINE ยืนยันผ่านลิงก์) หน้า member.create ต้องการ verified
        $user->save();

        return $user;
    }

    // มีสมาชิกชื่อ-นามสกุลเดียวกันอยู่แล้วหรือไม่ (กันศิษย์เก่าที่กด "ศิษย์ใหม่" ผิด แล้วได้บัญชี/ประวัติซ้ำ)
    private function sameNameMemberExists(string $name, string $surname): bool
    {
        $name = MemberAccount::stripTitle(trim($name));

        return Member::query()
            ->excludeTemp()
            ->where(function ($q) {
                $q->whereNull('is_delete')->orWhere('is_delete', 0);
            })
            ->where('surname', trim($surname))
            ->where('name', 'like', '%' . $name)
            ->exists();
    }

    private function duplicateNameResponse()
    {
        return back()->withInput()->withErrors(['name' => $this->t(
            'พบชื่อและนามสกุลนี้ในระบบแล้ว หากท่านเคยสมัครหรือเข้าคอร์สมาก่อน กรุณากลับไปเลือก "ยืนยันอีเมลเพื่อค้นหาบัญชีเดิม" หรือติดต่อแอดมินที่ ' . self::ADMIN_CONTACT . ' (หากเป็นคนละคน กรุณาติดต่อแอดมินเช่นกัน)',
            'This name already exists in our records. If you have applied or attended before, please go back and choose "Confirm your email to find your account", or contact the admin at ' . self::ADMIN_CONTACT . ' (if you are a different person, please contact the admin as well).'
        )]);
    }

    private function bindSocial(User $user, string $provider, string $providerUserId, string $displayName): void
    {
        SocialAccount::firstOrCreate(
            ['provider' => $provider, 'provider_user_id' => $providerUserId],
            ['user_id' => $user->id, 'display_name' => $displayName]
        );
    }

    // ศิษย์ใหม่ที่เข้าด้วย Google: อีเมลถูกยืนยันโดย Google แล้ว สร้างบัญชีได้ทันที
    public function newStudentGoogle(Request $request)
    {
        $pending = $this->pending($request);
        if (!$pending || $pending['provider'] !== 'google' || empty($pending['email'])) {
            return $this->timedOut();
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
        ]);

        // ชื่อซ้ำกับสมาชิกเดิม (และอีเมลนี้ยังไม่มีบัญชี) → ไม่สร้างบัญชีใหม่ ให้ไปทางศิษย์เก่าหรือติดต่อแอดมิน
        if (!$this->findUserByEmail($pending['email']) && $this->sameNameMemberExists($data['name'], $data['surname'])) {
            return $this->duplicateNameResponse();
        }

        $request->session()->forget(self::SESSION_PENDING);

        // มีบัญชีอีเมลนี้อยู่แล้ว (สร้างระหว่างที่รอ) → ใช้บัญชีเดิม ไม่สร้างซ้ำ
        $user = $this->findUserByEmail($pending['email']);
        if ($user && !app(SocialLogin::class)->canLoginWithSocial($user)) {
            return $this->fail($this->adminMessage());
        }

        $created = false;
        if (!$user) {
            $user = $this->createStudent($data['name'], $data['surname'], $pending['email']);
            $created = true;
        }
        $this->bindSocial($user, 'google', $pending['id'], (string) $pending['name']);

        return $this->loginThenProfile($request, $user, $created);
    }

    // ศิษย์ใหม่ที่เข้าด้วย LINE: ต้องยืนยันอีเมลผ่านลิงก์ก่อนจึงสร้างบัญชี ตอบเหมือนกันทุกกรณี
    public function newStudentLine(Request $request, SocialLogin $social, SocialLinkToken $tokens)
    {
        $pending = $this->pending($request);
        if (!$pending || $pending['provider'] !== 'line') {
            return $this->timedOut();
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:191',
        ]);

        $existing = $this->findUserByEmail($data['email']);
        if (!$existing && $this->sameNameMemberExists($data['name'], $data['surname'])) {
            return $this->duplicateNameResponse();
        }
        if (!$existing || $social->canLoginWithSocial($existing)) {
            try {
                $token = $tokens->encodeSignup('line', $pending['id'], (string) $pending['name'], $data['email'], $data['name'], $data['surname']);
                $html = view('emails.social_link', [
                    'name' => $data['name'],
                    'providerName' => (string) $pending['name'],
                    'url' => route('auth.social.signup.confirm', ['token' => $token]),
                    'minutes' => SocialLinkToken::TTL_MINUTES,
                    'en' => $this->en(),
                    'signup' => true,
                ])->render();

                (new EmailService())->sendemail(
                    $html,
                    $data['email'],
                    $this->t('ยืนยันอีเมลเพื่อเริ่มใช้งาน', 'Confirm your email to get started')
                );
            } catch (\Throwable $e) {
                Log::error('Social signup email failed: ' . $e->getMessage());
            }
        }

        $request->session()->forget(self::SESSION_PENDING);

        return redirect()->route('login')->with('social_status', $this->t(
            'เราได้ส่งลิงก์ยืนยันไปที่อีเมลของท่านแล้ว (ลิงก์มีอายุ ' . SocialLinkToken::TTL_MINUTES . ' นาที) หากไม่ได้รับอีเมล กรุณาติดต่อแอดมินที่ ' . self::ADMIN_CONTACT,
            'We have sent a confirmation link to your email (valid for ' . SocialLinkToken::TTL_MINUTES . ' minutes). If you do not receive it, please contact the admin at ' . self::ADMIN_CONTACT
        ));
    }

    public function signupConfirmForm(Request $request, string $token, SocialLinkToken $tokens)
    {
        $data = $tokens->decodeSignup($token);
        if (!$data) {
            return $this->fail($this->t('ลิงก์ไม่ถูกต้องหรือหมดอายุ กรุณาเข้าสู่ระบบด้วย LINE ใหม่', 'This link is invalid or has expired. Please sign in with LINE again.'));
        }

        return view('auth.social_signup_confirm', [
            'token' => $token,
            'providerName' => $data['display_name'],
            'email' => $data['email'],
            'fullName' => trim($data['name'] . ' ' . $data['surname']),
        ]);
    }

    public function signupConfirm(Request $request, SocialLogin $social, SocialLinkToken $tokens)
    {
        $request->validate(['token' => 'required|string|max:2000']);

        $data = $tokens->decodeSignup($request->input('token'));
        if (!$data || !in_array($data['provider'], SocialLogin::PROVIDERS, true)) {
            return $this->fail($this->t('ลิงก์ไม่ถูกต้องหรือหมดอายุ กรุณาเข้าสู่ระบบด้วย LINE ใหม่', 'This link is invalid or has expired. Please sign in with LINE again.'));
        }

        $existingLink = SocialAccount::where('provider', $data['provider'])->where('provider_user_id', $data['provider_user_id'])->first();

        $user = $this->findUserByEmail($data['email']);
        if ($user && !$social->canLoginWithSocial($user)) {
            return $this->fail($this->adminMessage());
        }
        if ($existingLink && (!$user || (int) $existingLink->user_id !== (int) $user->id)) {
            return $this->fail($this->t('บัญชี LINE นี้ผูกกับผู้ใช้อื่นแล้ว กรุณาติดต่อแอดมินที่ ' . self::ADMIN_CONTACT, 'This LINE account is already linked to another user. Please contact the admin at ' . self::ADMIN_CONTACT));
        }

        // อีเมลนี้มีบัญชีอยู่แล้ว (ผู้ใช้พิสูจน์ว่าเป็นเจ้าของอีเมลแล้ว) → ผูก LINE กับบัญชีเดิม ไม่สร้างซ้ำ
        $created = false;
        if (!$user) {
            $user = $this->createStudent($data['name'], $data['surname'], $data['email']);
            $created = true;
        }
        $this->bindSocial($user, $data['provider'], $data['provider_user_id'], $data['display_name']);
        Log::info("Social signup: user {$user->id} ({$data['provider']}), created=" . ($created ? 'yes' : 'no'));

        return $this->loginThenProfile($request, $user, $created);
    }

    // เข้าสู่ระบบแล้วพาศิษย์ใหม่ไปกรอกข้อมูลส่วนตัว (ผู้ใช้เดิมไปหน้าปกติ)
    private function loginThenProfile(Request $request, User $user, bool $created)
    {
        $this->markVerified($user);
        Auth::login($user, true);
        $request->session()->regenerate();

        return $created
            ? redirect()->route('member.create')
            : redirect()->intended(RouteServiceProvider::HOME);
    }

    // หน้ากรอกอีเมลเพื่อรับลิงก์ผูกบัญชี LINE กับบัญชีเดิม
    public function linkForm(Request $request)
    {
        // มี pending = มาจาก Google/LINE ที่ยังไม่พบบัญชี | ไม่มี = เข้าสู่ระบบด้วยอีเมลจากหน้า login
        $pending = $this->pending($request);

        return view('auth.social_link', [
            'name' => $pending['name'] ?? null,
            'provider' => $pending['provider'] ?? null,
        ]);
    }

    // ส่งลิงก์ยืนยันไปที่อีเมลของบัญชีเดิม ตอบเหมือนกันทุกกรณี ไม่บอกว่าอีเมลนั้นมีบัญชีหรือไม่
    public function sendLink(Request $request, SocialLogin $social, SocialLinkToken $tokens)
    {
        $pending = $this->pending($request);

        $data = $request->validate(['email' => 'required|email|max:191']);

        $user = $this->findUserByEmail($data['email']);
        if ($user && $social->canLoginWithSocial($user)) {
            try {
                if ($pending) {
                    $token = $tokens->encode($user->id, $pending['provider'], $pending['id'], (string) $pending['name']);
                    $url = route('auth.social.link.confirm', ['token' => $token]);
                    $providerName = (string) $pending['name'];
                    $subject = $this->t('ยืนยันการผูกบัญชี ' . ucfirst($pending['provider']), 'Confirm linking your ' . ucfirst($pending['provider']) . ' account');
                } else {
                    $token = $tokens->encodeLogin($user->id);
                    $url = route('auth.email.confirm', ['token' => $token]);
                    $providerName = '';
                    $subject = $this->t('ลิงก์เข้าสู่ระบบ', 'Your sign-in link');
                }
                $html = view('emails.social_link', [
                    'name' => $user->name,
                    'providerName' => $providerName,
                    'provider' => $pending['provider'] ?? '',
                    'url' => $url,
                    'minutes' => SocialLinkToken::TTL_MINUTES,
                    'en' => $this->en(),
                    'login' => !$pending,
                ])->render();

                (new EmailService())->sendemail($html, $user->email, $subject);
            } catch (\Throwable $e) {
                Log::error('Sign-in link email failed: ' . $e->getMessage());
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
            'provider' => $data['provider'],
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

    // เปิดจากลิงก์เข้าสู่ระบบทางอีเมล: แสดงหน้ายืนยันก่อน (สแกนลิงก์อัตโนมัติของอีเมลจะไม่ทำให้ลิงก์ถูกใช้ไปก่อน)
    public function emailConfirmForm(Request $request, string $token, SocialLinkToken $tokens)
    {
        $data = $tokens->decodeLogin($token);
        $user = $data ? User::find($data['user_id']) : null;
        if (!$user || Cache::has($this->usedKey($data['id']))) {
            return $this->fail($this->expiredLoginMessage());
        }

        return view('auth.email_login_confirm', ['token' => $token, 'email' => $user->email]);
    }

    public function emailConfirm(Request $request, SocialLogin $social, SocialLinkToken $tokens)
    {
        $request->validate(['token' => 'required|string|max:2000']);

        $data = $tokens->decodeLogin($request->input('token'));
        $user = $data ? User::find($data['user_id']) : null;
        if (!$user) {
            return $this->fail($this->expiredLoginMessage());
        }
        if (!$social->canLoginWithSocial($user)) {
            return $this->fail($this->adminMessage());
        }
        // ใช้ได้ครั้งเดียว: Cache::add คืน false ถ้ามีคนใช้ลิงก์นี้ไปแล้ว
        if (!Cache::add($this->usedKey($data['id']), 1, now()->addMinutes(SocialLinkToken::TTL_MINUTES + 5))) {
            return $this->fail($this->expiredLoginMessage());
        }

        Log::info("Email link sign-in: user {$user->id}");

        return $this->loginAs($request, $user);
    }

    private function usedKey(string $id): string
    {
        return 'email_login_used:' . $id;
    }

    private function expiredLoginMessage(): string
    {
        return $this->t('ลิงก์ไม่ถูกต้อง หมดอายุ หรือถูกใช้ไปแล้ว กรุณาขอลิงก์ใหม่', 'This link is invalid, expired or already used. Please request a new one.');
    }
}
