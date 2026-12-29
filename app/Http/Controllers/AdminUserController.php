<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccount;
use App\Services\MemberEmailMove;
use App\Services\MemberSearch;
use App\Services\UserAccessPolicy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * เมนูจัดการผู้ใช้ระบบ (เฉพาะ superadmin)
 */
class AdminUserController extends Controller
{
    private const PER_PAGE = 50;
    private const FILTER_STAFF = 'staff';
    private const FILTER_ALL = 'all';

    public function index(Request $request)
    {
        $filter = $request->query('filter') === self::FILTER_ALL ? self::FILTER_ALL : self::FILTER_STAFF;
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->when($filter === self::FILTER_STAFF, function ($query) {
                $query->where(function ($q) {
                    $q->where('admin', 1)
                        ->orWhere('editor', 1)
                        ->orWhereIn('role', [UserAccessPolicy::ROLE_ADMIN, UserAccessPolicy::ROLE_SUPERADMIN]);
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('email', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('surname', 'like', $like);
                });
            })
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END")
            ->orderByDesc('admin')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.users.index', [
            'title' => 'จัดการผู้ใช้ระบบ',
            'users' => $users,
            'filter' => $filter,
            'search' => $search,
            'roles' => UserAccessPolicy::ROLES,
        ]);
    }

    public function create()
    {
        return view('admin.users.form', [
            'title' => 'เพิ่มผู้ใช้',
            'user' => new User(['role' => UserAccessPolicy::ROLE_ADMIN]),
            'roles' => UserAccessPolicy::ROLES,
            'suggestedPassword' => UserAccessPolicy::generatePassword(),
        ]);
    }

    /**
     * ค้นหาสมาชิก (members) เพื่อนำข้อมูลมาสร้างผู้ใช้ — คืน JSON พร้อมบอกว่ามีบัญชีผู้ใช้แล้วหรือยัง
     */
    public function memberSearch(Request $request, MemberSearch $memberSearch)
    {
        $search = trim((string) $request->query('q'));
        if (!MemberAccount::isSearchable($search)) {
            return response()->json(['results' => []]);
        }

        $members = $memberSearch->search($search);
        $usersByEmail = $this->usersByEmail(
            $members->flatMap(fn(Member $member) => MemberAccount::emailsOf($member->email))->unique()->values()->all()
        );

        $results = $members->map(function (Member $member) use ($usersByEmail) {
            $emails = MemberAccount::emailsOf($member->email);
            $existing = collect($emails)->map(fn(string $email) => $usersByEmail->get($email))->filter()->first();

            return [
                'id' => $member->id,
                'name' => $member->name,
                'surname' => $member->surname,
                'nickname' => $member->nickname,
                'phone' => $member->phone,
                'emails' => $emails,
                'user' => $existing ? [
                    'email' => $existing->email,
                    'role' => $existing->role,
                    'edit_url' => route('admin.users.edit', $existing),
                ] : null,
            ];
        });

        return response()->json(['results' => $results->values()]);
    }

    public function store(Request $request)
    {
        $this->normalizeEmail($request);
        $data = $request->validate(array_merge($this->profileRules(), [
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:' . UserAccessPolicy::MIN_PASSWORD_LENGTH . '|max:100',
        ]), [], $this->attributeNames());

        $access = $this->accessFromRequest($request);

        $user = new User();
        $user->name = $data['name'];
        $user->surname = $data['surname'] ?? null;
        $user->email = strtolower($data['email']);
        $user->password = Hash::make($data['password']);
        $user->email_verified_at = Carbon::now();
        $this->applyAccess($user, $access);
        $user->save();

        return redirect()->route('admin.users.index', ['q' => $user->email, 'filter' => self::FILTER_ALL])
            ->with('success', "เพิ่มผู้ใช้ {$user->email} เรียบร้อย");
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'title' => 'แก้ไขผู้ใช้',
            'user' => $user,
            'roles' => UserAccessPolicy::ROLES,
            'suggestedPassword' => UserAccessPolicy::generatePassword(),
            'isSelf' => Auth::id() === $user->id,
            'accountMembers' => $this->accountMembers($user),
        ]);
    }

    // ศิษย์ที่ผูกกับบัญชีนี้ด้วยอีเมลเดียวกัน (ไม่รวมที่ถูกลบ/ชั่วคราว)
    private function accountMembers(User $user): Collection
    {
        return Member::query()
            ->excludeTemp()
            ->where(function ($q) {
                $q->whereNull('is_delete')->orWhere('is_delete', 0);
            })
            ->where('email', $user->email)
            ->orderBy('name')->orderBy('surname')
            ->get(['id', 'name', 'surname', 'nickname', 'phone']);
    }

    /**
     * ย้ายศิษย์ที่เลือกไปอีเมลใหม่ (เปลี่ยน members.email และ users.email ให้สอดคล้องกัน)
     */
    public function moveMembers(Request $request, User $user)
    {
        $this->normalizeEmail($request, 'new_email');
        $request->validate([
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'integer',
            'new_email' => 'required|email|max:255',
        ], [], ['member_ids' => 'ศิษย์', 'new_email' => 'อีเมลใหม่']);

        $members = $this->accountMembers($user);
        $ids = collect($request->input('member_ids'))->map('intval')->unique()->values();
        if ($ids->diff($members->pluck('id'))->isNotEmpty()) {
            return back()->withInput()->withErrors(['move' => 'ศิษย์ที่เลือกไม่อยู่ในบัญชีนี้']);
        }
        $selected = $members->whereIn('id', $ids->all());

        $newEmail = $request->input('new_email');
        $target = User::whereRaw('LOWER(email) = ?', [$newEmail])->first();

        $plan = MemberEmailMove::plan(
            (string) $user->email,
            $newEmail,
            $selected->count(),
            $members->count(),
            (bool) $target,
            $target ? $this->isStaff($target) : false,
            $this->isStaff($user)
        );
        if (isset($plan['error'])) {
            return back()->withInput()->withErrors(['move' => $plan['error']]);
        }

        $oldEmail = $user->email;
        DB::transaction(function () use ($plan, $user, $selected, $newEmail) {
            if ($plan['action'] === MemberEmailMove::RENAME) {
                // รวมศิษย์ที่ถูกลบ/ชั่วคราวของอีเมลนี้ด้วย เพื่อไม่ให้ค้างอยู่กับอีเมลเดิม
                Member::where('email', $user->email)->update(['email' => $newEmail]);
                $user->email = $newEmail;
                $user->email_verified_at = null; // ยังไม่ได้พิสูจน์ว่าเป็นเจ้าของอีเมลใหม่ เข้าสู่ระบบครั้งแรกจะยืนยันให้
                $user->save();

                return;
            }

            if ($plan['action'] === MemberEmailMove::MOVE_CREATE) {
                $first = $selected->first();
                $new = new User();
                $new->name = $first->name;
                $new->surname = $first->surname;
                $new->email = $newEmail;
                $new->role = 'student';
                $new->password = Hash::make(Str::random(40)); // เข้าด้วย Google / LINE / ลิงก์อีเมล
                $new->save();
            }

            Member::whereIn('id', $selected->pluck('id')->all())->update(['email' => $newEmail]);
        });

        Log::info("Admin " . Auth::id() . " moved members [" . $selected->pluck('id')->implode(',') . "] from {$oldEmail} to {$newEmail} ({$plan['action']})");

        $message = [
            MemberEmailMove::RENAME => 'เปลี่ยนอีเมลของบัญชีเป็น ' . $newEmail . ' แล้ว (ศิษย์ทุกคนย้ายตามอัตโนมัติ)',
            MemberEmailMove::MOVE_CREATE => 'สร้างบัญชีใหม่ ' . $newEmail . ' และย้ายศิษย์ ' . $selected->count() . ' คนไปแล้ว',
            MemberEmailMove::MOVE_MERGE => 'ย้ายศิษย์ ' . $selected->count() . ' คนไปรวมกับบัญชี ' . $newEmail . ' แล้ว',
        ][$plan['action']];

        return redirect()->route('admin.users.edit', $user)->with('success', $message);
    }

    private function isStaff(User $user): bool
    {
        return (int) $user->admin === 1 || (int) $user->editor === 1
            || in_array($user->role, [UserAccessPolicy::ROLE_ADMIN, UserAccessPolicy::ROLE_SUPERADMIN], true);
    }

    public function update(Request $request, User $user)
    {
        $this->normalizeEmail($request);
        $data = $request->validate(array_merge($this->profileRules(), [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]), [], $this->attributeNames());

        $access = $this->accessFromRequest($request);
        $error = UserAccessPolicy::selfChangeError((int) Auth::id(), (int) $user->id, $access);
        $error = $error ?? UserAccessPolicy::lastSuperadminError(
            $user->role,
            $access,
            User::where('role', UserAccessPolicy::ROLE_SUPERADMIN)->count()
        );
        if ($error) {
            return back()->withInput()->withErrors(['role' => $error]);
        }

        // ถูกลดสิทธิ์ → ยกเลิก "จำการล็อกอิน" เดิม
        if (UserAccessPolicy::losesAccess($user->role, $user->admin, $user->editor, $access)) {
            $user->setRememberToken(Str::random(60));
        }

        $user->name = $data['name'];
        $user->surname = $data['surname'] ?? null;
        $user->email = strtolower($data['email']);
        $this->applyAccess($user, $access);
        $user->save();

        return redirect()->route('admin.users.edit', $user)->with('success', 'บันทึกข้อมูลและสิทธิ์เรียบร้อย');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'new_password' => 'required|string|min:' . UserAccessPolicy::MIN_PASSWORD_LENGTH . '|max:100|confirmed',
        ], [], [
            'new_password' => 'รหัสผ่านใหม่',
        ]);

        $user->password = Hash::make($data['new_password']);
        // ยกเลิก "จำการล็อกอิน" เดิม ให้ต้องล็อกอินด้วยรหัสใหม่
        $user->setRememberToken(Str::random(60));
        // ตั้งรหัสใหม่โดย superadmin ถือว่ายืนยันตัวตนแล้ว ให้ล็อกอินได้ทันที
        if (!$user->email_verified_at) {
            $user->email_verified_at = Carbon::now();
        }
        $user->save();

        return redirect()->route('admin.users.edit', $user)
            ->with('success', "ตั้งรหัสผ่านใหม่ให้ {$user->email} เรียบร้อย");
    }

    /**
     * @param string[] $emails
     */
    private function usersByEmail(array $emails): Collection
    {
        if (!$emails) {
            return collect();
        }

        return User::whereIn('email', $emails)->get(['id', 'email', 'role'])
            ->keyBy(fn(User $user) => strtolower($user->email));
    }

    // ตรวจอีเมลซ้ำด้วยตัวพิมพ์เล็ก ให้ตรงกับค่าที่บันทึกจริง
    private function normalizeEmail(Request $request, string $field = 'email'): void
    {
        if (is_string($request->input($field))) {
            $request->merge([$field => strtolower(trim($request->input($field)))]);
        }
    }

    private function profileRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'surname' => 'nullable|string|max:255',
            'role' => ['required', Rule::in(array_keys(UserAccessPolicy::ROLES))],
            'admin' => 'nullable|boolean',
            'editor' => 'nullable|boolean',
        ];
    }

    private function attributeNames(): array
    {
        return [
            'name' => 'ชื่อ',
            'surname' => 'นามสกุล',
            'email' => 'อีเมล',
            'password' => 'รหัสผ่าน',
            'role' => 'ระดับผู้ใช้ (role)',
        ];
    }

    private function accessFromRequest(Request $request): array
    {
        return UserAccessPolicy::normalize(
            $request->input('role'),
            $request->boolean('admin'),
            $request->boolean('editor')
        );
    }

    private function applyAccess(User $user, array $access): void
    {
        $user->role = $access['role'];
        $user->admin = $access['admin'];
        $user->editor = $access['editor'];
    }
}
