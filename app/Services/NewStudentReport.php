<?php

namespace App\Services;

use App\Models\Apply;
use App\Models\Course;
use App\Models\CourseCategory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * รายงานรายชื่อศิษย์ใหม่คอร์สวิปัสสนาที่ยังรอยืนยัน ส่งทางอีเมลให้เจ้าหน้าที่ทุกเช้าวันจันทร์
 * (ผู้รับเดียวกับรายงานตัดรอบ: config/services.php → cutoff_report)
 *
 * เงื่อนไข: คอร์สวิปัสสนาที่ยังไม่เริ่ม (Course::isVipassana) · ใบสมัคร "ยื่นใบสมัคร" ของผู้เข้าอบรม
 * · ศิษย์ใหม่ = ยังไม่เคยผ่านการอบรมคอร์สวิปัสสนา (หมวดเดียวกับ cron ปรับสถานะสมาชิก)
 */
class NewStudentReport
{
    public const VIEW = 'emails.new_student_report';
    public const TIMEZONE = 'Asia/Bangkok';

    // คอร์ส JTTM (การเดินทางสู่จิตใจ) / อานาปานสติ: หมวดเดียวกับที่ cron ใช้ปรับเป็นศิษย์อานาฯ (ยกเว้น 10 ที่เป็นวิปัสสนาศิษย์เก่า)
    public const JTTM_ANA_CATEGORY_IDS = [5, 9, 11, 13, 14, 17, 18];

    private const COURSE_STATE_CANCELLED = 'ยกเลิกคอร์ส';

    private CutoffReportMailer $mailer;

    public function __construct(CutoffReportMailer $mailer)
    {
        $this->mailer = $mailer;
    }

