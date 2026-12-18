<?php

namespace App\Services;

use App\Models\Apply;
use App\Models\Course;
use App\Models\Member;
use App\Models\Shelter;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * ตรวจกฎการสมัครคอร์สวิปัสสนาที่แก่งคอย (VipassanaGapPolicy) จากฐานข้อมูล
 * คืนข้อความแจ้งเตือน (HTML) ถ้าสมัครไม่ได้ หรือ null ถ้าสมัครได้
 */
class VipassanaGapChecker
{
    const WINDOW_DAYS = 365;
    const CONTACT_EMAIL = 'info@bodhidhammayan.org';

    public function violationMessage(Course $course, Member $member, string $lang): ?string
    {
        if (!VipassanaGapPolicy::appliesTo((int) $course->location_id, $course->category_id ? (int) $course->category_id : null)) {
            return null;
        }

        // ผู้ที่มีที่พักพิเศษ (shelter) ได้รับการยกเว้น
        if (Shelter::where('member_id', $member->id)->exists()) {
            return null;
        }

        $applies = $this->countedApplies($member->id);

        $unattendedIds = VipassanaGapPolicy::unattendedCourseIds(
            $applies->filter(fn (Apply $a) => $a->course->date_end !== null)->map(fn (Apply $a) => [
                'course_id' => (int) $a->course_id,
                'state' => (string) $a->state,
                'date_end' => $a->course->date_end,
            ])->all(),
            (int) $course->id,
            now()
        );

        if ($unattendedIds) {
            return $this->unattendedMessage($this->coursesByIds($applies, $unattendedIds), $lang);
        }

        $tooCloseIds = VipassanaGapPolicy::tooCloseCourseIds(
            $this->orderedCourseIdsAround($course),
            $applies->pluck('course_id')->map(fn ($id) => (int) $id)->all(),
            (int) $course->id
        );

        if ($tooCloseIds) {
            return $this->tooCloseMessage($this->coursesByIds($applies, $tooCloseIds), $lang);
        }

        return null;
    }

    // ใบสมัครคอร์สวิปัสสนาแก่งคอยที่ยังไม่ยกเลิก (role ว่าง = สมัครออนไลน์ ถือเป็นผู้เข้าอบรม)
    private function countedApplies(int $memberId): Collection
    {
        return Apply::where('member_id', $memberId)
            ->where(function ($q) {
                $q->whereNull('cancel')->orWhere('cancel', '!=', 1);
            })
            ->whereIn('state', VipassanaGapPolicy::COUNTED_STATES)
            ->where(function ($q) {
                $q->whereNull('role')
                    ->orWhere('role', '')
                    ->orWhere('role', VipassanaGapPolicy::PARTICIPANT_ROLE);
            })
            ->whereHas('course', function ($q) {
                $this->scopeVipassanaCourses($q);
            })
            ->with('course')
            ->get();
    }

    // คอร์สวิปัสสนาแก่งคอยในช่วง ±365 วันจากคอร์สที่สมัคร เรียงตามวันเริ่ม (ไม่นับคอร์สที่ยกเลิก)
    private function orderedCourseIdsAround(Course $course): array
    {
        $start = Carbon::parse($course->date_start);

        $query = Course::query()
            ->where('date_start', '>', $start->copy()->subDays(self::WINDOW_DAYS))
            ->where('date_end', '<', $start->copy()->addDays(self::WINDOW_DAYS))
            ->orderBy('date_start')
            ->orderBy('id');
        $this->scopeVipassanaCourses($query);

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function scopeVipassanaCourses($query): void
    {
        $query->where('location_id', VipassanaGapPolicy::LOCATION_ID)
            ->whereIn('category_id', VipassanaGapPolicy::CATEGORY_IDS)
            ->where(function ($q) {
                $q->whereNull('state')->orWhere('state', '!=', VipassanaGapPolicy::COURSE_STATE_CANCELLED);
            });
    }

    private function coursesByIds(Collection $applies, array $courseIds): Collection
    {
        return $applies->whereIn('course_id', $courseIds)
            ->pluck('course')
            ->unique('id')
            ->sortBy('date_start')
            ->values();
    }

    private function unattendedMessage(Collection $courses, string $lang): string
    {
        $intro = $lang === 'en'
            ? 'You already have a registration for a Vipassana course that you have not attended yet. Please attend that course before registering for the next one.'
            : 'ท่านมีใบสมัครคอร์สวิปัสสนาที่ยังไม่ได้เข้าอบรม กรุณาเข้าอบรมคอร์สดังกล่าวให้เสร็จก่อน จึงจะสมัครคอร์สถัดไปได้';

        return $intro . $this->contactAndList($courses, $lang);
    }

    private function tooCloseMessage(Collection $courses, string $lang): string
    {
        $intro = $lang === 'en'
            ? 'You have registered for less than 4 consecutive Vipassana meditation courses. Please take a break of at least 4 courses.'
            : 'คุณได้มีการลงสมัครคอร์ส วิปัสสนากรรมฐาน ติดกันน้อยกว่า 4 คอร์ส กรุณาเว้นระยะห่างอย่างน้อย 4 คอร์ส';

        return $intro . $this->contactAndList($courses, $lang);
    }

    private function contactAndList(Collection $courses, string $lang): string
    {
        $html = $lang === 'en'
            ? '<br>If you need to attend the course, please register via Email.'
            : '<br>ถ้ามีความจำเป็นต้องเข้าคอร์ส โปรดสมัครผ่าน Email';

        $html .= '<br><a href="mailto:' . self::CONTACT_EMAIL . '" class="btn btn-success btn-lg mt-2">'
            . '<i class="bi bi-envelope-fill me-2"></i> ' . self::CONTACT_EMAIL
            . '</a>';

        foreach ($courses->values() as $i => $course) {
            $dateText = $lang === 'en'
                ? $course->getCourseLongDateTxtEnAttribute()
                : $course->getCourseLongDateTxtAttribute();
            $html .= '<br> ' . ($i + 1) . '. ' . e($dateText);
        }

        return $html;
    }
}
