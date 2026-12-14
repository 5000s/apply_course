<?php

namespace Tests\Unit;

use App\Services\CutoffReportMailer;
use Carbon\Carbon;
use Tests\TestCase; // ต้องบูต Laravel เพื่อใช้ config() และเรนเดอร์ Blade (ไม่ได้ query DB)

class CutoffReportMailerTest extends TestCase
{
    private function row(string $name, bool $email = true, bool $sms = true, array $extra = []): array
    {
        return [
            'apply_id' => crc32($name),
            'name' => $name,
            'gender' => 'ชาย',
            'age' => 52,
            'buddhism' => 'ภิกษุ',
            'student_type' => 'ศิษย์อานาปานสติ',
            'phone' => '0812345678',
            'email_address' => 'a@example.com',
            'applied_at' => '2026-12-01 10:00:00',
            'email' => $email,
            'sms' => $sms,
        ] + $extra;
    }

    private function result(bool $dryRun = false): array
    {
        $failed = $this->row('สมชาย ส่งไม่ได้', true, false);

        return [
            'date_start' => '2026-12-21',
            'dry_run' => $dryRun,
            'courses' => [
                [
                    'course_id' => 857,
                    'course' => 'อานาปานสติ 1 วัน',
                    'location' => 'หาดใหญ่',
                    'date_start' => '2026-12-21',
                    'closed' => true,
                    'limits' => ['male_limit' => 10, 'female_limit' => 10, 'max_limit' => 20],
                    'confirmed_before' => ['male' => 3, 'female' => 4, 'total' => 7],
                    'confirmed_after' => ['male' => 5, 'female' => 4, 'total' => 9],
                    'confirmed' => [$this->row('สมหญิง ส่งได้'), $failed],
                    'cancelled' => [$this->row('สมศักดิ์ ที่นั่งเต็ม')],
                    'waiting_staff' => [$this->row('ศิษย์ใหม่ รอ')],
                    'notify_failed' => [$failed + ['action' => 'confirmed']],
                ],
                ['course_id' => 858, 'error' => 'DB down'],
            ],
        ];
    }

    public function test_stats_count_every_section(): void
    {
        $stats = (new CutoffReportMailer())->stats($this->result());

        $this->assertSame(
            ['courses' => 2, 'confirmed' => 2, 'cancelled' => 1, 'waiting_staff' => 1, 'notify_failed' => 1, 'errors' => 1],
            $stats
        );
    }

    public function test_sends_only_for_real_runs_with_courses(): void
    {
        $mailer = new CutoffReportMailer();

        $this->assertTrue($mailer->shouldSend($this->result()));
        $this->assertFalse($mailer->shouldSend($this->result(true)));
        $this->assertFalse($mailer->shouldSend(['dry_run' => false, 'courses' => []]));
    }

    public function test_same_day_rerun_with_no_changes_sends_nothing(): void
    {
        $rerun = ['dry_run' => false, 'courses' => [[
            'course_id' => 857, 'closed' => false, 'confirmed' => [], 'cancelled' => [],
            'waiting_staff' => [$this->row('ยังรอ')], 'notify_failed' => [],
        ]]];

        $this->assertFalse((new CutoffReportMailer())->shouldSend($rerun));
    }

    public function test_sends_when_course_was_only_closed(): void
    {
        $closedOnly = ['dry_run' => false, 'courses' => [['course_id' => 1, 'closed' => true, 'confirmed' => [], 'cancelled' => []]]];

        $this->assertTrue((new CutoffReportMailer())->shouldSend($closedOnly));
    }

    public function test_dry_run_preview_shows_banner(): void
    {
        $mailer = new CutoffReportMailer();

        $this->assertStringContainsString('ตัวอย่าง (dry run)', view(CutoffReportMailer::VIEW, $mailer->viewData($this->result(true)))->render());
        $this->assertStringNotContainsString('ตัวอย่าง (dry run)', view(CutoffReportMailer::VIEW, $mailer->viewData($this->result()))->render());
    }

    public function test_subject_has_thai_date_counts_and_items_to_check(): void
    {
        $subject = (new CutoffReportMailer())->subject($this->result(), Carbon::parse('2026-12-14 08:30'));

        $this->assertSame('รายงานตัดรอบ 7 วัน 14 ธ.ค. 2569: 2 คอร์ส ยืนยัน 2 ยกเลิก 1 (ต้องตรวจสอบ 2)', $subject);
    }

    public function test_subject_has_no_check_note_when_all_sent(): void
    {
        $result = ['dry_run' => false, 'courses' => [['course_id' => 1, 'confirmed' => [$this->row('a')]]]];

        $this->assertStringEndsWith('ยืนยัน 1 ยกเลิก 0', (new CutoffReportMailer())->subject($result, Carbon::parse('2026-01-05')));
    }

