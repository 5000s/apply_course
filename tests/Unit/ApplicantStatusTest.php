<?php

namespace Tests\Unit;

use App\Models\Apply;
use App\Services\CourseAutoConfirmService as S;
use Tests\TestCase;

class ApplicantStatusTest extends TestCase
{
    private function apply(string $state, ?string $remark = null, $cancel = null): Apply
    {
        $apply = new Apply();
        $apply->state = $state;
        $apply->remark = $remark;
        $apply->cancel = $cancel;

        return $apply;
    }

    /**
     * @dataProvider statusProvider
     */
    public function test_applicant_status(string $state, ?string $remark, $cancel, string $expected): void
    {
        $this->assertSame($expected, S::applicantStatus($this->apply($state, $remark, $cancel)));
    }

    public function statusProvider(): array
    {
        return [
            'auto confirmed on apply' => [S::STATE_CONFIRMED, S::REMARK_CONFIRM_ON_APPLY, null, S::APPLICANT_AUTO],
            'auto confirmed at cutoff (appended)' => [S::STATE_CONFIRMED, "โทรมาแจ้ง\n" . S::REMARK_CONFIRM_CUTOFF, null, S::APPLICANT_AUTO],
            'admin confirmed' => [S::STATE_CONFIRMED, 'โทรยืนยันแล้ว', null, S::APPLICANT_ADMIN],
            'admin confirmed, no remark' => [S::STATE_CONFIRMED, null, null, S::APPLICANT_ADMIN],
            'pending' => [S::STATE_PENDING, null, null, S::APPLICANT_PENDING],
            'cancelled state' => [S::STATE_CANCELLED, null, 1, S::APPLICANT_CANCELLED],
            'cancel flag wins over confirmed' => [S::STATE_CONFIRMED, S::REMARK_CONFIRM_ON_APPLY, 1, S::APPLICANT_CANCELLED],
            'passed course' => [S::STATE_PASSED, null, null, S::APPLICANT_OTHER],
        ];
    }
}
