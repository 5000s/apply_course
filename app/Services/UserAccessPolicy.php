<?php

namespace App\Services;

/**
 * กติกาสิทธิ์ผู้ใช้ระบบหลังบ้าน (role / admin / editor)
 * - เฉพาะ role = superadmin เท่านั้นที่จัดการผู้ใช้ได้
 * - superadmin ได้สิทธิ์ admin + editor เสมอ
 * - superadmin ห้ามลดสิทธิ์ตัวเอง (กันล็อกตัวเองออกจากระบบ)
 */
class UserAccessPolicy
{
    public const ROLE_STUDENT = 'student';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLES = [
        self::ROLE_STUDENT => 'ผู้ใช้ทั่วไป (student)',
        self::ROLE_ADMIN => 'ผู้ดูแล (admin)',
        self::ROLE_SUPERADMIN => 'ผู้ดูแลสูงสุด (superadmin)',
    ];

    public const MIN_PASSWORD_LENGTH = 8;

    // ตัดตัวอักษรที่สับสนง่าย (0/O, 1/l/I) ออก เพื่อให้อ่านบอกต่อกันได้
    private const PASSWORD_CHARS = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function canManageUsers(?string $role): bool
    {
        return self::cleanRole($role) === self::ROLE_SUPERADMIN;
    }

    /**
     * @return array{role: string, admin: int, editor: int}
     */
    public static function normalize(?string $role, bool $admin, bool $editor): array
    {
        $role = self::cleanRole($role);
        if (!array_key_exists($role, self::ROLES)) {
            $role = self::ROLE_STUDENT;
        }

        if ($role === self::ROLE_SUPERADMIN) {
            return ['role' => $role, 'admin' => 1, 'editor' => 1];
        }

        return ['role' => $role, 'admin' => $admin ? 1 : 0, 'editor' => $editor ? 1 : 0];
    }

    /**
     * ข้อความ error เมื่อ superadmin พยายามลดสิทธิ์ตัวเอง, null = ทำได้
     *
     * @param array{role: string, admin: int, editor: int} $access
     */
    public static function selfChangeError(int $actorId, int $targetId, array $access): ?string
    {
        if ($actorId !== $targetId) {
            return null;
        }

        if ($access['role'] !== self::ROLE_SUPERADMIN || $access['admin'] !== 1) {
            return 'ไม่สามารถลดสิทธิ์ superadmin ของตัวเองได้ (ป้องกันการล็อกตัวเองออกจากระบบ)';
        }

        return null;
    }

    /**
     * ห้ามลด superadmin คนสุดท้าย (ระบบต้องมีผู้จัดการผู้ใช้อย่างน้อย 1 คน), null = ทำได้
     *
     * @param array{role: string, admin: int, editor: int} $access
     */
    public static function lastSuperadminError(?string $currentRole, array $access, int $superadminCount): ?string
    {
        $isDemotion = self::cleanRole($currentRole) === self::ROLE_SUPERADMIN
            && $access['role'] !== self::ROLE_SUPERADMIN;

        if ($isDemotion && $superadminCount <= 1) {
            return 'ต้องมี superadmin อย่างน้อย 1 คน — ตั้งคนอื่นเป็น superadmin ก่อน';
        }

        return null;
    }

    /**
     * สิทธิ์ใหม่ลดลงจากเดิมหรือไม่ (ใช้ตัดการจำการล็อกอินของผู้ใช้ที่ถูกลดสิทธิ์)
     *
     * @param array{role: string, admin: int, editor: int} $access
     */
    public static function losesAccess(?string $currentRole, $currentAdmin, $currentEditor, array $access): bool
    {
        $wasSuper = self::cleanRole($currentRole) === self::ROLE_SUPERADMIN;

        return ($wasSuper && $access['role'] !== self::ROLE_SUPERADMIN)
            || ((int) $currentAdmin === 1 && $access['admin'] !== 1)
            || ((int) $currentEditor === 1 && $access['editor'] !== 1);
    }

    public static function generatePassword(int $length = 10): string
    {
        $length = max($length, self::MIN_PASSWORD_LENGTH);
        $max = strlen(self::PASSWORD_CHARS) - 1;

        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= self::PASSWORD_CHARS[random_int(0, $max)];
        }

        return $password;
    }

    private static function cleanRole(?string $role): string
    {
        return strtolower(trim((string) $role));
    }
}