    public function test_recipients_parse_lists_and_drop_invalid_and_duplicate_cc(): void
    {
        config([
            'services.cutoff_report.to' => 'info@bodhidhammayan.org, bad-address',
            'services.cutoff_report.cc' => 'rachata.wkw@gmail.com,info@bodhidhammayan.org',
        ]);

        $this->assertSame(
            ['to' => ['info@bodhidhammayan.org'], 'cc' => ['rachata.wkw@gmail.com']],
            (new CutoffReportMailer())->recipients()
        );
    }

    public function test_default_recipients(): void
    {
        $recipients = (new CutoffReportMailer())->recipients();

        $this->assertSame(['info@bodhidhammayan.org'], $recipients['to']);
        $this->assertSame(['rachata.wkw@gmail.com'], $recipients['cc']);
    }

    public function test_report_view_renders_courses_people_and_failures(): void
    {
        $mailer = new CutoffReportMailer();
        $html = view(CutoffReportMailer::VIEW, $mailer->viewData($this->result(), Carbon::parse('2026-12-14 08:30')))->render();

        $this->assertStringContainsString('14 ธ.ค. 2569 08:30 น.', $html);
        $this->assertStringContainsString('อานาปานสติ 1 วัน', $html);
        $this->assertStringContainsString('เริ่มคอร์ส 21 ธ.ค. 2569', $html);
        $this->assertStringContainsString('ต้องติดต่อผู้สมัครเอง (1 คน)', $html);
        $this->assertStringContainsString('สมศักดิ์ ที่นั่งเต็ม', $html);
        $this->assertStringContainsString('ศิษย์ใหม่ รอ', $html);
        $this->assertStringContainsString('ตัดรอบคอร์สนี้ไม่สำเร็จ: DB down', $html);
        $this->assertStringContainsString('5 / 10', $html);
    }

    public function test_report_view_shows_send_history(): void
    {
        $sentAt = [
            'apply' => ['email' => '2026-12-01 10:05', 'sms' => '2026-12-01 10:06'],
            'confirm' => ['email' => null, 'sms' => null],
            'cancel' => ['email' => null, 'sms' => null],
            'remind' => ['email' => null, 'sms' => null],
        ];
        $result = ['dry_run' => false, 'courses' => [[
            'course_id' => 1,
            'waiting_staff' => [$this->row('รอ', true, true, ['sent_at' => $sentAt])],
            'confirmed' => [$this->row('ไม่เคยได้รับ')],
        ]]];

        $html = view(CutoffReportMailer::VIEW, (new CutoffReportMailer())->viewData($result))->render();

        $this->assertStringContainsString('สมัคร: อีเมล 1/12 10:05 · SMS 1/12 10:06', $html);
        $this->assertStringNotContainsString('ยืนยัน: ', $html);
    }

    public function test_report_view_shows_applicant_counts_and_full_list(): void
    {
        $result = ['dry_run' => false, 'courses' => [[
            'course_id' => 1,
            'applicant_counts' => ['total' => 4, 'auto' => 1, 'admin' => 1, 'pending' => 1, 'cancelled' => 1, 'other' => 0],
            'applicants' => [
                $this->row('ออโต้', true, true, ['status' => 'auto']),
                $this->row('แอดมิน', true, true, ['status' => 'admin']),
                $this->row('รอคิว', true, true, ['status' => 'pending']),
                $this->row('ยุติ', true, true, ['status' => 'other', 'state' => 'ยุติกลางคัน']),
            ],
        ]]];

        $html = view(CutoffReportMailer::VIEW, (new CutoffReportMailer())->viewData($result))->render();

        $this->assertStringContainsString('ระบบยืนยัน (Auto)', $html);
        $this->assertStringContainsString('เหลือต้องยืนยัน', $html);
        $this->assertStringContainsString('รายชื่อผู้สมัครทั้งหมด (4 คน)', $html);
        $this->assertStringContainsString('แอดมินยืนยัน', $html);
        $this->assertStringContainsString('ยุติกลางคัน', $html);
        $this->assertStringContainsString('ประเภทศิษย์', $html);
        $this->assertStringContainsString('พระ/ฆราวาส', $html);
        $this->assertStringContainsString('ภิกษุ', $html);
        $this->assertStringContainsString('>52<', $html);
        $this->assertStringContainsString('ศิษย์อานาปานสติ', $html);
    }

    public function test_report_view_escapes_applicant_names(): void
    {
        $result = ['dry_run' => false, 'courses' => [['course_id' => 1, 'confirmed' => [$this->row('<script>x</script>')]]]];
        $html = view(CutoffReportMailer::VIEW, (new CutoffReportMailer())->viewData($result))->render();

        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
