<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Services\MemberPhoneUpdater;
use Tests\TestCase;

class MemberPhoneUpdaterTest extends TestCase
{
    private function member(?string $phone, ?string $phone2 = null): Member
    {
        $m = new Member();
        if ($phone !== null) {
            $m->phone = $phone;
        }
        if ($phone2 !== null) {
            $m->phone_2 = $phone2;
        }
        return $m;
    }

    public function test_new_number_replaces_main_and_old_goes_to_backup(): void
    {
        $m = $this->member('0620000046', '0811111111');
        (new MemberPhoneUpdater())->apply($m, '0899999999');

        $this->assertSame('0899999999', $m->phone);
        $this->assertSame('0620000046', $m->phone_2);
    }

    public function test_same_number_in_different_format_changes_nothing(): void
    {
        $m = $this->member('0620000046', '0811111111');
        (new MemberPhoneUpdater())->apply($m, '620000046');

        $this->assertSame('0620000046', $m->phone);
        $this->assertSame('0811111111', $m->phone_2);
    }

    public function test_empty_main_just_sets_phone(): void
    {
        $m = $this->member(null);
        (new MemberPhoneUpdater())->apply($m, '0899999999');

        $this->assertSame('0899999999', $m->phone);
        $this->assertEmpty($m->phone_2);
    }

    public function test_blank_new_number_changes_nothing(): void
    {
        $m = $this->member('0620000046', '0811111111');
        (new MemberPhoneUpdater())->apply($m, '  ');

        $this->assertSame('0620000046', $m->phone);
        $this->assertSame('0811111111', $m->phone_2);
    }

    public function test_legacy_two_numbers_uses_last_as_old_main(): void
    {
        $m = $this->member('0620000046 , 0811111111');
        (new MemberPhoneUpdater())->apply($m, '0899999999');

        $this->assertSame('0899999999', $m->phone);
        $this->assertSame('0811111111', $m->phone_2);
    }

    public function test_legacy_two_numbers_entering_one_of_them_collapses_to_single_main(): void
    {
        $m = $this->member('0620000046 , 0811111111');
        (new MemberPhoneUpdater())->apply($m, '0620000046');

        $this->assertSame('0620000046', $m->phone);
        $this->assertSame('0811111111', $m->phone_2);
    }

    public function test_backup_typed_by_applicant_wins_over_old_main(): void
    {
        $m = $this->member('0620000046', '0811111111');
        (new MemberPhoneUpdater())->apply($m, '0899999999', '0822222222');

        $this->assertSame('0899999999', $m->phone);
        $this->assertSame('0822222222', $m->phone_2);
    }

    public function test_prefilled_backup_unchanged_does_not_block_auto_move(): void
    {
        $m = $this->member('0620000046', '0811111111');
        // ฟอร์มส่งเบอร์สำรองเดิมกลับมาโดยไม่ได้แก้
        (new MemberPhoneUpdater())->apply($m, '0899999999', '0811111111');

        $this->assertSame('0899999999', $m->phone);
        $this->assertSame('0620000046', $m->phone_2);
    }

    public function test_old_main_longer_than_backup_limit_is_not_moved(): void
    {
        $m = $this->member('+44 7700 900123 ext 4567', '0811111111');
        (new MemberPhoneUpdater())->apply($m, '0899999999');

        $this->assertSame('0899999999', $m->phone);
        $this->assertSame('0811111111', $m->phone_2);
    }
}
