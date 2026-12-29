<?php

namespace App\Services;

/**
 * ย้ายศิษย์ (members) จากบัญชีผู้ใช้หนึ่งไปอีเมลใหม่ — ใช้เมื่อศิษย์เข้าอีเมลเดิมไม่ได้ หรืออยากแยกไปสมัครเอง
 *
 * ศิษย์ผูกกับบัญชีผู้ใช้ด้วย members.email = users.email (หนึ่งบัญชีมีศิษย์ได้หลายคน เช่น สมัครให้เพื่อน/ครอบครัว)
 * จึงต้องเปลี่ยน members.email และ users.email ให้สอดคล้องกัน ส่วนนี้ตัดสินใจว่าจะทำอะไร (ไม่แตะฐานข้อมูล)
 */
class MemberEmailMove
{
    /** ย้ายศิษย์ทุกคนของบัญชี และอีเมลใหม่ยังไม่มีบัญชี → เปลี่ยนอีเมลของบัญชีเดิม (คงการผูก Google/LINE ไว้) */
    const RENAME = 'rename';
    /** ย้ายเฉพาะบางคน และอีเมลใหม่ยังไม่มีบัญชี → สร้างบัญชีใหม่ให้อีเมลนั้น */
    const MOVE_CREATE = 'move_create';
    /** อีเมลใหม่มีบัญชีนักเรียนอยู่แล้ว → ย้ายศิษย์ไปรวมกับบัญชีนั้น */
    const MOVE_MERGE = 'move_merge';

    /**
     * @return array{action: string}|array{error: string}
     */
    public static function plan(
        string $oldEmail,
        string $newEmail,
        int $selected,
        int $total,
        bool $targetExists,
        bool $targetIsStaff,
        bool $sourceIsStaff
    ): array {
        $newEmail = strtolower(trim($newEmail));
        $oldEmail = strtolower(trim($oldEmail));

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'อีเมลใหม่ไม่ถูกต้อง'];
        }
        if ($newEmail === $oldEmail) {
            return ['error' => 'อีเมลใหม่ต้องไม่ซ้ำกับอีเมลเดิม'];
        }
        if ($selected < 1) {
            return ['error' => 'กรุณาเลือกศิษย์อย่างน้อย 1 คน'];
        }
        if ($selected > $total) {
            return ['error' => 'ศิษย์ที่เลือกไม่อยู่ในบัญชีนี้'];
        }
        if ($sourceIsStaff) {
            return ['error' => 'บัญชีแอดมิน/editor ย้ายศิษย์ไม่ได้ ให้แก้อีเมลที่ฟอร์มด้านบน'];
        }
        if ($targetExists && $targetIsStaff) {
            return ['error' => 'อีเมลใหม่เป็นบัญชีแอดมิน/editor ย้ายศิษย์ไปไม่ได้'];
        }
        if ($targetExists) {
            return ['action' => self::MOVE_MERGE];
        }

        return ['action' => $selected === $total ? self::RENAME : self::MOVE_CREATE];
    }
}
