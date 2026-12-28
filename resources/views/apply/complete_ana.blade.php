@extends('layouts.bodhi')

@section('title', ($lang ?? 'th') === 'th' ? 'ยืนยันสมัครคอร์สเรียบร้อย' : 'Application Confirmed')

@section('content')
    @php
        $lang = $lang ?? 'th';

        $t = [
            'th' => [
                'header_success' => 'ยืนยันสมัครคอร์สเรียบร้อย',
                'header_reminder' => 'แจ้งเตือนการเข้าคอร์ส',
                'reminder_msg' => 'คอร์สที่ท่านได้รับการยืนยันแล้ว จะเริ่มในอีก <strong>:days วัน</strong> <br>
                                กรุณาตรวจสอบรายละเอียดด้านล่างและเตรียมตัวให้พร้อม',
                'dear_applicant' => 'เรียนท่านผู้สมัครหรือตัวแทน ที่นับถือ',
                'fallback_phone' => '02-117-4063 ถึง 64',
                'read_rules' => '*** กรุณาอ่านหลักเกณฑ์เกี่ยวกับการรับสมัคร กฎ และ ระเบียบของธรรมสถานโดยละเอียด ได้ที่',
                'strict_follow' => 'และปฏิบัติตามโดยเคร่งครัด *',
                'rule_clothing' =>
                    '<strong>เครื่องแต่งกาย :</strong> ชุดขาวปฏิบัติธรรม หรือเสื้อขาวล้วนและผ้าถุงหรือกางเกงขายาวสีขาว "ห้ามใส่เสื้อยืด"',
                'rule_appearance' =>
                    '<strong>ห้ามผู้ทำสีผมและทาเล็บทุกชนิด</strong> เข้ารับการอบรมปฏิบัติภาวนา และต้องตัดเล็บสั้น รวมทั้งหากผมยาวจะต้องรวบผมให้เรียบร้อย',
                'details_header' => 'รายละเอียด',
                'name_label' => 'ชื่อผู้สมัคร :',
                'email' => 'อีเมล :',
                'phone' => 'เบอร์โทรศัพท์ :',
                'course_label' => 'คอร์สที่สมัคร :',
                'date_prefix' => 'วันที่',
                'arrive_before' => 'ผู้ปฏิบัติควรมาถึงก่อนเวลา :time ของวันเริ่มคอร์ส',
                'emergency_notice' =>
                    'กรณีเกิดเหตุฉุกเฉินจนไม่สามารถเข้าร่วมคอร์สได้ กรุณาแจ้งเจ้าหน้าที่มูลนิธิฯ ที่หมายเลข :phone ทั้งนี้ มูลนิธิฯ ขอสงวนสิทธิ์งดรับสมัครเข้าร่วมคอร์สในอนาคต หากไม่มาเข้าคอร์สโดยไม่แจ้งล่วงหน้า',
                'van_notice' =>
                    'หากท่านประสงค์เดินทางไปธรรมสถานด้วยรถตู้สาธารณะที่มูลนิธิฯ จัดให้ กรุณาจองที่นั่งล่วงหน้าที่เบอร์โทรศัพท์มูลนิธิฯ :phone',
                'regards' => 'ด้วยความนับถือ',
                'team' => 'ทีมงาน',
                'back_home' => 'กลับสู่หน้าหลัก',
                'back_apply' => 'กลับสู่หน้าสมัคร',
            ],
            'en' => [
                'header_success' => 'Application Confirmed',
                'header_reminder' => 'Course Reminder',
                'reminder_msg' => 'Your confirmed course starts in <strong>:days days</strong>. <br>
                                Please check the details below and get ready.',
                'dear_applicant' => 'Dear Applicant',
                'fallback_phone' => '02-117-4063 to 64',
                'read_rules' => '*** Please read the rules and regulations details at',
                'strict_follow' => 'and follow strictly *',
                'rule_clothing' =>
                    '<strong>Clothing :</strong> White practice set or plain white shirt and white sarong/trousers. "No T-shirts allowed"',
                'rule_appearance' =>
                    '<strong>No colored hair or painted nails</strong> allowed. Nails must be short. Long hair must be tied properly.',
                'details_header' => 'Details',
                'name_label' => 'Applicant Name :',
                'email' => 'Email :',
                'phone' => 'Phone :',
                'course_label' => 'Applied Course :',
                'date_prefix' => 'Date',
                'arrive_before' => 'Participants should arrive before :time on the first day of the course',
                'emergency_notice' =>
                    'In the event of an emergency that prevents attendance, please notify the staff at :phone The Foundation reserves the right to deny course registration in the future to those who fail to attend without prior notice.',
                'van_notice' =>
                    'If you prefer to travel to the retreat by the public van provided by the Foundation, please reserve your seat in advance at the Foundation phone number :phone',
                'regards' => 'Best Regards,',
                'team' => 'Team',
                'back_home' => 'Back to Home',
                'back_apply' => 'Back to Apply',
            ],
        ];
        $txt = $t[$lang];

        // อีเมลแจ้งเตือนก่อนเริ่มคอร์ส ใช้หน้านี้โดยเปลี่ยนหัวข้อและข้อความด้านบน
        $isReminder = !empty($is_reminder);
        $headerText = $isReminder ? $txt['header_reminder'] : $txt['header_success'];
        $reminderMessage = $isReminder ? str_replace(':days', (string) ($reminder_days ?? ''), $txt['reminder_msg']) : null;

        // กล่องเหลือง: กรณีฉุกเฉินแจ้งเบอร์ของสถานที่ (ไม่มีเบอร์ = เบอร์มูลนิธิฯ)
        $emergencyPhone = trim((string) ($location->phone ?? '')) ?: $txt['fallback_phone'];
        $noticeParts = explode(':phone', $txt['emergency_notice']);

        // สระบุรี: แจ้งผู้สมัครที่ต้องการเดินทางด้วยรถตู้สาธารณะของมูลนิธิฯ ให้จองที่นั่งที่เบอร์มูลนิธิฯ
        $vanNotice = ($location->id ?? null) === \App\Models\Course::LOCATION_SARABURI
            ? str_replace(':phone', $txt['fallback_phone'], $txt['van_notice'])
            : null;

        $member = $apply->member;
        $course = $apply->course;

        // คำนำหน้าชื่อผู้สมัครตามสถานะ (buddhism): ฆราวาส=คุณ, ภิกษุ=พระคุณเจ้า, แม่ชี=แม่ชี
        if ($lang === 'en') {
            $namePrefixMap = [
                'ฆราวาส' => $member->gender === 'ชาย' ? 'Mr.' : 'Ms.',
                'ภิกษุ' => 'Venerable',
                'แม่ชี' => 'Maechee',
            ];
        } else {
            $namePrefixMap = [
                'ฆราวาส' => 'คุณ',
                'ภิกษุ' => 'พระคุณเจ้า',
                'แม่ชี' => 'แม่ชี',
            ];
        }
        $namePrefix = $namePrefixMap[$member->buddhism] ?? '';

        $formatDate = function ($start, $end) use ($lang) {
            $s = \Carbon\Carbon::parse($start);
            $e = \Carbon\Carbon::parse($end);

            if ($lang === 'th') {
                $s->locale('th');
                $e->locale('th');
                $y = $s->year + 543;
                if ($s->isSameDay($e)) {
                    return $s->translatedFormat('j F') . ' ' . $y;
                }
                if ($s->isSameMonth($e)) {
                    return $s->day . '-' . $e->translatedFormat('j F') . ' ' . $y;
                }
                return $s->translatedFormat('j F') . ' - ' . $e->translatedFormat('j F') . ' ' . $y;
            } else {
                $s->locale('en');
                $e->locale('en');
                $y = $s->year;
                if ($s->isSameDay($e)) {
                    return $s->translatedFormat('j F Y');
                }
                if ($s->isSameMonth($e)) {
                    return $s->day . '-' . $e->translatedFormat('j F Y');
                }
                return $s->translatedFormat('j M') . ' - ' . $e->translatedFormat('j M Y');
            }
        };

        $dateStr = $formatDate($course->date_start, $course->date_end);
        $locationName = $lang === 'th' ? $location->show_name : $location->show_name_en ?? $location->show_name;
        $courseTitle =
            $lang === 'th' ? $courseCategory->show_name : $courseCategory->show_name_en ?? $courseCategory->show_name;

        // URL หลักเกณฑ์/กฎระเบียบของแต่ละสถานที่ ดึงจากฐานข้อมูล (locations.url_th / url_en)
        if ($lang === 'en') {
            $defaultUrl = 'https://bodhidhammayan.org/en/type-of-courseand-schedule-en/';
            $url = $location->url_en ?: $defaultUrl;
        } else {
            // ค่าเริ่มต้นเป็นภาษาไทย (ไม่ fallback ไป url ภาษาอังกฤษ)
            $defaultUrl = 'https://bodhidhammayan.org/th/type-of-courseand-schedule-th/';
            $url = $location->url_th ?: $defaultUrl;
        }
    @endphp

    <x-apply.frame :email="isset($is_email)">

                        <div class="text-center mb-4" style="text-align: center; margin-bottom: 24px;">
                            <div class="mb-3 text-success" style="margin-bottom: 16px; color: #198754;">
                                <x-apply.status-icon type="success" :email="isset($is_email)" />
                            </div>
                            <h2 class="fw-bold text-success" style="font-weight: 700; color: #198754; margin: 0 0 8px;">{{ $headerText }}</h2>
                        </div>

                        <div class="alert alert-warning border-warning bg-warning bg-opacity-10" style="background: #fff9e6; border: 1px solid #ffc107; border-radius: 6px; padding: 16px; margin-bottom: 16px; color: #664d03;">
                            <h5 class="alert-heading fw-bold" style="font-weight: 700; margin: 0 0 8px;">{{ $txt['dear_applicant'] }}</h5>
                            @if ($reminderMessage)
                                <p>{!! $reminderMessage !!}</p>
                            @endif
                            <p class="mb-0 fs-5" style="margin: 0; font-size: 20px;">
                                {{ trim($noticeParts[0]) }}
                                <strong style="white-space: nowrap;">{{ $emergencyPhone }}</strong>{{ $lang === 'en' ? '.' : '' }}
                                <br>
                                {{ trim($noticeParts[1] ?? '') }}
                            </p>
                            @if ($vanNotice)
                                <p class="mt-3 mb-0 fs-5" style="margin: 16px 0 0; font-size: 20px;">{{ $vanNotice }}</p>
                            @endif
                        </div>

                        <div class="mb-4">
                            <p>
                                <strong>{{ $txt['read_rules'] }}</strong>
                                <a href="{{ $url }}" target="_blank">{{ $url }}</a>
                                <strong>{{ $txt['strict_follow'] }}</strong>
                            </p>
                            <ul class="mb-3">
                                <li>{!! $txt['rule_clothing'] !!}</li>
                                <li>{!! $txt['rule_appearance'] !!}</li>
                            </ul>
                        </div>

                        <div class="card bg-light border-0 mb-4" style="background: #f8f9fa; border-radius: 6px; margin-bottom: 24px;">
                            <div class="card-body" style="padding: 16px;">
                                <h5 class="fw-bold mb-3" style="font-weight: 700; margin: 0 0 16px;">{{ $txt['details_header'] }}</h5>
                                <table class="table table-borderless mb-0" style="width: 100%; border-collapse: collapse;">
                                    <tbody>
                                        <tr>
                                            <th scope="row" style="width: 140px; padding: 8px; text-align: left; vertical-align: top;">{{ $txt['name_label'] }}</th>
                                            <td style="padding: 8px; vertical-align: top;">{{ $namePrefix ? $namePrefix . ' ' : '' }}{{ $member->name }} {{ $member->surname }}</td>
                                        </tr>
                                        {{-- <tr>
                                            <th scope="row" style="width: 140px; padding: 8px; text-align: left; vertical-align: top;">{{ $txt['email'] }}</th>
                                            <td style="padding: 8px; vertical-align: top;">{{ $member->email }}</td>
                                        </tr>
                                        <tr>
                                            <th scope="row" style="width: 140px; padding: 8px; text-align: left; vertical-align: top;">{{ $txt['phone'] }}</th>
                                            <td style="padding: 8px; vertical-align: top;">{{ $member->phone }}</td>
                                        </tr> --}}
                                        <tr>
                                            <th scope="row" style="padding: 8px; text-align: left; vertical-align: top;">{{ $txt['course_label'] }}</th>
                                            <td style="padding: 8px; vertical-align: top;">
                                                @php $startTime = $course->getCourseStartTime($lang); @endphp
                                                {{ $courseTitle }} <br>
                                                {{ $txt['date_prefix'] }} {{ $dateStr }} <br>
                                                {{ $locationName }}
                                                @if ($startTime)
                                                    <br>
                                                    {{ str_replace(':time', $startTime, $txt['arrive_before']) }}
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @include('apply.partials.line_link')

                        @include('apply.partials.rule_images')

                        @if (!isset($is_email))
                            <div class="text-center mt-5">
                                <p class="mb-1">{{ $txt['regards'] }}</p>
                                <p class="fw-bold">{{ $txt['team'] }}</p>
                                <a href="https://bodhidhammayan.org/" target="_self"
                                    class="btn btn-outline-secondary mt-3">{{ $txt['back_home'] }}</a>

                                <a href="{{ route('apply.direct') }}?lang={{ $lang }}&course_id={{ $course->id }}"
                                    target="_self" class="btn btn-outline-secondary mt-3">{{ $txt['back_apply'] }}</a>
                            </div>
                        @endif
    </x-apply.frame>
@endsection
