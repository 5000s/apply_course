<?php

namespace App\Services;

/**
 * ตัวช่วยสร้างบัญชีผู้ใช้ (users) จากข้อมูลสมาชิก (members)
 * สมาชิกกับผู้ใช้เชื่อมกันด้วยอีเมล และช่อง email ของสมาชิกอาจมีหลายอีเมล/ข้อความปน
 */
class MemberAccount
{
    public const MAX_KEYWORDS = 3;
    public const MIN_SEARCH_LENGTH = 2;
    public const MAX_RESULTS = 20;

    // คะแนนความเหมือนขั้นต่ำ (%) ของชื่อ/นามสกุล แบบเดียวกับหน้าสมัคร direct (similar_text)
    public const FUZZY_MIN_PERCENT = 80;
    public const FUZZY_MIN_WORD_LENGTH = 3;
    public const MIN_PHONE_DIGITS = 4;

    private const EMAIL_PATTERN = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';

    // ยาวก่อนสั้น เพื่อให้ "นางสาว" ถูกตัดก่อน "นาง"
    private const TITLES = ['เด็กชาย', 'เด็กหญิง', 'นางสาว', 'สามเณร', 'แม่ชี', 'น.ส.', 'ด.ช.', 'ด.ญ.', 'นาย', 'นาง', 'พระ'];
    private const MIN_NAME_AFTER_TITLE = 2;

    /**
     * @return string[] อีเมลที่ถูกต้อง ตัวพิมพ์เล็ก ไม่ซ้ำ ตามลำดับเดิม
     */
    public static function emailsOf(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        preg_match_all(self::EMAIL_PATTERN, $raw, $matches);

        $emails = [];
        foreach ($matches[0] as $email) {
            $email = strtolower($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && !in_array($email, $emails, true)) {
                $emails[] = $email;
            }
        }

        return $emails;
    }

    /**
     * @return string[]
     */
    public static function keywords(string $search): array
    {
        $words = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice($words, 0, self::MAX_KEYWORDS);
    }

    /**
     * ตัดคำนำหน้าชื่อ (นาย/นาง/นางสาว/พระ/แม่ชี ฯลฯ) ถ้าตัดแล้วยังเหลือชื่อพอ
     */
    public static function stripTitle(string $word): string
    {
        foreach (self::TITLES as $title) {
            if (mb_strpos($word, $title) === 0) {
                $rest = trim(mb_substr($word, mb_strlen($title)));
                return mb_strlen($rest) >= self::MIN_NAME_AFTER_TITLE ? $rest : $word;
            }
        }

        return $word;
    }

    /**
     * คำค้นที่เป็นเบอร์โทร → ตัวเลขล้วน (แปลง +66 เป็น 0), ไม่ใช่เบอร์ → null
     */
    public static function phoneDigits(string $search): ?string
    {
        if (!preg_match('/^[\d\s\-+().]+$/', trim($search))) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $search);
        if (strlen($digits) >= 11 && strpos($digits, '66') === 0) {
            $digits = '0' . substr($digits, 2);
        }

        return strlen($digits) >= self::MIN_PHONE_DIGITS ? $digits : null;
    }

    /**
     * ความเหมือนแบบหน้าสมัคร direct: คำเดียว = เทียบชื่อหรือนามสกุล, หลายคำ = คำแรกกับชื่อ คำที่สองกับนามสกุล
     * คืนคะแนน (ยิ่งมากยิ่งตรง) หรือ null ถ้าไม่ผ่านเกณฑ์
     *
     * @param string[] $words
     */
    public static function fuzzyScore(?string $name, ?string $surname, array $words): ?float
    {
        $words = array_values(array_filter($words, fn(string $w) => mb_strlen($w) >= self::FUZZY_MIN_WORD_LENGTH));
        if (!$words) {
            return null;
        }

        if (count($words) === 1) {
            $score = max(self::similarity($name, $words[0]), self::similarity($surname, $words[0]));
            return $score >= self::FUZZY_MIN_PERCENT ? $score : null;
        }

        $nameScore = self::similarity($name, $words[0]);
        $surnameScore = self::similarity($surname, $words[1]);
        if ($nameScore < self::FUZZY_MIN_PERCENT || $surnameScore < self::FUZZY_MIN_PERCENT) {
            return null;
        }

        return ($nameScore + $surnameScore) / 2;
    }

    public static function similarity(?string $a, string $b): float
    {
        similar_text(mb_strtolower(trim((string) $a)), mb_strtolower($b), $percent);

        return $percent;
    }

    public static function isSearchable(string $search): bool
    {
        return mb_strlen(trim($search)) >= self::MIN_SEARCH_LENGTH;
    }
}
