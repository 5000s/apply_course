@extends('layouts.bodhi')

@section('title', !empty($waiting_position)
    ? (($lang ?? 'th') === 'th' ? 'รายชื่อสำรองลำดับที่ ' . $waiting_position : 'Waiting List No. ' . $waiting_position)
    : (($lang ?? 'th') === 'th' ? 'บันทึกคำขอสมัครคอร์สเรียบร้อย' : 'Application Saved'))

@section('content')
    @php
        $lang = $lang ?? 'th';

        $t = [
            'th' => [
                'header_success' => 'บันทึกคำขอสมัครคอร์สเรียบร้อย',
                'dear_applicant' => 'เรียนท่านผู้สมัครหรือตัวแทน ที่นับถือ',
                'warning_msg' => '**** ทีมงาน เพียงแค่รับใบสมัคร และบันทึกคำขอยื่นใบสมัครของท่านไว้เท่านั้น **** <br>
                                การสมัครนี้ <strong>* ไม่ใช่ *</strong> การยืนยันว่าท่านได้รับการอบรม
                                ท่านต้องได้รับโทรศัพท์สัมภาษณ์ และ ยืนยันการเข้าคอร์สจากเจ้าหน้าที่มูลนิธิหมายเลข
                                <strong>02-117-4063 ถึง 64</strong>
                                ราว 1-3 สัปดาห์ก่อนเข้าคอร์ส <strong>*เท่านั้น*</strong> จึงเป็นผู้มีสิทธิ์เข้ารับการอบรม
                                กรุณาบันทึกเบอร์โทรฯของมูลนิธิไว้เพื่อการติดต่อยืนยันการเข้าคอร์ส',
                'waiting_header' => 'ใบสมัครของท่านอยู่ในรายชื่อสำรองลำดับที่ :position',
                'waiting_msg' => '<p>การสมัครนี้ <strong>“ยังไม่ใช่”</strong> การยืนยันว่าท่านได้เข้ารับการอบรม โดยมูลนิธิฯ จะแจ้งยืนยันสถานะอีกครั้ง <strong>:days วันก่อนวันเริ่มคอร์ส</strong></p>
                                <p>หากท่านมีเหตุจำเป็นที่ต้องเข้าร่วมคอร์ส กรุณาติดต่อเจ้าหน้าที่มูลนิธิฯ ที่หมายเลข <strong>02-117-4063–64</strong> ในวันและเวลาทำการ เพื่อให้พิจารณาเป็นรายกรณี</p>
                                <p class="mb-0">ทั้งนี้ มูลนิธิฯ ขอสงวนสิทธิ์ในการพิจารณาใบสมัครตามความเหมาะสม</p>',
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
                'note_header' => 'หมายเหตุ :',
                'note_cancel' =>
                    'หากท่านได้รับการสัมภาษณ์และได้ตอบรับการอบรมแล้ว แต่ไม่สามารถมาเข้าคอร์สได้ <strong>*กรุณาแจ้งยกเลิกล่วงหน้าไม่น้อยกว่า 10 วัน</strong> การไม่มาเข้ารับการอบรมโดยไม่แจ้ง หรือ การออกจากคอร์สก่อนโดยไม่ได้รับอนุญาต <strong>**ถือเป็นการขัดขวางทางธรรมของผู้อื่นและจะถูกตัดสิทธิ์ไม่ให้เข้ารับการอบรมไม่น้อยกว่า 2 ปี</strong>',
                'note_water' =>
                    '*** ขอความร่วมมือให้ผู้เข้าอบรมทุกท่าน เตรียมกระบอกน้ำส่วนตัวเพื่อใส่น้ำดื่มระหว่างการเข้าอบรม ธรรมสถานงดการแจกน้ำดื่มบรรจุในขวดพลาสติก ***',
                'regards' => 'ด้วยความนับถือ',
                'team' => 'ทีมงาน',
                'back_home' => 'กลับสู่หน้าหลัก',
                'back_apply' => 'กลับสู่หน้าสมัคร',
            ],
            'en' => [
                'header_success' => 'Application Request Saved Successfully',
                'dear_applicant' => 'Dear Applicant',
                'warning_msg' => '**** The team has only received your application request **** <br>
                                This application is <strong>* NOT *</strong> a confirmation of acceptance.
                                You must receive interview call and confirmation from foundation staff via number
                                <strong>02-117-4063 to 64</strong>
                                about 1-3 weeks before the course starts <strong>*ONLY*</strong> to be eligible.
                                Please save the foundation number for contact.',
                'waiting_header' => 'Your application is No. :position on the waiting list',
                'waiting_msg' => '<p>This application is <strong>“NOT yet”</strong> a confirmation of your place on the course. The Foundation will confirm your status again <strong>:days days before the course starts</strong>.</p>
                                <p>If you have an urgent need to attend this course, please contact the Foundation staff at <strong>02-117-4063–64</strong> during office hours for case-by-case consideration.</p>
                                <p class="mb-0">The Foundation reserves the right to consider applications as appropriate.</p>',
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
                'note_header' => 'Note :',
                'note_cancel' =>
                    'If you are accepted but cannot attend, <strong>*Please cancel at least 10 days in advance.</strong> Failure to attend without notice or leaving early without permission <strong>**is considered obstructing others and will be banned for at least 2 years.</strong>',
                'note_water' =>
                    '*** Please bring your own personal water bottle. The center does not distribute bottled water. ***',
                'regards' => 'Best Regards,',
                'team' => 'Team',
                'back_home' => 'Back to Home',
                'back_apply' => 'Back to Apply',
            ],
        ];
        $txt = $t[$lang];

        // รายชื่อสำรอง (รอตัดรอบ 7 วัน): เปลี่ยนหัวข้อเป็นลำดับสำรอง และข้อความในกล่องเหลือง
        $waitingPosition = isset($waiting_position) ? (int) $waiting_position : null;
        $waitingHeader = $waitingPosition ? str_replace(':position', $waitingPosition, $txt['waiting_header']) : null;
        $waitingMsg = $waitingPosition
            ? str_replace(':days', \App\Models\Course::APPLY_CUTOFF_DAYS, $txt['waiting_msg'])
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

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">
                            <div class="mb-3 {{ $waitingPosition ? 'text-warning' : 'text-primary' }}">
                                @if ($waitingPosition)
                                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor"
                                        class="bi bi-exclamation-triangle-fill" viewBox="0 0 16 16">
                                        <path
                                            d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2" />
                                    </svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor"
                                        class="bi bi-clock-fill" viewBox="0 0 16 16">
                                        <path
                                            d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z" />
                                    </svg>
                                @endif
                            </div>
                            @if ($waitingPosition)
                                <div class="border border-warning rounded-2 px-3 py-2 d-inline-block">
                                    <h4 class="fw-bold text-warning-emphasis mb-0">{{ $waitingHeader }}</h4>
                                </div>
                            @else
                                <h2 class="fw-bold text-primary">{{ $txt['header_success'] }}</h2>
                            @endif
                        </div>

                        @if ($waitingPosition)
                            <div class="alert alert-warning border-warning bg-warning bg-opacity-25">
                                {!! $waitingMsg !!}
                            </div>
                        @else
                            <div class="alert alert-warning border-warning bg-warning bg-opacity-10">
                                <h5 class="alert-heading fw-bold">{{ $txt['dear_applicant'] }}</h5>
                                <p class="mb-0">
                                    {!! $txt['warning_msg'] !!}
                                </p>
                            </div>
                        @endif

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

                        <div class="card bg-light border-0 mb-4">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">{{ $txt['details_header'] }}</h5>
                                <table class="table table-borderless mb-0">
                                    <tbody>
                                        <tr>
                                            <th scope="row" style="width: 140px;">{{ $txt['name_label'] }}</th>
                                            <td>{{ $namePrefix ? $namePrefix . ' ' : '' }}{{ $member->name }} {{ $member->surname }}</td>
                                        </tr>
                                        {{-- <tr>
                                            <th scope="row" style="width: 140px;">{{ $txt['email'] }}</th>
                                            <td>{{ $member->email }}</td>
                                        </tr>
                                        <tr>
                                            <th scope="row" style="width: 140px;">{{ $txt['phone'] }}</th>
                                            <td>{{ $member->phone }}</td>
                                        </tr> --}}
                                        <tr>
                                            <th scope="row">{{ $txt['course_label'] }}</th>
                                            <td>
                                                @php $startTime = $course->getCourseStartTime($lang); @endphp
                                                {{ $courseTitle }} <br>
                                                {{ $locationName }}<br>
                                                {{ $txt['date_prefix'] }} {{ $dateStr }}
                                                @if ($startTime)
                                                    <br>
                                                    {{ str_replace(':time', $startTime, $txt['arrive_before']) }}
                                                @endif
                                                @php $emergencyPhone = $location->phone ?? null; @endphp
                                                @if ($emergencyPhone)
                                                    @php $noticeParts = explode(':phone', $txt['emergency_notice']); @endphp
                                                    <div class="mt-2 text-muted small">
                                                        {{ trim($noticeParts[0]) }}
                                                        <strong class="fs-5 text-dark"
                                                            style="white-space: nowrap;">{{ $emergencyPhone }}</strong>{{ $lang === 'en' ? '.' : '' }}
                                                        <br>
                                                        {{ trim($noticeParts[1] ?? '') }}
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- อีเมลภาษาไทยไม่แสดงหมายเหตุ (ยกเลิก 10 วัน / กระบอกน้ำ); หน้าเว็บและอีเมลอังกฤษยังแสดง --}}
                        @if (!(isset($is_email) && $lang === 'th'))
                        <div class="mb-4 text-muted small">
                            <p class="fw-bold mb-1">{{ $txt['note_header'] }}</p>
                            <p>
                                {!! $txt['note_cancel'] !!}
                            </p>
                            <p class="mb-0">
                                {!! $txt['note_water'] !!}
                            </p>
                        </div>
                        @endif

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

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
