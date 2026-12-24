<?php

namespace Tests\Unit;

use App\Services\NewStudentReport;
use Carbon\Carbon;
use Tests\TestCase;

class NewStudentReportTest extends TestCase
{
    private function report(): NewStudentReport
    {
        return app(NewStudentReport::class);
    }

    private function sample(): array
    {
        return [
            'courses' => [[
                'course_id' => 768,
                'course' => 'คอร์สเตโชวิปัสสนา',
                'location' => 'แก่งคอย',
                'date_start' => '2026-12-27',
                'has_van' => true,
                'van' => 1,
                'students' => [
                    [
                        'apply_id' => 1,
                        'name' => 'สมชาย ใจดี',
                        'phone' => '0810000001',
                        'latest' => ['course' => 'คอร์สสมาธิอานาปานสติ 4 วัน 3 คืน', 'location' => 'แก่งคอย', 'date_start' => '2026-11-27'],
                        'travel' => 'รถตู้',
                        'van' => true,
                    ],
                    [
                        'apply_id' => 2,
                        'name' => 'สมหญิง <b>ทดสอบ</b>',
                        'phone' => '-',
                        'latest' => null,
                        'travel' => 'เดินทางเอง',
                        'van' => false,
                    ],
                ],
            ]],
            'total' => 2,
            'van' => 1,
        ];
    }

    public function test_travel_label(): void
    {
        $this->assertSame('รถตู้', NewStudentReport::travelLabel('yes'));
        $this->assertSame('รถตู้', NewStudentReport::travelLabel('1'));
        $this->assertSame('เดินทางเอง', NewStudentReport::travelLabel('no'));
        $this->assertSame('เดินทางเอง', NewStudentReport::travelLabel(''));
        $this->assertSame('เดินทางเอง', NewStudentReport::travelLabel(null));
    }

    public function test_subject_counts_students_and_courses(): void
    {
        $subject = $this->report()->subject($this->sample(), Carbon::parse('2026-12-14 08:00'));

        $this->assertSame('รายชื่อศิษย์ใหม่คอร์สวิปัสสนา (รอยืนยัน) 14 ธ.ค. 2569: 2 คน 1 คอร์ส', $subject);
    }

    public function test_view_data_adds_thai_dates(): void
    {
        $data = $this->report()->viewData($this->sample(), Carbon::parse('2026-12-14 08:00'));

        $this->assertSame('14 ธ.ค. 2569 08:00 น.', $data['runAtText']);
        $this->assertSame('27 ธ.ค. 2569', $data['courses'][0]['date_text']);
        $this->assertSame('27 พ.ย. 2569', $data['courses'][0]['students'][0]['latest']['date_text']);
        $this->assertNull($data['courses'][0]['students'][1]['latest']);
    }

    public function test_renders_students_and_escapes_names(): void
    {
        $data = $this->report()->viewData($this->sample(), Carbon::parse('2026-12-14 08:00'));
        $html = view(NewStudentReport::VIEW, $data)->render();

        $this->assertStringContainsString('สมชาย ใจดี', $html);
        $this->assertStringContainsString('0810000001', $html);
        $this->assertStringContainsString('27 พ.ย. 2569', $html);
        $this->assertStringContainsString('คอร์สสมาธิอานาปานสติ 4 วัน 3 คืน', $html);
        $this->assertStringContainsString('รถตู้', $html);
        $this->assertStringContainsString('ไม่พบประวัติผ่านคอร์ส JTTM / อานาฯ', $html);
        $this->assertStringContainsString('สมหญิง &lt;b&gt;ทดสอบ&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>ทดสอบ</b>', $html);
    }

    public function test_renders_empty_report(): void
    {
        $empty = ['courses' => [], 'total' => 0, 'van' => 0];
        $html = view(NewStudentReport::VIEW, $this->report()->viewData($empty, Carbon::parse('2026-12-14 08:00')))->render();

        $this->assertStringContainsString('ไม่มีศิษย์ใหม่ที่รอยืนยัน', $html);
    }
}
