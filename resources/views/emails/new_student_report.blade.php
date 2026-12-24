{{-- รายชื่อศิษย์ใหม่คอร์สวิปัสสนาที่รอยืนยัน (ส่งให้เจ้าหน้าที่ทุกเช้าวันจันทร์) — ข้อมูลจาก NewStudentReport::viewData()
     ใช้ inline style เพราะโปรแกรมอีเมลไม่โหลด CSS ภายนอก --}}
@php
    $th = 'padding:6px 8px;border:1px solid #d9d9d9;background:#f5f5f5;text-align:left;font-weight:600;';
    $td = 'padding:6px 8px;border:1px solid #d9d9d9;vertical-align:top;';
    $table = 'width:100%;border-collapse:collapse;font-size:14px;margin:4px 0 16px;';
@endphp
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <title>รายชื่อศิษย์ใหม่คอร์สวิปัสสนา (รอยืนยัน)</title>
</head>

<body style="margin:0;padding:16px;background:#ffffff;font-family:Tahoma,Arial,sans-serif;color:#222;font-size:14px;">
    <div style="max-width:1000px;margin:0 auto;">
        <h2 style="margin:0 0 4px;font-size:20px;">รายชื่อศิษย์ใหม่คอร์สวิปัสสนา (รอยืนยัน)</h2>
        <p style="margin:0 0 16px;color:#666;">ข้อมูล ณ {{ $runAtText }}</p>

        <table style="{{ $table }}width:auto;">
            <tr>
                <th style="{{ $th }}">ศิษย์ใหม่รอยืนยัน</th>
                <th style="{{ $th }}">คอร์ส</th>
                <th style="{{ $th }}">ขอรถตู้</th>
            </tr>
            <tr>
                <td style="{{ $td }}font-size:18px;color:#b26a00;font-weight:700;">{{ $total }}</td>
                <td style="{{ $td }}font-size:18px;">{{ count($courses) }}</td>
                <td style="{{ $td }}font-size:18px;">{{ $van }}</td>
            </tr>
        </table>

        @forelse ($courses as $course)
            <div style="border-top:3px solid #2e7d32;padding-top:10px;margin-top:20px;">
                <h3 style="margin:0 0 2px;font-size:17px;">{{ $course['course'] }}
                    <span style="font-weight:400;color:#555;">— {{ $course['location'] }}</span>
                </h3>
                <p style="margin:0 0 8px;color:#666;font-size:13px;">
                    เริ่มคอร์ส {{ $course['date_text'] }} · รหัสคอร์ส {{ $course['course_id'] }}
                    · ศิษย์ใหม่รอยืนยัน {{ count($course['students']) }} คน@if ($course['has_van']) · ขอรถตู้ {{ $course['van'] }} คน @endif
                </p>

                <table style="{{ $table }}">
                    <tr>
                        <th style="{{ $th }}width:32px;">#</th>
                        <th style="{{ $th }}">ชื่อ-สกุล</th>
                        <th style="{{ $th }}">โทรศัพท์</th>
                        <th style="{{ $th }}">คอร์ส JTTM / อานาฯ ล่าสุด</th>
                        <th style="{{ $th }}">การเดินทาง</th>
                    </tr>
                    @foreach ($course['students'] as $i => $s)
                        <tr>
                            <td style="{{ $td }}">{{ $i + 1 }}</td>
                            <td style="{{ $td }}">{{ $s['name'] }}</td>
                            <td style="{{ $td }}white-space:nowrap;">{{ $s['phone'] }}</td>
                            <td style="{{ $td }}">
                                @if ($s['latest'])
                                    <span style="white-space:nowrap;">{{ $s['latest']['date_text'] }}</span>
                                    · {{ $s['latest']['location'] }}<br>
                                    <span style="color:#666;font-size:12px;">{{ $s['latest']['course'] }}</span>
                                @else
                                    <span style="color:#c62828;">ไม่พบประวัติผ่านคอร์ส JTTM / อานาฯ</span>
                                @endif
                            </td>
                            <td style="{{ $td }}white-space:nowrap;{{ $s['van'] ? 'color:#1565c0;font-weight:600;' : '' }}">
                                {{ $s['travel'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @empty
            <p style="padding:12px;background:#f5f5f5;border:1px solid #d9d9d9;">
                ไม่มีศิษย์ใหม่ที่รอยืนยันในคอร์สวิปัสสนาที่ยังไม่เริ่ม
            </p>
        @endforelse

        <p style="margin:24px 0 0;color:#888;font-size:12px;">
            ศิษย์ใหม่ = ยังไม่เคยผ่านการอบรมคอร์สวิปัสสนา · แสดงเฉพาะใบสมัครสถานะ "ยื่นใบสมัคร" ของคอร์สวิปัสสนาที่ยังไม่เริ่ม<br>
            "คอร์ส JTTM / อานาฯ ล่าสุด" = คอร์สการเดินทางสู่จิตใจ / อานาปานสติ ล่าสุดที่ผ่านการอบรม<br>
            อีเมลนี้ส่งอัตโนมัติจากระบบรับสมัครคอร์ส ทุกวันจันทร์ 08:00 น.
        </p>
    </div>
</body>

</html>
