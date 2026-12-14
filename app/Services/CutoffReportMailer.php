<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * รายงานผลตัดรอบ 7 วันก่อนเริ่มคอร์ส ส่งทางอีเมลให้เจ้าหน้าที่ (ผู้รับตั้งค่าที่ config/services.php → cutoff_report)
 * ข้อมูลมาจากผลของ CourseAutoConfirmService::runCutoff(): คอร์สที่ตัดรอบ, ผู้ที่ระบบยืนยัน/ยกเลิก,
 * ผลการส่งอีเมล/SMS ให้ผู้สมัคร และรายชื่อที่เจ้าหน้าที่ต้องจัดการเอง
 */
class CutoffReportMailer
{
    public const VIEW = 'emails.cutoff_report';

    private const THAI_MONTHS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

    /**
     * ส่งรายงาน (เฉพาะการตัดรอบจริงที่มีคอร์ส) ส่งไม่สำเร็จจะบันทึก log แต่ไม่ทำให้การตัดรอบล้มเหลว
     */
    public function send(array $result, ?Carbon $runAt = null): bool
    {
        if (!$this->shouldSend($result)) {
            return false;
        }

        $recipients = $this->recipients();
        if (!$recipients['to']) {
            Log::warning('Cutoff report skipped: no recipient (CUTOFF_REPORT_TO)');
            return false;
        }

        try {
            (new GmailApiService())->sendEmail(
                implode(', ', $recipients['to']),
                $this->subject($result, $runAt),
                self::VIEW,
                $this->viewData($result, $runAt),
                null,
                [],
                $recipients['cc']
            );

            return true;
        } catch (\Throwable $e) {
            Log::error('Cutoff report email failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * ส่งเฉพาะการตัดรอบจริง (ไม่ใช่ dry run) ที่มีอะไรเกิดขึ้น: ปิดรับสมัคร / ยืนยัน / ยกเลิก / ตัดรอบผิดพลาด
     * รันซ้ำวันเดียวกัน (คอร์สปิดแล้ว ไม่มีอะไรเปลี่ยน) จึงไม่ส่งรายงานว่างซ้ำ
     */
    public function shouldSend(array $result): bool
    {
        if (!empty($result['dry_run'])) {
            return false;
        }

        foreach ($result['courses'] ?? [] as $course) {
            if (!empty($course['closed']) || !empty($course['confirmed']) || !empty($course['cancelled']) || isset($course['error'])) {
                return true;
            }
        }

        return false;
    }

    /** @return array{to: string[], cc: string[]} */
    public function recipients(): array
    {
        $to = $this->parseEmails(config('services.cutoff_report.to'));
        $cc = array_values(array_diff($this->parseEmails(config('services.cutoff_report.cc')), $to));

        return ['to' => $to, 'cc' => $cc];
    }

    public function subject(array $result, ?Carbon $runAt = null): string
    {
        $stats = $this->stats($result);
        $subject = sprintf(
            'รายงานตัดรอบ 7 วัน %s: %d คอร์ส ยืนยัน %d ยกเลิก %d',
            $this->thaiDate($runAt ?? now()),
            $stats['courses'],
            $stats['confirmed'],
            $stats['cancelled']
        );

        if ($stats['notify_failed'] || $stats['errors']) {
            $subject .= sprintf(' (ต้องตรวจสอบ %d)', $stats['notify_failed'] + $stats['errors']);
        }

        return $subject;
    }

    /** @return array{courses: int, confirmed: int, cancelled: int, waiting_staff: int, notify_failed: int, errors: int} */
    public function stats(array $result): array
    {
        $courses = $result['courses'] ?? [];
        $count = fn(string $key) => array_sum(array_map(fn($c) => count($c[$key] ?? []), $courses));

        return [
            'courses' => count($courses),
            'confirmed' => $count('confirmed'),
            'cancelled' => $count('cancelled'),
            'waiting_staff' => $count('waiting_staff'),
            'notify_failed' => $count('notify_failed'),
            'errors' => count(array_filter($courses, fn($c) => isset($c['error']))),
        ];
    }

    public function viewData(array $result, ?Carbon $runAt = null): array
    {
        $courses = array_map(function (array $course) {
            $course['date_text'] = !empty($course['date_start']) ? $this->thaiDate(Carbon::parse($course['date_start'])) : '-';
            return $course;
        }, $result['courses'] ?? []);

        return [
            'runAtText' => $this->thaiDate($runAt ?? now()) . ' ' . ($runAt ?? now())->format('H:i') . ' น.',
            'stats' => $this->stats($result),
            'courses' => $courses,
            'isDryRun' => !empty($result['dry_run']),
        ];
    }

    // วันที่แบบไทย เช่น 14 ธ.ค. 2569
    public function thaiDate(Carbon $date): string
    {
        return $date->day . ' ' . self::THAI_MONTHS[$date->month - 1] . ' ' . ($date->year + 543);
    }

    /** @return string[] */
    private function parseEmails(?string $list): array
    {
        $emails = array_map('trim', explode(',', (string) $list));

        return array_values(array_unique(array_filter($emails, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }
}
