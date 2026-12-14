<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Services\CourseAutoConfirmService;
use Carbon\Carbon;
use Tests\TestCase;

class MemberAgeTest extends TestCase
{
    private function age(?string $birthdate, $age = null): ?int
    {
        $member = new Member();
        $member->birthdate = $birthdate;
        $member->age = $age;

        return CourseAutoConfirmService::memberAge($member, Carbon::parse('2026-12-14'));
    }

    public function test_age_from_birthdate(): void
    {
        $this->assertSame(49, $this->age('1977-01-01'));
    }

    public function test_birthday_not_reached_yet_this_year(): void
    {
        $this->assertSame(38, $this->age('1987-12-15')); // วันเกิดคือพรุ่งนี้ ยังไม่ครบ 39
        $this->assertSame(40, $this->age('1986-12-14'));
    }

    public function test_buddhist_era_birthdate_is_converted(): void
    {
        $this->assertSame(49, $this->age('2520-01-01'));
    }

    public function test_falls_back_to_age_column_without_birthdate(): void
    {
        $this->assertSame(35, $this->age(null, 35));
    }

    public function test_unknown_age_is_null(): void
    {
        $this->assertNull($this->age(null, 0));
        $this->assertNull($this->age(null));
        $this->assertNull($this->age('1890-01-01'));
    }
}