    /**
     * ส่งรายงาน (ส่งแม้ไม่มีรายชื่อ เพื่อให้รู้ว่าระบบทำงาน) ดึงข้อมูลหรือส่งไม่สำเร็จจะบันทึก log
     */
    public function send(?Carbon $now = null): bool
    {
        $now = $now ?? Carbon::now(self::TIMEZONE);
        $recipients = $this->mailer->recipients();
        if (!$recipients['to']) {
            Log::warning('New student report skipped: no recipient (CUTOFF_REPORT_TO)');
            return false;
        }

        try {
            $report = $this->build($now);
            (new GmailApiService())->sendEmail(
                implode(', ', $recipients['to']),
                $this->subject($report, $now),
                self::VIEW,
                $this->viewData($report, $now),
                null,
                [],
                $recipients['cc']
            );

            return true;
        } catch (\Throwable $e) {
            Log::error('New student report email failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @return array{courses: array<int, array>, total: int, van: int}
     */
    public function build(?Carbon $now = null): array
    {
        $today = ($now ?? Carbon::now(self::TIMEZONE))->copy()->startOfDay();
        $courses = $this->upcomingVipassanaCourses($today);
        $applies = $this->pendingNewStudentApplies($courses->keys()->all());
        $latest = $this->latestJttmAnaCourses($applies->pluck('member_id')->unique()->all(), $today);

        $rows = $courses->map(function (Course $course) use ($applies, $latest) {
            $students = $applies->where('course_id', $course->id)
                ->map(fn(Apply $apply) => $this->studentRow($apply, $latest->get($apply->member_id), $course))
                ->values()
                ->all();

            return [
                'course_id' => $course->id,
                'course' => $course->category,
                'location' => $course->location,
                'date_start' => optional($course->date_start)->toDateString(),
                'students' => $students,
                'has_van' => $course->hasVan(),
                'van' => count(array_filter($students, fn($s) => $s['van'])),
            ];
        })->filter(fn($c) => $c['students'])->values()->all();

        return [
            'courses' => $rows,
            'total' => array_sum(array_map(fn($c) => count($c['students']), $rows)),
            'van' => array_sum(array_column($rows, 'van')),
        ];
    }

    public function subject(array $report, Carbon $now): string
    {
        return sprintf(
            'รายชื่อศิษย์ใหม่คอร์สวิปัสสนา (รอยืนยัน) %s: %d คน %d คอร์ส',
            $this->mailer->thaiDate($now),
            $report['total'],
            count($report['courses'])
        );
    }

    public function viewData(array $report, Carbon $now): array
    {
        $date = fn(?string $d) => $d ? $this->mailer->thaiDate(Carbon::parse($d)) : '-';

        $courses = array_map(function (array $course) use ($date) {
            $course['date_text'] = $date($course['date_start']);
            $course['students'] = array_map(function (array $s) use ($date) {
                if ($s['latest']) {
                    $s['latest']['date_text'] = $date($s['latest']['date_start']);
                }
                return $s;
            }, $course['students']);

            return $course;
        }, $report['courses']);

        return [
            'runAtText' => $this->mailer->thaiDate($now) . ' ' . $now->format('H:i') . ' น.',
            'courses' => $courses,
            'total' => $report['total'],
            'van' => $report['van'],
        ];
    }

    public static function travelLabel(?string $van): string
    {
        return Apply::wantsVan($van) ? 'รถตู้' : 'เดินทางเอง';
    }

    /** @return Collection<int, Course> keyed by course id, เรียงตามวันเริ่ม */
    private function upcomingVipassanaCourses(Carbon $today): Collection
    {
        return Course::query()
            ->whereDate('date_start', '>=', $today->toDateString())
            ->where(fn($q) => $q->whereNull('state')->orWhere('state', '!=', self::COURSE_STATE_CANCELLED))
            ->orderBy('date_start')
            ->get()
            ->filter(fn(Course $course) => $course->isVipassana())
            ->keyBy('id');
    }

    /** @return Collection<int, Apply> */
    private function pendingNewStudentApplies(array $courseIds): Collection
    {
        if (!$courseIds) {
            return collect();
        }

        return Apply::with('member')
            ->whereIn('course_id', $courseIds)
            ->where('state', CourseAutoConfirmService::STATE_PENDING)
            ->where('role', CourseAutoConfirmService::ROLE_PARTICIPANT)
            ->where(fn($q) => $q->whereNull('cancel')->orWhere('cancel', '!=', 1))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('applies as passed')
                    ->join('courses as pc', 'pc.id', '=', 'passed.course_id')
                    ->whereColumn('passed.member_id', 'applies.member_id')
                    ->whereNull('passed.deleted_at')
                    ->where('passed.state', CourseAutoConfirmService::STATE_PASSED)
                    ->whereIn('pc.category_id', CourseCategory::VIPASSANA_PASSED_CATEGORY_IDS);
            })
            ->orderBy('created_at')
            ->get()
            ->filter(fn(Apply $apply) => $apply->member !== null)
            ->values();
    }

    /** @return Collection<int, object> คอร์ส JTTM/อานา ล่าสุดที่ผ่านการอบรม keyed by member id */
    private function latestJttmAnaCourses(array $memberIds, Carbon $today): Collection
    {
        if (!$memberIds) {
            return collect();
        }

        return DB::table('applies as a')
            ->join('courses as c', 'c.id', '=', 'a.course_id')
            ->whereIn('a.member_id', $memberIds)
            ->whereNull('a.deleted_at')
            ->where('a.state', CourseAutoConfirmService::STATE_PASSED)
            ->whereIn('c.category_id', self::JTTM_ANA_CATEGORY_IDS)
            ->whereDate('c.date_start', '<=', $today->toDateString())
            ->orderByDesc('c.date_start')
            ->get(['a.member_id', 'c.category', 'c.location', 'c.date_start'])
            ->unique('member_id')
            ->keyBy('member_id');
    }

    private function studentRow(Apply $apply, ?object $latest, Course $course): array
    {
        $member = $apply->member;
        $van = $course->vanChoice($apply->van);

        return [
            'apply_id' => $apply->id,
            'name' => trim($member->name . ' ' . $member->surname),
            'phone' => $member->phone ?: '-',
            'latest' => $latest ? [
                'course' => $latest->category,
                'location' => $latest->location,
                'date_start' => $latest->date_start ? Carbon::parse($latest->date_start)->toDateString() : null,
            ] : null,
            'travel' => self::travelLabel($van),
            'van' => Apply::wantsVan($van),
        ];
    }
}
