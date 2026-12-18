<?php

namespace Tests\Unit;

use App\Services\MemberAccount;
use PHPUnit\Framework\TestCase;

class MemberAccountTest extends TestCase
{
    public function test_emails_of_extracts_valid_lowercase_unique_emails(): void
    {
        $this->assertSame(
            ['a.b@gmail.com', 'second@hotmail.com'],
            MemberAccount::emailsOf(' A.B@Gmail.com , second@hotmail.com / a.b@gmail.com')
        );
    }

    public function test_emails_of_ignores_junk_and_empty_values(): void
    {
        $this->assertSame([], MemberAccount::emailsOf(null));
        $this->assertSame([], MemberAccount::emailsOf(''));
        $this->assertSame([], MemberAccount::emailsOf('ไม่มีอีเมล'));
        $this->assertSame(['ok@test.com'], MemberAccount::emailsOf('-, ok@test.com, bad@'));
    }

    public function test_keywords_splits_on_whitespace_and_caps_count(): void
    {
        $this->assertSame(['สมชาย', 'ใจดี'], MemberAccount::keywords('  สมชาย   ใจดี '));
        $this->assertSame([], MemberAccount::keywords('   '));
        $this->assertCount(MemberAccount::MAX_KEYWORDS, MemberAccount::keywords('a b c d e f'));
    }

    public function test_strip_title_removes_thai_honorifics_but_keeps_short_names(): void
    {
        $this->assertSame('สมชาย', MemberAccount::stripTitle('นายสมชาย'));
        $this->assertSame('สมหญิง', MemberAccount::stripTitle('นางสาวสมหญิง'));
        $this->assertSame('สมหญิง', MemberAccount::stripTitle('น.ส.สมหญิง'));
        $this->assertSame('สมศักดิ์', MemberAccount::stripTitle('พระสมศักดิ์'));
        $this->assertSame('มาลี', MemberAccount::stripTitle('แม่ชีมาลี'));
        $this->assertSame('สมชาย', MemberAccount::stripTitle('สมชาย'));
        // เหลือน้อยกว่า 2 ตัวอักษร = น่าจะเป็นชื่อจริง ไม่ใช่คำนำหน้า
        $this->assertSame('นางก', MemberAccount::stripTitle('นางก'));
        $this->assertSame('นาย', MemberAccount::stripTitle('นาย'));
    }

    public function test_phone_digits_detects_phone_like_queries(): void
    {
        $this->assertSame('0894512829', MemberAccount::phoneDigits('089-451-2829'));
        $this->assertSame('0894512829', MemberAccount::phoneDigits('08 9451 2829'));
        $this->assertSame('0894512829', MemberAccount::phoneDigits('+66 89 451 2829'));
        $this->assertSame('4512', MemberAccount::phoneDigits('4512'));
        $this->assertNull(MemberAccount::phoneDigits('089'));
        $this->assertNull(MemberAccount::phoneDigits('สมชาย 0894512829'));
        $this->assertNull(MemberAccount::phoneDigits('a@b.com'));
    }

    public function test_fuzzy_score_matches_close_spellings_of_name_and_surname(): void
    {
        // สะกดต่างเล็กน้อย (ศักดิ์/ศักด์) ยังถือว่าตรง
        $this->assertNotNull(MemberAccount::fuzzyScore('สมศักดิ์', 'ใจดีมาก', ['สมศักด์', 'ใจดีมาก']));
        $this->assertNull(MemberAccount::fuzzyScore('สมศักดิ์', 'ใจดีมาก', ['วิชัย', 'ใจดีมาก']));
        $this->assertNull(MemberAccount::fuzzyScore('สมศักดิ์', 'ใจดีมาก', ['สมศักดิ์', 'รักชาติ']));
    }

    public function test_fuzzy_score_single_word_matches_name_or_surname(): void
    {
        $this->assertNotNull(MemberAccount::fuzzyScore('Peeraphong', 'Chearanai', ['peerapong']));
        $this->assertNotNull(MemberAccount::fuzzyScore('Peeraphong', 'Chearanai', ['chearanai']));
        $this->assertNull(MemberAccount::fuzzyScore('Peeraphong', 'Chearanai', ['somchai']));
        $this->assertNull(MemberAccount::fuzzyScore('Peeraphong', null, ['pe']));
    }

    public function test_fuzzy_score_ranks_closer_match_higher(): void
    {
        $exact = MemberAccount::fuzzyScore('สมชาย', 'ใจดี', ['สมชาย', 'ใจดี']);
        $close = MemberAccount::fuzzyScore('สมชาย', 'ใจดี', ['สมชาญ', 'ใจดี']);

        $this->assertGreaterThan($close, $exact);
    }

    public function test_search_is_too_short_below_minimum_length(): void
    {
        $this->assertFalse(MemberAccount::isSearchable('a'));
        $this->assertFalse(MemberAccount::isSearchable('  '));
        $this->assertTrue(MemberAccount::isSearchable('สม'));
        $this->assertTrue(MemberAccount::isSearchable('ab'));
    }
}
