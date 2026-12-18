<?php

namespace Tests\Unit;

use App\Services\CourseAutoConfirmService;
use App\Services\VipassanaGapPolicy;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class VipassanaGapPolicyTest extends TestCase
{
    private const TARGET = 50;

    private function applied(int $courseId, string $state, string $dateEnd): array
    {
        return ['course_id' => $courseId, 'state' => $state, 'date_end' => Carbon::parse($dateEnd)];
    }

    /**
     * @dataProvider appliesToProvider
     */
    public function test_applies_to_saraburi_vipassana_categories_only(int $locationId, ?int $categoryId, bool $expected): void
    {
        $this->assertSame($expected, VipassanaGapPolicy::appliesTo($locationId, $categoryId));
    }

    public function appliesToProvider(): array
    {
        return [
            'kaeng khoi techo' => [1, 1, true],
            'kaeng khoi senior' => [1, 8, true],
            'kaeng khoi thai-english' => [1, 15, true],
            'kaeng khoi anapanasati' => [1, 5, false],
            'other location techo' => [3, 1, false],
            'no category' => [1, null, false],
        ];
    }

    public function test_upcoming_pending_or_confirmed_course_must_be_attended_first(): void
    {
        $today = Carbon::parse('2026-12-08');
        $applied = [
            $this->applied(10, CourseAutoConfirmService::STATE_CONFIRMED, '2027-01-24'),
            $this->applied(11, CourseAutoConfirmService::STATE_PENDING, '2027-03-10'),
        ];

        $this->assertSame([10, 11], VipassanaGapPolicy::unattendedCourseIds($applied, self::TARGET, $today));
    }

    public function test_course_ending_today_is_still_unattended(): void
    {
        $today = Carbon::parse('2027-01-24 15:00');
        $applied = [$this->applied(10, CourseAutoConfirmService::STATE_CONFIRMED, '2027-01-24')];

        $this->assertSame([10], VipassanaGapPolicy::unattendedCourseIds($applied, self::TARGET, $today));
    }

    public function test_finished_or_passed_courses_do_not_block(): void
    {
        $today = Carbon::parse('2026-12-08');
        $applied = [
            $this->applied(10, CourseAutoConfirmService::STATE_CONFIRMED, '2026-11-30'),
            $this->applied(11, CourseAutoConfirmService::STATE_PASSED, '2026-12-30'),
        ];

        $this->assertSame([], VipassanaGapPolicy::unattendedCourseIds($applied, self::TARGET, $today));
    }

    public function test_application_for_the_target_course_itself_does_not_block(): void
    {
        $today = Carbon::parse('2026-12-08');
        $applied = [$this->applied(self::TARGET, CourseAutoConfirmService::STATE_PENDING, '2027-01-24')];

        $this->assertSame([], VipassanaGapPolicy::unattendedCourseIds($applied, self::TARGET, $today));
    }

    /**
     * ลำดับคอร์ส: 1..12, คอร์สที่จะสมัคร = 6 (index 5)
     * @dataProvider tooCloseProvider
     */
    public function test_too_close_courses(array $appliedIds, array $expected): void
    {
        $ordered = range(1, 12);

        $this->assertSame($expected, VipassanaGapPolicy::tooCloseCourseIds($ordered, $appliedIds, 6));
    }

    public function tooCloseProvider(): array
    {
        return [
            'nothing applied' => [[], []],
            'previous course' => [[5], [5]],
            '3 courses between before' => [[2], [2]],
            '4 courses between before is ok' => [[1], []],
            '3 courses between after' => [[10], [10]],
            '4 courses between after is ok' => [[11], []],
            'mixed' => [[1, 4, 9, 12], [4, 9]],
            'applied course outside window ignored' => [[99], []],
            'target itself ignored' => [[6], []],
        ];
    }

    public function test_target_not_in_ordered_list_never_too_close(): void
    {
        $this->assertSame([], VipassanaGapPolicy::tooCloseCourseIds([1, 2, 3], [2], 99));
    }
}
