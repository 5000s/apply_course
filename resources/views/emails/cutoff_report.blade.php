{{-- รายงานผลตัดรอบ 7 วันก่อนเริ่มคอร์ส (ส่งให้เจ้าหน้าที่) — ข้อมูลจาก CutoffReportMailer::viewData()
     ใช้ inline style เพราะโปรแกรมอีเมลไม่โหลด CSS ภายนอก --}}
@php
    $th = 'padding:6px 8px;border:1px solid #d9d9d9;background:#f5f5f5;text-align:left;font-weight:600;';
    $td = 'padding:6px 8px;border:1px solid #d9d9d9;vertical-align:top;';
    $table = 'width:100%;border-collapse:collapse;font-size:14px;margin:4px 0 16px;';
    $sent = fn($ok) => $ok
        ? '<span style="color:#1e7e34;font-weight:600;white-space:nowrap;">✓ ส่งแล้ว</span>'
        : '<span style="color:#c62828;font-weight:600;white-space:nowrap;">✗ ไม่ได้ส่ง</span>';
    $actionText = ['confirmed' => 'ยืนยัน', 'cancelled' => 'ยกเลิก (ที่นั่งเต็ม)'];
    // สถานะผู้สมัคร (CourseAutoConfirmService::applicantStatus) → [ข้อความ, สี]
    $statusText = [
        'auto' => ['ระบบยืนยัน', '#1e7e34'],
        'admin' => ['แอดมินยืนยัน', '#1565c0'],
        'pending' => ['รอยืนยัน', '#b26a00'],
        'cancelled' => ['ยกเลิก', '#c62828'],
    ];
    // ประวัติการแจ้งผู้สมัคร (sent_at จาก CourseAutoConfirmService::sentTimes) เช่น "สมัคร: อีเมล 1/12 10:05 · SMS 1/12 10:05"
    $history = function (?array $sentAt) {
        $labels = ['apply' => 'สมัคร', 'confirm' => 'ยืนยัน', 'cancel' => 'ยกเลิก', 'remind' => 'เตือน 3 วัน'];
        $lines = [];
        foreach ($labels as $event => $label) {
            $parts = [];
            foreach (['email' => 'อีเมล', 'sms' => 'SMS'] as $channel => $channelLabel) {
                if (!empty($sentAt[$event][$channel])) {
                    $parts[] = $channelLabel . ' ' . \Carbon\Carbon::parse($sentAt[$event][$channel])->format('j/n H:i');
                }
            }
            if ($parts) {
                $lines[] = e($label . ': ' . implode(' · ', $parts));
            }
        }

        return $lines ? implode('<br>', $lines) : '<span style="color:#888;">—</span>';
    };
    $failedRows = collect($courses)->flatMap(fn($c) => collect($c['notify_failed'] ?? [])
        ->map(fn($r) => $r + ['course_text' => ($c['course'] ?? '') . ' ' . ($c['location'] ?? '') . ' (' . $c['date_text'] . ')']));
@endphp
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <title>รายงานตัดรอบ 7 วันก่อนเริ่มคอร์ส</title>
</head>

