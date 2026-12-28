<?php

namespace Tests\Unit;

use App\Services\BulkApplyStatus;
use Tests\TestCase;

class BulkApplyStatusTest extends TestCase
{
    // ตัดเครื่องหมายคำพูดของ identifier ออก ให้ไม่ขึ้นกับ driver
    private function plain(string $sql): string
    {
        return str_replace(['`', '"'], '', $sql);
    }

    public function test_only_confirmed_and_not_cancelled_applies_of_the_course_are_candidates(): void
    {
        $query = (new BulkApplyStatus())->candidates(857);
        $sql = $this->plain($query->toSql());

        $this->assertStringContainsString('course_id = ?', $sql);
        $this->assertStringContainsString('state = ?', $sql);
        $this->assertStringContainsString('cancel is null or cancel != ?', $sql);
        $this->assertSame([857, 'ยืนยันแล้ว', 1], $query->getBindings());
    }

    public function test_status_names(): void
    {
        $this->assertSame('ยืนยันแล้ว', BulkApplyStatus::FROM);
        $this->assertSame('ผ่านการอบรม', BulkApplyStatus::TO);
    }
}
