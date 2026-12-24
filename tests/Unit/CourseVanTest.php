<?php

namespace Tests\Unit;

use App\Models\Apply;
use App\Models\Course;
use App\Services\NewStudentReport;
use Carbon\Carbon;
use Tests\TestCase;

/** รถตู้ของมูลนิธิฯ มีเฉพาะคอร์สที่สระบุรี */
class CourseVanTest extends TestCase
{
    private function courseAt($locationId): Course
    {
        return (new Course())->forceFill(['location_id' => $locationId]);
    }

    public function test_only_saraburi_courses_have_the_van(): void
    {
        $this->assertTrue($this->courseAt(Course::LOCATION_SARABURI)->hasVan());
        $this->assertTrue($this->courseAt('1')->hasVan());

        foreach ([2, Course::LOCATION_HADYAI, Course::LOCATION_ONNUT, Course::LOCATION_PHUKET, 6, 7, null] as $other) {
            $this->assertFalse($this->courseAt($other)->hasVan(), 'location ' . var_export($other, true));
        }
    }

    public function test_van_request_is_kept_only_at_saraburi(): void
    {
        $saraburi = $this->courseAt(Course::LOCATION_SARABURI);
        $phuket = $this->courseAt(Course::LOCATION_PHUKET);

        $this->assertSame(Apply::VAN_YES, $saraburi->vanChoice('1'));
        $this->assertSame(Apply::VAN_YES, $saraburi->vanChoice('yes'));
        $this->assertSame(Apply::VAN_NO, $saraburi->vanChoice('0'));
        $this->assertSame(Apply::VAN_NO, $saraburi->vanChoice(null));
        $this->assertSame(Apply::VAN_NO, $phuket->vanChoice('1'));
        $this->assertSame(Apply::VAN_NO, $phuket->vanChoice('yes'));
        $this->assertSame(Apply::VAN_NO, $phuket->vanChoice(null));
    }

    public function test_report_shows_the_van_count_only_for_courses_with_a_van(): void
    {
        $course = fn(int $id, bool $hasVan) => [
            'course_id' => $id, 'course' => 'คอร์ส', 'location' => '-', 'date_start' => '2026-12-27',
            'has_van' => $hasVan, 'van' => 0, 'students' => [],
        ];
        $render = fn(array $c) => view(NewStudentReport::VIEW, app(NewStudentReport::class)->viewData(
            ['courses' => [$c], 'total' => 0, 'van' => 0],
            Carbon::parse('2026-12-14 08:00')
        ))->render();

        $this->assertStringContainsString('ขอรถตู้ 0 คน', $render($course(1, true)));
        $this->assertStringNotContainsString('ขอรถตู้ 0 คน', $render($course(2, false)));
    }
}