<body style="margin:0;padding:16px;background:#ffffff;font-family:Tahoma,Arial,sans-serif;color:#222;font-size:14px;">
    <div style="max-width:1100px;margin:0 auto;">
        <h2 style="margin:0 0 4px;font-size:20px;">รายงานผลตัดรอบ 7 วันก่อนเริ่มคอร์ส</h2>
        <p style="margin:0 0 16px;color:#666;">ระบบทำงานเมื่อ {{ $runAtText }}</p>

        @if (!empty($isDryRun))
            <p style="margin:0 0 16px;padding:8px;background:#fff8e1;border:1px solid #b26a00;color:#7a4a00;">
                ตัวอย่าง (dry run): ยังไม่ได้เปลี่ยนสถานะใบสมัครและยังไม่ได้ส่งอีเมล/SMS จริง ช่อง "อีเมลแจ้ง / SMS แจ้ง" จึงแสดง "ไม่ได้ส่ง" ทุกแถว
            </p>
        @endif

        <table style="{{ $table }}">
            <tr>
                <th style="{{ $th }}">คอร์สที่ตัดรอบ</th>
                <th style="{{ $th }}">ระบบยืนยัน</th>
                <th style="{{ $th }}">ระบบยกเลิก (ที่นั่งเต็ม)</th>
                <th style="{{ $th }}">รอเจ้าหน้าที่ยืนยัน</th>
                <th style="{{ $th }}">แจ้งผู้สมัครไม่สำเร็จ</th>
            </tr>
            <tr>
                <td style="{{ $td }}font-size:18px;">{{ $stats['courses'] }}</td>
                <td style="{{ $td }}font-size:18px;color:#1e7e34;">{{ $stats['confirmed'] }}</td>
                <td style="{{ $td }}font-size:18px;color:#c62828;">{{ $stats['cancelled'] }}</td>
                <td style="{{ $td }}font-size:18px;color:#b26a00;">{{ $stats['waiting_staff'] }}</td>
                <td style="{{ $td }}font-size:18px;{{ $stats['notify_failed'] ? 'color:#c62828;font-weight:700;' : '' }}">
                    {{ $stats['notify_failed'] }}</td>
            </tr>
        </table>

        @if ($failedRows->isNotEmpty())
            <div style="border:2px solid #c62828;border-radius:6px;padding:12px;margin:0 0 20px;background:#fff5f5;">
                <h3 style="margin:0 0 6px;font-size:16px;color:#c62828;">ต้องติดต่อผู้สมัครเอง ({{ $failedRows->count() }} คน)</h3>
                <p style="margin:0 0 8px;">สถานะใบสมัครเปลี่ยนแล้ว แต่ระบบส่งอีเมลหรือ SMS แจ้งผู้สมัครไม่สำเร็จ</p>
                <table style="{{ $table }}margin-bottom:0;">
                    <tr>
                        <th style="{{ $th }}">คอร์ส</th>
                        <th style="{{ $th }}">ชื่อ</th>
                        <th style="{{ $th }}">ผลการสมัคร</th>
                        <th style="{{ $th }}">โทรศัพท์</th>
                        <th style="{{ $th }}">อีเมล</th>
                        <th style="{{ $th }}">อีเมลแจ้ง</th>
                        <th style="{{ $th }}">SMS แจ้ง</th>
                    </tr>
                    @foreach ($failedRows as $row)
                        <tr>
                            <td style="{{ $td }}">{{ $row['course_text'] }}</td>
                            <td style="{{ $td }}">{{ $row['name'] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $actionText[$row['action'] ?? ''] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $row['phone'] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $row['email_address'] ?? '-' }}</td>
                            <td style="{{ $td }}">{!! $sent(!empty($row['email'])) !!}</td>
                            <td style="{{ $td }}">{!! $sent(!empty($row['sms'])) !!}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        @foreach ($courses as $course)
            <div style="border-top:3px solid #2e7d32;padding-top:10px;margin-top:8px;">
                <h3 style="margin:0 0 4px;font-size:17px;">
                    {{ $course['course'] ?? 'คอร์ส #' . $course['course_id'] }}
                    <span style="font-weight:400;color:#555;">— {{ $course['location'] ?? '' }}</span>
                </h3>
                <p style="margin:0 0 8px;color:#555;">
                    เริ่มคอร์ส {{ $course['date_text'] }} · รหัสคอร์ส {{ $course['course_id'] }}
                    @if (!empty($course['closed']))
                        · ปิดรับสมัครแล้ว
                    @endif
                </p>

                @if (isset($course['error']))
                    <p style="margin:0 0 16px;padding:8px;background:#fff5f5;border:1px solid #c62828;color:#c62828;">
                        ตัดรอบคอร์สนี้ไม่สำเร็จ: {{ $course['error'] }} — กรุณาตรวจสอบใบสมัครของคอร์สนี้เอง
                    </p>
                @else
                    @php
                        $limits = $course['limits'] ?? [];
                        $before = $course['confirmed_before'] ?? [];
                        $after = $course['confirmed_after'] ?? [];
                    @endphp
                    <table style="{{ $table }}width:auto;">
                        <tr>
                            <th style="{{ $th }}">ที่นั่ง (ยืนยันแล้ว / จำนวนรับ)</th>
                            <th style="{{ $th }}">ชาย</th>
                            <th style="{{ $th }}">หญิง</th>
                            <th style="{{ $th }}">รวม</th>
                        </tr>
                        <tr>
                            <td style="{{ $td }}">ก่อนตัดรอบ</td>
                            <td style="{{ $td }}">{{ $before['male'] ?? 0 }} / {{ $limits['male_limit'] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $before['female'] ?? 0 }} / {{ $limits['female_limit'] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $before['total'] ?? 0 }} / {{ $limits['max_limit'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="{{ $td }}">หลังตัดรอบ</td>
                            <td style="{{ $td }}">{{ $after['male'] ?? 0 }} / {{ $limits['male_limit'] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $after['female'] ?? 0 }} / {{ $limits['female_limit'] ?? '-' }}</td>
                            <td style="{{ $td }}">{{ $after['total'] ?? 0 }} / {{ $limits['max_limit'] ?? '-' }}</td>
                        </tr>
                    </table>

                    @if (isset($course['applicant_counts']))
                        @php $ac = $course['applicant_counts']; @endphp
                        <table style="{{ $table }}width:auto;">
                            <tr>
                                <th style="{{ $th }}">ผู้สมัครทั้งหมด</th>
                                <th style="{{ $th }}">ระบบยืนยัน (Auto)</th>
                                <th style="{{ $th }}">แอดมินยืนยัน</th>
                                <th style="{{ $th }}">เหลือต้องยืนยัน</th>
                                <th style="{{ $th }}">ยกเลิก</th>
                                @if (!empty($ac['other']))
                                    <th style="{{ $th }}">อื่นๆ</th>
                                @endif
                            </tr>
                            <tr>
                                <td style="{{ $td }}font-size:18px;">{{ $ac['total'] }}</td>
                                <td style="{{ $td }}font-size:18px;color:#1e7e34;">{{ $ac['auto'] }}</td>
                                <td style="{{ $td }}font-size:18px;color:#1565c0;">{{ $ac['admin'] }}</td>
                                <td style="{{ $td }}font-size:18px;color:#b26a00;{{ $ac['pending'] ? 'font-weight:700;' : '' }}">{{ $ac['pending'] }}</td>
                                <td style="{{ $td }}font-size:18px;color:#c62828;">{{ $ac['cancelled'] }}</td>
                                @if (!empty($ac['other']))
                                    <td style="{{ $td }}font-size:18px;">{{ $ac['other'] }}</td>
                                @endif
                            </tr>
                        </table>
                    @endif

                    @foreach ([
                        'confirmed' => ['ระบบยืนยัน', '#1e7e34', true],
                        'cancelled' => ['ระบบยกเลิก (ที่นั่งเต็ม)', '#c62828', true],
                        'waiting_staff' => ['รอเจ้าหน้าที่ยืนยัน (ระบบไม่ได้ส่งอะไรให้ผู้สมัคร)', '#b26a00', false],
                    ] as $key => [$label, $color, $showSent])
                        @php $rows = $course[$key] ?? []; @endphp
                        <h4 style="margin:8px 0 2px;font-size:15px;color:{{ $color }};">{{ $label }} ({{ count($rows) }} คน)</h4>
                        @if (count($rows) === 0)
                            <p style="margin:0 0 12px;color:#888;">— ไม่มี —</p>
                        @else
                            <table style="{{ $table }}">
                                <tr>
                                    <th style="{{ $th }}width:32px;">#</th>
                                    <th style="{{ $th }}">ชื่อ</th>
                                    <th style="{{ $th }}">เพศ</th>
                                    <th style="{{ $th }}">อายุ</th>
                                    <th style="{{ $th }}">พระ/ฆราวาส</th>
                                    <th style="{{ $th }}">ประเภทศิษย์</th>
                                    <th style="{{ $th }}">โทรศัพท์</th>
                                    <th style="{{ $th }}">อีเมล</th>
                                    <th style="{{ $th }}">สมัครเมื่อ</th>
                                    @if ($showSent)
                                        <th style="{{ $th }}">อีเมลแจ้ง</th>
                                        <th style="{{ $th }}">SMS แจ้ง</th>
                                    @endif
                                    <th style="{{ $th }}">ประวัติการแจ้ง</th>
                                </tr>
                                @foreach ($rows as $i => $row)
                                    <tr>
                                        <td style="{{ $td }}">{{ $i + 1 }}</td>
                                        <td style="{{ $td }}">{{ $row['name'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['gender'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['age'] ?? '-' }}</td>
                                        <td style="{{ $td }}white-space:nowrap;">{{ $row['buddhism'] ?? '-' }}</td>
                                        <td style="{{ $td }}white-space:nowrap;">{{ $row['student_type'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['phone'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['email_address'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['applied_at'] ?? '-' }}</td>
                                        @if ($showSent)
                                            <td style="{{ $td }}">{!! $sent(!empty($row['email'])) !!}</td>
                                            <td style="{{ $td }}">{!! $sent(!empty($row['sms'])) !!}</td>
                                        @endif
                                        <td style="{{ $td }}font-size:12px;min-width:170px;">{!! $history($row['sent_at'] ?? null) !!}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endforeach

                    @if (isset($course['applicants']))
                        <h4 style="margin:12px 0 2px;font-size:15px;">รายชื่อผู้สมัครทั้งหมด ({{ count($course['applicants']) }} คน)</h4>
                        @if (count($course['applicants']) === 0)
                            <p style="margin:0 0 12px;color:#888;">— ไม่มี —</p>
                        @else
                            <table style="{{ $table }}">
                                <tr>
                                    <th style="{{ $th }}width:32px;">#</th>
                                    <th style="{{ $th }}">ชื่อ</th>
                                    <th style="{{ $th }}">สถานะ</th>
                                    <th style="{{ $th }}">เพศ</th>
                                    <th style="{{ $th }}">อายุ</th>
                                    <th style="{{ $th }}">พระ/ฆราวาส</th>
                                    <th style="{{ $th }}">ประเภทศิษย์</th>
                                    <th style="{{ $th }}">โทรศัพท์</th>
                                    <th style="{{ $th }}">อีเมล</th>
                                    <th style="{{ $th }}">สมัครเมื่อ</th>
                                    <th style="{{ $th }}">ประวัติการแจ้ง</th>
                                </tr>
                                @foreach ($course['applicants'] as $i => $row)
                                    @php [$label, $color] = $statusText[$row['status'] ?? ''] ?? [$row['state'] ?? '-', '#555']; @endphp
                                    <tr>
                                        <td style="{{ $td }}">{{ $i + 1 }}</td>
                                        <td style="{{ $td }}">{{ $row['name'] ?? '-' }}</td>
                                        <td style="{{ $td }}color:{{ $color }};font-weight:600;white-space:nowrap;">{{ $label }}</td>
                                        <td style="{{ $td }}">{{ $row['gender'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['age'] ?? '-' }}</td>
                                        <td style="{{ $td }}white-space:nowrap;">{{ $row['buddhism'] ?? '-' }}</td>
                                        <td style="{{ $td }}white-space:nowrap;">{{ $row['student_type'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['phone'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['email_address'] ?? '-' }}</td>
                                        <td style="{{ $td }}">{{ $row['applied_at'] ?? '-' }}</td>
                                        <td style="{{ $td }}font-size:12px;min-width:170px;">{!! $history($row['sent_at'] ?? null) !!}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif
                @endif
            </div>
        @endforeach

        <p style="margin:24px 0 0;color:#888;font-size:12px;">
            "ไม่ได้ส่ง" = ส่งไม่สำเร็จ หรือผู้สมัครไม่มีอีเมล / เบอร์มือถือไทย<br>
            "ระบบยืนยัน" = ระบบยืนยันตอนสมัครหรือตอนตัดรอบ, "แอดมินยืนยัน" = เจ้าหน้าที่เปลี่ยนสถานะเป็นยืนยันแล้วเอง (นับเฉพาะผู้เข้าอบรม)<br>
            "ประวัติการแจ้ง" = ข้อความที่ระบบเคยส่งให้ผู้สมัครสำเร็จ (วัน/เดือน เวลา) รวมรอบนี้ ส่งซ้ำแสดงครั้งล่าสุด<br>
            อีเมลนี้ส่งอัตโนมัติจากระบบรับสมัครคอร์ส หลังตัดรอบ 7 วันก่อนเริ่มคอร์ส (ทุกวัน 08:30 น. เฉพาะวันที่มีคอร์สถึงวันตัดรอบ)
        </p>
    </div>
</body>

</html>
