<?php

namespace Tests\Unit;

use App\Services\SmsSender;
use App\Models\Member;
use Tests\TestCase;

class SmsSenderTest extends TestCase
{
    /**
     * @dataProvider phoneProvider
     */
    public function test_normalize_thai_mobile(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, (new SmsSender())->normalizeThaiMobile($input));
    }

    public function phoneProvider(): array
    {
        return [
            'with leading 0' => ['0625565246', '0625565246'],
            'with spaces' => ['062 556 5246', '0625565246'],
            'without leading 0, with spaces' => ['62 556 5246', '0625565246'],
            'with dashes' => ['062-556-5246', '0625565246'],
            'without leading 0 (9 digits)' => ['625565246', '0625565246'],
            'without leading 0, starts with 8' => ['812345678', '0812345678'],
            'without leading 0, starts with 9' => ['912345678', '0912345678'],
            '+66 prefix' => ['+66 62 556 5246', '0625565246'],
            '66 prefix' => ['66625565246', '0625565246'],
            '9 digits not a mobile prefix' => ['512345678', null],
            'landline with 0 (not mobile)' => ['021174063', null],
            'foreign number with +' => ['+612345678', null],
            'too short' => ['62556524', null],
            'empty' => ['', null],
            'null' => [null, null],
        ];
    }

    private function member(?string $phone, ?string $phoneNew = null): Member
    {
        $member = new Member();
        $member->phone = $phone;
        $member->phone_new = $phoneNew;

        return $member;
    }

    public function test_member_mobile_single_number(): void
    {
        $this->assertSame('0625565246', (new SmsSender())->memberMobile($this->member('062 556 5246')));
    }

    public function test_member_mobile_uses_first_valid_number_when_phone_holds_two(): void
    {
        $this->assertSame('0812345678', (new SmsSender())->memberMobile($this->member('0812345678 , 0898765432')));
    }

    public function test_member_mobile_skips_foreign_number_and_uses_thai_one(): void
    {
        $this->assertSame('0625565246', (new SmsSender())->memberMobile($this->member('+44 7911 123456 , 625565246')));
    }

    public function test_member_mobile_falls_back_to_phone_new(): void
    {
        $this->assertSame('0898765432', (new SmsSender())->memberMobile($this->member('+44 7911 123456', '0898765432')));
    }

    public function test_member_mobile_null_when_no_thai_mobile(): void
    {
        $this->assertNull((new SmsSender())->memberMobile($this->member('+44 7911 123456', '021174063')));
        $this->assertNull((new SmsSender())->memberMobile(null));
    }

    /**
     * @dataProvider promotedPhoneProvider
     */
    public function test_promoted_phone(?string $stored, string $mobile, ?string $expected): void
    {
        $this->assertSame($expected, (new SmsSender())->promotedPhone($stored, $mobile));
    }

    public function promotedPhoneProvider(): array
    {
        return [
            'already first, digits only' => ['0625565246', '0625565246', null],
            'already first, with dashes (format only)' => ['062-556-5246', '0625565246', null],
            'already first with another number after' => ['0625565246 , 0898765432', '0625565246', null],
            'missing leading 0' => ['625565246', '0625565246', '0625565246'],
            '+66 form' => ['+66 62 556 5246', '0625565246', '0625565246'],
            'working number is second' => ['0812345678 , 0625565246', '0625565246', '0625565246 , 0812345678'],
            'foreign first, Thai second' => ['+44 7911 123456 , 625565246', '0625565246', '0625565246 , +44 7911 123456'],
            'came from phone_new, stored phone unusable' => ['+44 7911 123456', '0898765432', '0898765432 , +44 7911 123456'],
            'empty stored phone' => [null, '0898765432', '0898765432'],
            'duplicate forms of the same number collapse' => ['625565246 , 0625565246', '0625565246', '0625565246'],
        ];
    }

    /**
     * @dataProvider validContactPhoneProvider
     */
    public function test_is_valid_contact_phone(?string $stored, bool $expected): void
    {
        $this->assertSame($expected, (new SmsSender())->isValidContactPhone($stored));
    }

    public function validContactPhoneProvider(): array
    {
        return [
            'legacy 9 digits (no leading 0)' => ['625565246', true],
            'legacy 9 digits with spaces' => ['62 556 5246', true],
            'Thai mobile with leading 0' => ['0625565246', true],
            'Thai mobile with dashes' => ['062-556-5246', true],
            'Thai mobile +66' => ['+66 62 556 5246', true],
            'two numbers, first valid' => ['0625565246 , 0898765432', true],
            'foreign number' => ['+44 7911 123456', true],
            'two numbers, first foreign' => ['+44 7911 123456 , 625565246', true],
            'Thai landline with 0 (10 digits, not mobile)' => ['0211740634', false],
            'too short' => ['62556524', false],
            'too long without +' => ['06255652461234', false],
            'letters' => ['abcdefghi', false],
            'foreign too short' => ['+1234', false],
            'empty' => ['', false],
            'null' => [null, false],
        ];
    }
}
