<?php

namespace Tests\Unit;

use App\Models\Course;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * หาดใหญ่/ภูเก็ต: หลังตัดรอบ 7 วันยังเปิดรับสมัครต่อได้ถ้ายังไม่เต็มตอนตัดรอบ แล้วเปิดต่อจนจบวันแรก ไม่ปิดเองเมื่อเต็ม (แอดมินปิดเอง)
 * อ่อนนุช (กรุงเทพ) และสระบุรีปิดที่ตัดรอบเหมือนเดิม
 */
class CourseWalkInLocationTest extends TestCase
{
    private function course(int $locationId, string $start = '2026-12-10', ?string $end = null): Course
    {
        $course = new Course();
        $course->location_id = $locationId;
        $course->date_start = Carbon::parse($start);
        $course->date_end = Carbon::parse($end ?? $start);
        $course->state = Course::STATE_OPEN;

        return $course;
    }

    public function test_only_hatyai_and_phuket_are_walk_in_locations(): void
    {
        $this->assertTrue($this->course(Course::LOCATION_HADYAI)->isWalkInLocation());
        $this->assertTrue($this->course(Course::LOCATION_PHUKET)->isWalkInLocation());
        $this->assertFalse($this->course(Course::LOCATION_ONNUT)->isWalkInLocation());
        $this->assertFalse($this->course(Course::LOCATION_SARABURI)->isWalkInLocation());
    }

    public function test_one_day_course_detection(): void
    {
        $this->assertTrue($this->course(Course::LOCATION_PHUKET, '2026-12-10')->isOneDay());
        $this->assertFalse($this->course(Course::LOCATION_PHUKET, '2026-12-10', '2026-12-12')->isOneDay());
        $this->assertFalse((new Course())->isOneDay());
    }

    public function test_model_rule_alone_still_closes_every_location_at_cutoff(): void
    {
        // กฎใน model ไม่รู้เรื่องเต็ม/ไม่เต็ม: หาดใหญ่/ภูเก็ตต้องผ่าน CourseAutoConfirmService::isOnlineApplyClosed
        $now = Carbon::parse('2026-12-05 10:00', 'Asia/Bangkok');

        $this->assertTrue($this->course(Course::LOCATION_ONNUT)->isOnlineApplyClosed($now));
        $this->assertTrue($this->course(Course::LOCATION_PHUKET)->isOnlineApplyClosed($now));
    }

    public function test_kept_open_note_is_marked_and_fits_the_column(): void
    {
        $note = Course::keptOpenNote(Carbon::parse('2026-12-03 15:30', 'Asia/Bangkok'));

        $this->assertSame('ตัดรอบ 7 วัน: เปิดรับสมัครต่อ (ยังไม่เต็ม) 03/12/2026 15:30', $note);
        $this->assertStringStartsWith(Course::NOTE_CUTOFF_KEPT_OPEN, $note);
        $this->assertLessThanOrEqual(Course::NOTE_MAX_LENGTH, mb_strlen($note));
    }

    public function test_service_keeps_walk_in_courses_open_until_first_day_over_even_when_admin_has_not_closed(): void
    {
        $service = app(\App\Services\CourseAutoConfirmService::class);
        $at = fn(string $t) => Carbon::parse($t, 'Asia/Bangkok');

        $phuket = $this->course(Course::LOCATION_PHUKET);
        $this->assertFalse($service->isOnlineApplyClosed($phuket, $at('2026-12-06 10:00')));
        $this->assertFalse($service->isOnlineApplyClosed($phuket, $at('2026-12-10 20:00')));
        $this->assertTrue($service->isOnlineApplyClosed($phuket, $at('2026-12-11 00:30')));

        // แอดมินปิดรับสมัคร = ปิดทันที
        $phuket->state = 'ปิดรับสมัคร';
        $this->assertTrue($service->isOnlineApplyClosed($phuket, $at('2026-12-06 10:00')));

        // อ่อนนุช/สระบุรีปิดที่ตัดรอบเหมือนเดิม
        $this->assertTrue($service->isOnlineApplyClosed($this->course(Course::LOCATION_ONNUT), $at('2026-12-06 10:00')));
        $this->assertTrue($service->isOnlineApplyClosed($this->course(Course::LOCATION_SARABURI), $at('2026-12-06 10:00')));
    }
}
