<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Services\TempMemberPurger;
use Carbon\Carbon;
use Tests\TestCase;

class TempMemberTest extends TestCase
{
    // ตัดเครื่องหมายคร่อมชื่อคอลัมน์ออก เพื่อให้เทสต์ไม่ขึ้นกับชนิดฐานข้อมูลที่ตั้งไว้ (mysql ใช้ `, sqlite ใช้ ")
    private function plain(string $sql): string
    {
        return str_replace(['`', '"'], '', $sql);
    }

    public function test_cutoff_is_n_days_before_now(): void
    {
        $now = Carbon::parse('2026-12-23 12:00:00');

        $this->assertSame('2026-12-16 12:00:00', TempMemberPurger::cutoff(7, $now)->toDateTimeString());
        $this->assertSame('2026-12-22 12:00:00', TempMemberPurger::cutoff(1, $now)->toDateTimeString());
    }

    public function test_cutoff_never_goes_below_one_day(): void
    {
        $now = Carbon::parse('2026-12-23 12:00:00');

        $this->assertSame('2026-12-22 12:00:00', TempMemberPurger::cutoff(0, $now)->toDateTimeString());
        $this->assertSame('2026-12-22 12:00:00', TempMemberPurger::cutoff(-5, $now)->toDateTimeString());
    }

    public function test_exclude_temp_scope_keeps_null_and_zero_only(): void
    {
        $sql = $this->plain(Member::query()->excludeTemp()->toSql());

        $this->assertStringContainsString('is_temp is null or is_temp = ?', $sql);
    }

    public function test_purge_candidates_are_temp_not_deleted_old_and_without_applies(): void
    {
        $sql = $this->plain((new TempMemberPurger())->candidates(7, Carbon::parse('2026-12-23'))->toSql());

        $this->assertStringContainsString('is_temp = ?', $sql);
        $this->assertStringContainsString('is_delete is null or is_delete = ?', $sql);
        $this->assertStringContainsString('created_at < ?', $sql);
        $this->assertStringContainsString('not exists (select 1 from applies', $sql);
    }
}
