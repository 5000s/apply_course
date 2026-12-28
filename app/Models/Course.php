<?php

namespace App\Models;

use App\Helper\ThaiLocal;
use App\Services\ThaiDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;
    //
    protected $dates = ['date_start', 'date_end', 'listed_date'];

    public function getCourseLocationAttribute()
    {

        $location = Location::where("id", $this->location_id)->first();

        return $location;
    }


    public function getCourseNameAttribute()
    {

        $courseName =  $this->category;
        $coursedate =  $this->courseDateTxt;
        $courseName .= ": $coursedate";

        return $courseName;
    }

    public function getCourseDateTxtAttribute()
    {

        $courseDate = "";

        $start = $this->date_start;
        $day = $start->day;
        $month = $start->month;
        $miniMonth = ThaiLocal::miniMonth($month - 1);
        $year = $start->year + 543;

        $end = $this->date_end;
        $dayEnd = $end->day;
        $monthEnd = $end->month;
        $miniMonthENd = ThaiLocal::miniMonth($monthEnd - 1);

        if ($month == $monthEnd) {
            if ($day == $dayEnd) {
                $courseDate = "$day $miniMonth  $year";
            } else {
                $courseDate = "$day - $dayEnd  $miniMonth  $year";
            }
        } else {
            $courseDate = " $day $miniMonth - $dayEnd $miniMonthENd  $year";
        }

        return $courseDate;
    }

    public function getCourseLongDateTxtAttribute($miniMonth = false)
    {
        $thai_days = [
            'Sunday' => 'อา.',
            'Monday' => 'จ.',
            'Tuesday' => 'อ.',
            'Wednesday' => 'พ.',
            'Thursday' => 'พฤ.',
            'Friday' => 'ศ.',
            'Saturday' => 'ส.'
        ];

        $thai_months = ThaiLocal::month();
        if ($miniMonth == true) {
            $thai_months = ThaiLocal::miniMonths();
        }

        $start = $this->date_start;
        $end = $this->date_end;

        $startDayAbbr = $thai_days[$start->format('l')];
        $startDay = $start->day;
        $startMonth = $thai_months[$start->month - 1];
        $startYear = $start->year + 543;

        $endDayAbbr = $thai_days[$end->format('l')];
        $endDay = $end->day;
        $endMonth = $thai_months[$end->month - 1];
        $endYear = $end->year + 543;

        $courseDesc = "";
        // Check if category exists and contains "ศิษย์เก่า"
        if (isset($this->category) && str_contains($this->category, "ศิษย์เก่า")) {
            $courseDesc = " (ศิษย์เก่า)";
        }

        if ($start->month == $end->month && $start->year == $end->year) {
            if ($start->day == $end->day) {
                return "$startDayAbbr $startDay $startMonth $startYear" . $courseDesc;
            } else {
                return "$startDayAbbr $startDay – $endDayAbbr $endDay $startMonth $startYear" . $courseDesc;
            }
        } else {
            return "$startDayAbbr $startDay $startMonth – $endDayAbbr $endDay $endMonth $endYear" . $courseDesc;
        }
    }

    public function getCourseLongDateTxtEnAttribute($miniMonth = false)
    {
        $start = $this->date_start;
        $end = $this->date_end;

        $startDayAbbr = $start->format('D.'); // Sun.
        $startDay = $start->day;
        $startMonth = $start->format('F'); // August

        if ($miniMonth == true) {
            $startMonth = $start->format('M');
        }
        $startYear = $start->year;

        $endDayAbbr = $end->format('D.');
        $endDay = $end->day;
        $endMonth = $end->format('F');

        if ($miniMonth == true) {
            $endMonth = $end->format('M');
        }

        $endYear = $end->year;

        $courseDesc = "";
        // Check if category exists and contains "ศิษย์เก่า"
        if (isset($this->category) && str_contains($this->category, "Alumni")) {
            $courseDesc = " (Alumni)";
        }

        if ($start->month == $end->month && $start->year == $end->year) {
            if ($start->day == $end->day) {
                return "$startDayAbbr $startDay $startMonth $startYear" . $courseDesc;
            } else {
                return "$startDayAbbr $startDay – $endDayAbbr $endDay $startMonth $startYear" . $courseDesc;
            }
        } elseif ($start->year == $end->year) {
            return "$startDayAbbr $startDay $startMonth – $endDayAbbr $endDay $endMonth $endYear" . $courseDesc;
        } else {
            return "$startDayAbbr $startDay $startMonth $startYear – $endDayAbbr $endDay $endMonth $endYear" . $courseDesc;
        }
    }

    public function getStartEnAttribute()
    {
        return $this->date_start->format("Y-m-d");
    }

    public function getStartAttribute()
    {
        return ThaiDate::thaiFormat($this->date_start);
    }

    public function getEndAttribute()
    {
        return ThaiDate::thaiFormat($this->date_end);
    }

    public function location(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Location::class, "location_id", "id");
    }

    // Location IDs (see ApplyController::showCourseForStudent)
    const LOCATION_SARABURI = 1; // สระบุรี
    const LOCATION_HADYAI   = 3; // หาดใหญ่
    const LOCATION_ONNUT    = 4; // อ่อนนุช (กรุงเทพ)
    const LOCATION_PHUKET   = 5; // ภูเก็ต

    /**
     * สถานที่ที่หลังตัดรอบ 7 วันยังเปิดรับสมัครต่อได้จนจบวันแรกของคอร์ส ถ้ายังไม่เต็ม (หาดใหญ่/ภูเก็ต)
     * อ่อนนุช (กรุงเทพ) และสระบุรีปิดรับสมัครที่ตัดรอบเหมือนเดิม
     */
    public function isWalkInLocation(): bool
    {
        return in_array((int) $this->location_id, [self::LOCATION_HADYAI, self::LOCATION_PHUKET], true);
    }

    // คอร์ส 1 วัน = วันเริ่มและวันจบเป็นวันเดียวกัน
    public function isOneDay(): bool
    {
        return $this->date_start && $this->date_end && $this->date_start->isSameDay($this->date_end);
    }

    /** รถตู้ของมูลนิธิฯ (ออกจากอ่อนนุช) มีเฉพาะคอร์สที่สระบุรี */
    public function hasVan(): bool
    {
        return (int) $this->location_id === self::LOCATION_SARABURI;
    }

    /** ค่า applies.van ที่ควรบันทึกจากฟอร์ม — คอร์สที่ไม่มีรถตู้เป็น "no" เสมอ */
    public function vanChoice($value): string
    {
        return $this->hasVan() && Apply::wantsVan($value) ? Apply::VAN_YES : Apply::VAN_NO;
    }

    /**
     * เวลาเริ่มคอร์สตามสถานที่และจำนวนวัน
     * Course start time by location and duration.
     *
     *  - อ่อนนุช            : 8.00 น. ทุกคอร์ส
     *  - สระบุรี / หาดใหญ่   : 1-3 วัน 8.30 น. | 4 วัน 9.00 น. | 7/8 วัน 9.30 น.
     *  - ภูเก็ต             : 8.00 น. ทุกคอร์ส
     *
     * @param  string  $lang  ภาษาผลลัพธ์ "th" (ค่าเริ่มต้น) หรือ "en"
     * @return string|null  เวลาเริ่ม เช่น "8:00 น." / "8:00 a.m." (null หากไม่ได้กำหนดไว้)
     */
    public function getCourseStartTime(string $lang = "th"): ?string
    {
        // จำนวนวันแบบนับรวมวันเริ่มและวันจบ (inclusive)
        $days = $this->date_start->diffInDays($this->date_end) + 1;

        $locationId = (int) $this->location_id;

        // เวลาในรูปแบบ "H.MM" (null = ไม่ได้กำหนดไว้)
        $time = null;

        if ($locationId === self::LOCATION_ONNUT) {
            $time = '8:00';
        } elseif ($locationId === self::LOCATION_PHUKET) {
            $time = '8:00'; // ทุกคอร์ส
        } elseif ($locationId === self::LOCATION_SARABURI || $locationId === self::LOCATION_HADYAI) {
            if ($days <= 3) {
                $time = '8:30';
            } elseif ($days === 4) {
                $time = '9:00';
            } elseif ($days > 4) {
                $time = '9:00';
            }
        }

        if ($time === null) {
            return null;
        }



        if ($lang === 'en') {
            return $time . ' a.m.';
        }

        return $time . ' น.';
    }

    // คอร์สที่ยาวเกินกี่วัน (นับรวมวันเริ่มและวันจบ) ถือเป็นคอร์สวิปัสสนา
    const VIPASSANA_OVER_DAYS = 6;

    /**
     * คอร์สวิปัสสนา = คอร์สที่ยาวเกิน 6 วัน
     * ใช้เลือกชุดกฎระเบียบที่แสดงก่อนสมัคร (หน้า apply.direct)
     */
    public function isVipassana(): bool
    {
        if (!$this->date_start || !$this->date_end) {
            return false;
        }

        // จำนวนวันแบบนับรวมวันเริ่มและวันจบ (inclusive)
        $days = $this->date_start->diffInDays($this->date_end) + 1;

        return $days > self::VIPASSANA_OVER_DAYS;
    }

    // ตัดรอบรับสมัครออนไลน์ก่อนวันเริ่มคอร์สกี่วัน (วันตัดรอบ = วันเริ่มคอร์ส - 7 วัน)
    const APPLY_CUTOFF_DAYS = 7;

    // วันตัดรอบรับสมัคร (00:00 ของวันที่ 7 ก่อนวันเริ่มคอร์ส)
    public function applyCutoffDate(): ?Carbon
    {
        return $this->date_start
            ? $this->date_start->copy()->startOfDay()->subDays(self::APPLY_CUTOFF_DAYS)
            : null;
    }

    // ถึงวันตัดรอบแล้ว = ปิดรับสมัครออนไลน์ (ระบบยืนยัน/ยกเลิกใบสมัครที่ค้างตอนตัดรอบ)
    public function isPastApplyCutoff(?Carbon $now = null): bool
    {
        $cutoff = $this->applyCutoffDate();

        return $cutoff !== null && ($now ?? now())->gte($cutoff);
    }

    // ---- เปิด/ปิดรับสมัคร + บันทึกลง courses.note (varchar 255) ----
    const STATE_OPEN = 'เปิดรับสมัคร';
    const NOTE_MAX_LENGTH = 255;
    const NOTE_REOPENED_PREFIX = 'เปิดรับสมัครอีกครั้งโดยแอดมิน: ';
    const NOTE_CUTOFF = 'ตัดรอบ 7 วัน';
    const NOTE_COURSE_DAY = 'จบวันแรกของคอร์ส';
    // หาดใหญ่/ภูเก็ต: ตัดรอบ 7 วันแล้วยังไม่เต็ม → เปิดรับสมัครต่อจนจบวันแรกของคอร์ส (ใช้กันตัดรอบซ้ำทุกวัน)
    const NOTE_CUTOFF_KEPT_OPEN = 'ตัดรอบ 7 วัน: เปิดรับสมัครต่อ (ยังไม่เต็ม) ';
    const NOTE_TIME_FORMAT = 'd/m/Y H:i';
    const NOTE_TIMEZONE = 'Asia/Bangkok'; // แอปรันเป็น UTC แต่เวลาใน note ให้คนไทยอ่าน

    /**
     * สิ้นสุดวันแรกของคอร์ส (23:59:59 ตามเวลาไทยของวันเริ่มคอร์ส)
     * คอร์สที่แอดมินเปิดรับสมัครอีกครั้งหลังตัดรอบ เปิดค้างไว้ถึงเวลานี้ เพื่อรองรับผู้สมัคร walk in
     * (คอร์ส 1 วัน = ปิดหลังจบคอร์ส)
     */
    public function firstDayEnd(): ?Carbon
    {
        return $this->date_start
            ? Carbon::parse($this->date_start->toDateString(), self::NOTE_TIMEZONE)->endOfDay()
            : null;
    }

    // จบวันแรกของคอร์สแล้ว = คอร์สที่แอดมินเปิดค้างไว้ถึงเวลาปิดรับสมัคร
    public function isFirstDayOver(?Carbon $now = null): bool
    {
        $end = $this->firstDayEnd();

        return $end !== null && ($now ?? now())->gt($end);
    }

    /**
     * แอดมินเปิดรับสมัครเองหลังวันตัดรอบ → ระบบไม่ปิดซ้ำจนจบวันแรกของคอร์ส
     * (ดูจาก note ที่ระบบเขียนตอนแอดมินบันทึก และสถานะต้องยังเป็น "เปิดรับสมัคร")
     */
    public function isAdminReopened(): bool
    {
        return $this->state === self::STATE_OPEN
            && str_starts_with((string) $this->note, self::NOTE_REOPENED_PREFIX);
    }

    // แอดมินเปิดค้างไว้ และยังอยู่ในช่วงถึงจบวันแรกของคอร์ส (รวมวันเริ่มคอร์สเอง)
    public function isReopenedAndStillOpen(?Carbon $now = null): bool
    {
        return $this->isAdminReopened() && !$this->isFirstDayOver($now);
    }

    // ปิดรับสมัครออนไลน์เพราะถึงวันตัดรอบ เว้นแต่แอดมินเปิดเองอีกครั้ง (เปิดค้างถึงจบวันแรกของคอร์ส)
    public function isOnlineApplyClosed(?Carbon $now = null): bool
    {
        if (!$this->isPastApplyCutoff($now)) {
            return false;
        }

        return !$this->isReopenedAndStillOpen($now);
    }

    /**
     * เรียกตอนแอดมินบันทึกคอร์ส (สร้าง/แก้ไข) หลังตั้ง state ใหม่แล้ว เพื่อบันทึกการกระทำลง note
     * - เปิดรับสมัครหลังวันตัดรอบ → ทำเครื่องหมาย "เปิดอีกครั้งโดยแอดมิน" (บันทึกซ้ำไม่ทับเวลาเดิม)
     * - เปลี่ยนสถานะอื่น หรือเปิดก่อนวันตัดรอบขณะมีเครื่องหมายเดิม → บันทึกสถานะใหม่ (เครื่องหมายเดิมหายไป)
     * - สถานะไม่เปลี่ยน → ไม่แตะ note
     */
    public function recordAdminStateChange(?string $previousState, ?string $adminName, ?Carbon $now = null): void
    {
        $now = $now ?? now();
        $by = trim((string) $adminName) !== '' ? trim($adminName) : 'ไม่ทราบชื่อ';
        $time = self::noteTime($now);
        $wasReopened = str_starts_with((string) $this->note, self::NOTE_REOPENED_PREFIX);

        if ($this->state === self::STATE_OPEN && $this->isPastApplyCutoff($now)) {
            if (!($wasReopened && $previousState === self::STATE_OPEN)) {
                $this->note = self::fitNote(self::NOTE_REOPENED_PREFIX . "{$by} {$time}");
            }
            return;
        }

        if ($this->state !== $previousState || $wasReopened) {
            $this->note = self::fitNote("{$this->state} โดยแอดมิน: {$by} {$time}");
        }
    }

    // ข้อความ note ตอนระบบปิดรับสมัครเอง (ตัดรอบ 7 วัน / ถึงวันเริ่มคอร์ส)
    public static function keptOpenNote(?Carbon $now = null): string
    {
        return self::fitNote(self::NOTE_CUTOFF_KEPT_OPEN . self::noteTime($now ?? now()));
    }

    public static function autoCloseNote(string $reason, ?Carbon $now = null): string
    {
        return self::fitNote("ปิดรับสมัครอัตโนมัติ ({$reason}) " . self::noteTime($now ?? now()));
    }

    private static function noteTime(Carbon $time): string
    {
        return $time->copy()->setTimezone(self::NOTE_TIMEZONE)->format(self::NOTE_TIME_FORMAT);
    }

    // ตัดชื่อที่ยาวเกินออก ให้ยังคงขึ้นต้นด้วยข้อความเดิม (ใช้เช็คเครื่องหมาย) และไม่เกินขนาดคอลัมน์
    private static function fitNote(string $note): string
    {
        return mb_substr($note, 0, self::NOTE_MAX_LENGTH);
    }


    public static function generateCourseName($start_date, $end_date)
    {
        Carbon::setLocale('th');

        $start = Carbon::parse($start_date);
        $end = Carbon::parse($end_date);

        $thai_days = [
            'Sunday' => 'อา.',
            'Monday' => 'จ.',
            'Tuesday' => 'อ.',
            'Wednesday' => 'พ.',
            'Thursday' => 'พฤ.',
            'Friday' => 'ศ.',
            'Saturday' => 'ส.'
        ];

        $start_day_abbr = $thai_days[$start->format('l')]; // Get Thai abbreviation
        $start_day = $start->format('d'); // Get day
        $start_month = $start->translatedFormat('M'); // Get month
        $start_year = $start->year + 543; // Convert to Buddhist year (พ.ศ.)

        if ($start->equalTo($end)) {
            return "{$start_day_abbr} {$start_day} {$start_month}. {$start_year}";
        }

        $end_day_abbr = $thai_days[$end->format('l')];
        $end_day = $end->format('d');
        $end_month = $end->translatedFormat('M');
        $end_year = $end->year + 543;

        if ($start->format('m') === $end->format('m') && $start->format('Y') === $end->format('Y')) {
            return "{$start_day_abbr} {$start_day} - {$end_day_abbr} {$end_day} {$start_month}. {$start_year}";
        }

        return "{$start_day_abbr} {$start_day} {$start_month}. - {$end_day_abbr} {$end_day} {$end_month}. {$end_year}";
    }
}
