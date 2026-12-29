<?php

namespace Tests\Unit;

use App\Services\MemberEmailMove;
use PHPUnit\Framework\TestCase;

class MemberEmailMoveTest extends TestCase
{
    private function plan(string $new = 'new@example.com', int $selected = 1, int $total = 3, bool $exists = false, bool $targetStaff = false, bool $sourceStaff = false, string $old = 'old@example.com'): array
    {
        return MemberEmailMove::plan($old, $new, $selected, $total, $exists, $targetStaff, $sourceStaff);
    }

    public function test_moving_everyone_to_a_new_email_renames_the_account(): void
    {
        $this->assertSame(['action' => MemberEmailMove::RENAME], $this->plan(selected: 3, total: 3));
    }

    public function test_moving_some_to_a_new_email_creates_an_account(): void
    {
        $this->assertSame(['action' => MemberEmailMove::MOVE_CREATE], $this->plan(selected: 1, total: 3));
    }

    public function test_moving_to_an_existing_student_account_merges(): void
    {
        $this->assertSame(['action' => MemberEmailMove::MOVE_MERGE], $this->plan(selected: 3, total: 3, exists: true));
        $this->assertSame(['action' => MemberEmailMove::MOVE_MERGE], $this->plan(selected: 1, total: 3, exists: true));
    }

    public function test_rejects_bad_requests(): void
    {
        $this->assertArrayHasKey('error', $this->plan(new: 'not-an-email'));
        $this->assertArrayHasKey('error', $this->plan(new: ' OLD@example.com '));
        $this->assertArrayHasKey('error', $this->plan(selected: 0));
        $this->assertArrayHasKey('error', $this->plan(selected: 4, total: 3));
        $this->assertArrayHasKey('error', $this->plan(exists: true, targetStaff: true));
        $this->assertArrayHasKey('error', $this->plan(sourceStaff: true));
    }

    public function test_email_is_compared_case_insensitively(): void
    {
        $this->assertSame(['action' => MemberEmailMove::MOVE_CREATE], $this->plan(new: ' New@Example.com '));
    }
}
