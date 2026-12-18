<?php

namespace Tests\Unit;

use App\Services\UserAccessPolicy;
use PHPUnit\Framework\TestCase;

class UserAccessPolicyTest extends TestCase
{
    public function test_only_superadmin_role_can_manage_users(): void
    {
        $this->assertTrue(UserAccessPolicy::canManageUsers('superadmin'));
        $this->assertTrue(UserAccessPolicy::canManageUsers(' SuperAdmin '));
        $this->assertFalse(UserAccessPolicy::canManageUsers('admin'));
        $this->assertFalse(UserAccessPolicy::canManageUsers('student'));
        $this->assertFalse(UserAccessPolicy::canManageUsers(null));
        $this->assertFalse(UserAccessPolicy::canManageUsers(''));
    }

    public function test_normalize_keeps_chosen_flags_for_student_and_admin(): void
    {
        $this->assertSame(
            ['role' => 'student', 'admin' => 0, 'editor' => 0],
            UserAccessPolicy::normalize('student', false, false)
        );
        $this->assertSame(
            ['role' => 'admin', 'admin' => 1, 'editor' => 0],
            UserAccessPolicy::normalize('admin', true, false)
        );
        $this->assertSame(
            ['role' => 'student', 'admin' => 1, 'editor' => 1],
            UserAccessPolicy::normalize('student', true, true)
        );
    }

    public function test_normalize_gives_superadmin_full_access(): void
    {
        $this->assertSame(
            ['role' => 'superadmin', 'admin' => 1, 'editor' => 1],
            UserAccessPolicy::normalize('superadmin', false, false)
        );
    }

    public function test_normalize_falls_back_to_student_for_unknown_role(): void
    {
        $this->assertSame('student', UserAccessPolicy::normalize('hacker', false, false)['role']);
        $this->assertSame('student', UserAccessPolicy::normalize(null, false, false)['role']);
    }

    public function test_superadmin_cannot_lock_themself_out(): void
    {
        $keep = UserAccessPolicy::normalize('superadmin', true, true);
        $demote = UserAccessPolicy::normalize('admin', true, true);
        $noAdmin = UserAccessPolicy::normalize('student', false, true);

        $this->assertNull(UserAccessPolicy::selfChangeError(5, 5, $keep));
        $this->assertNotNull(UserAccessPolicy::selfChangeError(5, 5, $demote));
        $this->assertNotNull(UserAccessPolicy::selfChangeError(5, 5, $noAdmin));
    }

    public function test_superadmin_may_change_other_users_freely(): void
    {
        $demote = UserAccessPolicy::normalize('student', false, false);

        $this->assertNull(UserAccessPolicy::selfChangeError(5, 9, $demote));
    }

    public function test_last_superadmin_cannot_be_demoted(): void
    {
        $demote = UserAccessPolicy::normalize('admin', true, true);
        $keep = UserAccessPolicy::normalize('superadmin', true, true);

        $this->assertNotNull(UserAccessPolicy::lastSuperadminError('superadmin', $demote, 1));
        $this->assertNull(UserAccessPolicy::lastSuperadminError('superadmin', $demote, 2));
        $this->assertNull(UserAccessPolicy::lastSuperadminError('superadmin', $keep, 1));
        $this->assertNull(UserAccessPolicy::lastSuperadminError('student', $demote, 1));
    }

    public function test_losing_access_detects_demotion(): void
    {
        $this->assertTrue(UserAccessPolicy::losesAccess('superadmin', 1, 1, UserAccessPolicy::normalize('admin', true, true)));
        $this->assertTrue(UserAccessPolicy::losesAccess('admin', 1, 0, UserAccessPolicy::normalize('admin', false, false)));
        $this->assertTrue(UserAccessPolicy::losesAccess('student', 1, 1, UserAccessPolicy::normalize('student', true, false)));
        $this->assertFalse(UserAccessPolicy::losesAccess('student', 0, 0, UserAccessPolicy::normalize('admin', true, true)));
        $this->assertFalse(UserAccessPolicy::losesAccess('admin', 1, null, UserAccessPolicy::normalize('admin', true, false)));
    }

    public function test_generated_password_has_requested_length_and_no_ambiguous_chars(): void
    {
        $password = UserAccessPolicy::generatePassword(10);

        $this->assertSame(10, strlen($password));
        $this->assertDoesNotMatchRegularExpression('/[0O1lI]/', $password);
        $this->assertNotSame($password, UserAccessPolicy::generatePassword(10));
    }

    public function test_generated_password_never_shorter_than_minimum(): void
    {
        $this->assertSame(
            UserAccessPolicy::MIN_PASSWORD_LENGTH,
            strlen(UserAccessPolicy::generatePassword(2))
        );
    }
}
