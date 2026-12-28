@extends('layouts.master')

@section('content')
    {{-- 3rd‑party assets --}}
    <script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
    {{-- DataTables Buttons + JSZip for Excel export --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.0/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.7.3/dist/full.min.css" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        .btn-center {
            display: block;
            text-align: center
        }

        /* ตารางรายชื่อผู้สมัคร: แถวเตี้ย คอลัมน์กว้างตามเนื้อหา ข้อความยาวตัดบรรทัดภายในความกว้างสูงสุดของแต่ละคอลัมน์ */
        #myTable {
            --cell-pad-y: 4px;
            --cell-pad-x: 6px;
            --wrap-max: 11rem;
            --contact-max: 12rem;
            --remark-min: 9rem;
            --remark-max: 13rem;
            --history-max: 15rem;
            --history-line: 16px;
            --history-visible-lines: 2; /* เมื่อย่อ: 2 บรรทัด + ปุ่ม "อีก N" = สูงเท่า 3 บรรทัด */
            width: 100%;
            font-size: 13px;
        }

        #myTable thead td,
        #myTable tbody td {
            padding: var(--cell-pad-y) var(--cell-pad-x);
            line-height: 1.35;
            vertical-align: middle;
            white-space: nowrap;
        }

        /* ไม่กำหนดความกว้างคอลัมน์: ที่ว่างที่เหลือบนจอกว้างกระจายให้ทุกคอลัมน์ตามสัดส่วน
           ไม่กองอยู่ที่คอลัมน์ใดคอลัมน์หนึ่ง */
        #myTable thead td {
            padding-right: 16px; /* ที่ว่างสำหรับลูกศรเรียงลำดับ */
            font-size: 12px;
            font-weight: 600;
        }

        /* ข้อความยาว: ตัดบรรทัดภายในความกว้างสูงสุด ไม่ดันคอลัมน์ให้กว้าง */
        #myTable .cell-wrap {
            width: max-content;
            max-width: var(--wrap-max);
            margin-inline: auto;
            white-space: normal;
            overflow-wrap: anywhere; /* คำยาวไม่มีช่องว่าง (เช่นอีเมล) ไม่ล้นไปคอลัมน์ข้าง ๆ */
        }

        #myTable .cell-contact {
            max-width: var(--contact-max);
            margin-inline: 0;
        }

        /* ข้อความ + ปุ่มแก้ไขเล็กในบรรทัดเดียวกัน */
        #myTable .cell-edit {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 4px;
        }

        #myTable .remark-col .remark-display {
            min-width: var(--remark-min);
            max-width: var(--remark-max);
            white-space: normal;
            overflow-wrap: break-word;
        }

        /* คอร์สล่าสุด: ถ้าเกิน 3 บรรทัด แสดง 2 บรรทัดแรก ที่เหลือกดดูได้ — ชื่อคอร์สยาวตัดด้วย … แต่วันที่แสดงครบเสมอ */
        #myTable .history > div {
            display: flex;
            gap: 0.25em;
            max-width: var(--history-max);
            height: var(--history-line);
            line-height: var(--history-line);
        }

        #myTable .history-name {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #myTable .history-date {
            flex: none;
        }

        #myTable .history.is-clamped {
            max-height: calc(var(--history-line) * var(--history-visible-lines));
            overflow: hidden;
        }

        #myTable .history-heading {
            font-weight: 700;
        }

        #myTable .history-toggle {
            padding: 0;
            font-size: 11px;
            line-height: var(--history-line);
            color: #2563eb;
        }

        #myTable .history-toggle:hover,
        #myTable .history-toggle:focus-visible {
            text-decoration: underline;
        }

        #myTable .status-line,
        #myTable .row-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }

        /* width: max-content = ขึ้นบรรทัดใหม่เฉพาะเมื่อยาวเกิน max-width (เช่นมีป้ายแม่ครัว) */
        #myTable .status-line {
            flex-wrap: wrap;
            width: max-content;
            max-width: 9.5rem;
            margin-inline: auto;
        }

        #myTable .updated-by {
            margin-top: 2px;
            font-size: 11px;
            color: #6b7280;
        }

        #myTable a.btn,
        #myTable a.btn:hover {
            color: inherit;
            text-decoration: none;
        }

        /* จอแคบ: ลดระยะและความกว้างสูงสุด ปุ่มท้ายแถวขึ้น 2 บรรทัด เพื่อลดความกว้างตาราง */
        @media (max-width: 1599px) {
            #myTable {
                --cell-pad-x: 3px;
                --wrap-max: 7.5rem;
                --contact-max: 9rem;
                --remark-min: 6rem;
                --remark-max: 9rem;
                --history-max: 10.5rem;
                font-size: 12px;
            }

            #myTable .row-actions {
                flex-wrap: wrap;
                width: max-content;
                max-width: 8rem; /* พอดีปุ่ม 2 ปุ่มต่อบรรทัด */
                margin-inline: auto;
            }

            #myTable .row-actions .btn {
                padding-inline: 0.35rem;
            }
        }
    </style>

    <div class="row mb-8">
        <div class="col-12">
            <div
                class="bg-base-100 rounded-3xl p-6 shadow-xl border border-base-200 flex flex-col xl:flex-row justify-between items-center gap-6 relative overflow-hidden">

                {{-- Decorative background blob --}}
                <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-primary/5 blur-3xl -z-10"></div>

                <div class="text-center xl:text-left space-y-3 z-10 w-full xl:w-auto">
                    <h1
                        class="text-2xl md:text-3xl font-extrabold text-base-content flex flex-col md:flex-row items-center justify-center xl:justify-start gap-3">
                        <span class="p-3 bg-primary/10 text-primary rounded-2xl">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </span>
                        {{ $course->category }}
                        <a href="{{ route('admin.courses.edit', $course->id) }}" class="btn btn-primary gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            แก้ไข
                        </a>
                    </h1>

                    <div
                        class="flex flex-col md:flex-row items-center justify-center xl:justify-start gap-4 text-base-content/70 font-medium text-sm md:text-base">
                        <div class="flex items-center gap-2 bg-base-200/50 px-3 py-1.5 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-secondary" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{ $course->location }}
                        </div>
                        <div class="flex items-center gap-2 bg-base-200/50 px-3 py-1.5 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-secondary" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            {{ $course->date_start->format('d/m/') . ($course->date_start->year + 543) }} -
                            {{ $course->date_end->format('d/m/') . ($course->date_end->year + 543) }}
                        </div>

                        {{-- show course status --}}
                        <div class="flex items-center gap-2 bg-base-200/50 px-3 py-1.5 rounded-lg">
                            สถานะ : {{ $course->state }}
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 w-full xl:w-auto z-10 justify-center xl:justify-end">

                    {{-- เปลี่ยน "ยืนยันแล้ว" → "ผ่านการอบรม" ทั้งคอร์ส --}}
                    @if (auth()->check() && (auth()->user()->admin == 1 || auth()->user()->editor == 1))
                        <button type="button" id="btn-bulk-pass"
                            data-url="{{ route('admin.courseApplyBulkPass', ['course_id' => $course->id]) }}"
                            data-count="{{ $confirmedCount ?? 0 }}"
                            class="btn btn-success btn-outline hover:btn-active btn-md shadow-sm gap-2 font-bold px-6 rounded-xl flex-1 sm:flex-none">
                            ✓ ผ่านการอบรม (ทุกคนที่ยืนยันแล้ว)
                            <span class="badge badge-sm">{{ $confirmedCount ?? 0 }}</span>
                        </button>
                    @endif

                    {{-- Add Existing Member --}}
                    <button
                        class="btn btn-secondary btn-outline hover:btn-active btn-md shadow-sm gap-2 font-bold px-6 btn-open-existing-member rounded-xl flex-1 sm:flex-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        เพิ่มผู้สมัคร (ที่มีในระบบ)
                    </button>

                    {{-- Add New Member --}}
                    <a href="{{ route('apply.direct', ['course_id' => $course->id, 'admin' => 1]) }}" target="_blank"
                        class="flex-1 sm:flex-none">
                        <button
                            class="btn btn-primary btn-md shadow-lg shadow-primary/30 gap-2 font-bold px-6 rounded-xl w-full">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            เพิ่มผู้สมัคร (ใหม่)
                        </button>
                    </a>
                </div>
            </div>
        </div>
    </div>



    {{-- Row wrapper for tab menu (bigger & prettier) --}}
    <div class="row mb-8">
        <div class="col-12 flex justify-center">
            @php
                $active = request('group', 'all');
                $base =
                    'px-6 md:px-8 py-3 md:py-3.5 text-lg md:text-2xl font-semibold tracking-wide transition rounded-full shadow-sm';
                $makeTab = function ($v, $label, $count) use ($active, $base) {
                    $activeCls = 'bg-primary text-white hover:bg-primary/90';
                    $normalCls = 'bg-base-200 text-gray-700 hover:bg-base-300';
                    // badge แสดงตัวเลข
                    $badge = "<span class=\"badge badge-sm ml-2 align-top\">{$count}</span>";
                    return "<a href=?group={$v} class=\"{$base} " .
                        ($active == $v ? $activeCls : $normalCls) .
                        "\">{$label}{$badge}</a>";
                };
            @endphp
            <div class="flex flex-wrap gap-3">
                {!! $makeTab('all', 'ทั้งหมด', $stats['all'] ?? 0) !!}
                {!! $makeTab('monk', 'ภิกษุ', $stats['monk'] ?? 0) !!}
                {!! $makeTab('nun', 'แม่ชี', $stats['nun'] ?? 0) !!}
                {!! $makeTab('male', 'ชาย', $stats['male'] ?? 0) !!}
                {!! $makeTab('female', 'หญิง', $stats['female'] ?? 0) !!}
                {!! $makeTab('malespecial', 'ชาย กุฏิพิเศษ', $stats['malespecial'] ?? 0) !!}
                {!! $makeTab('femalespecial', 'หญิง กุฏิพิเศษ', $stats['femalespecial'] ?? 0) !!}
                {!! $makeTab('walkin', 'สมัครหน้างาน', $stats['walkin'] ?? 0) !!}
                {!! $makeTab('volunteer', 'ธรรมบริกร', $stats['volunteer'] ?? 0) !!}
                {!! $makeTab('cook', 'แม่ครัว/ผู้ช่วย', $stats['cook'] ?? 0) !!}
                {!! $makeTab('cancel', 'ยกเลิก', $stats['cancel'] ?? 0) !!}
            </div>
        </div>
    </div>

    <div class="container-fluid" id='hidden'>

        <div class="tableContainer">
            <table id="myTable" class="table table-striped">
                <thead>
                    <tr>
                        <td class="text-center ">#</td>
                        <td class="text-center eprint">uid</td>
                        <td class="text-center eprint">สมัครเมื่อ</td>
                        <td class="text-center eprint">เพศ</td>
                        <td class="text-center">ชื่อ</td>
                        <td class="text-center eprint" style="display: none;">ชื่อจริง</td>
                        <td class="text-center eprint" style="display: none;">นามกสุล</td>
                        <td class="text-center eprint">อายุ</td>
                        <td class="text-center eprint" style="display: none;">โรคประจำตัว</td>
                        <td class="text-center ">การศึกษา/อาชีพ</td>
                        <td class="text-center " style="display: none;">ความเชี่ยวชาญ</td>
                        <td class="text-center " style="display: none;">อาชีพ</td>
                        <td class="text-center " style="display: none;">การศึกษา</td>
                        <td class="text-center eprint">สัญชาติ</td>
                        <td class="text-center eprint">ศิษย์</td>
                        @if ($course->hasVan())
                            <td class="text-center eprint">รถตู้</td>
                        @endif
                        <td class="text-center eprint" style="display: none;">ติดต่อทาง</td>
                        <td class="text-center eprint" style="display: none;">โทร</td>
                        <td class="text-center eprint" style="display: none;">อีเมล</td>
                        <td class="text-center eprint" style="display: none;">line</td>
                        <td class="text-center eprint" style="display: none;">whatsapp</td>
                        {{-- <td class="text-center eprint">role</td> --}}
                        <td class="text-center">ที่พัก</td>
                        <td class="text-center eprint" style="display: none;">ที่พัก</td>
                        <td class="text-center ">ติดต่อ</td>
                        <td class="text-center eprint">ห่างคอร์ส<br>(เดือน)</td>
                        <td class="text-center eprint">คอร์สล่าสุด</td>
                        <td class="text-center remark-col">เพิ่มเติม</td>
                        <td class="text-center eprint" style="display: none;">เพิ่มเติม</td>
                        <td class="text-center ">สถานะ</td>
                        <td class="text-center eprint" style="display: none;">สถานะ</td>
                        <td class="text-center ">ข้อมูล/status</td>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($members as $index => $member)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}
                            </td>
                            <td class="text-center">{{ $member->uid }}
                            </td>
                            @php
                                $date = \Carbon\Carbon::parse($member->apply_date);
                            @endphp
                            <td class="text-left" style="font-size: 12px">
                                {{ $date->format('d-m-y') }}&nbsp;<br>{{ $date->format('H:i:s') }}


                                @php
                                    // compute sort-order
                                    $order =
                                        $member->buddhism !== 'ฆราวาส'
                                            ? // if not a layperson, พระ first (1), แม่ชี second (2)
                                            ($member->buddhism === 'ภิกษุ'
                                                ? 1
                                                : 2)
                                            : // otherwise ชาย third (3), หญิง fourth (4), else fifth (5)
                                            ($member->gender === 'ชาย'
                                                ? 3
                                                : ($member->gender === 'หญิง'
                                                    ? 4
                                                    : 5));

                                    // compute display text
                                    $display = $member->buddhism !== 'ฆราวาส' ? $member->buddhism : $member->gender;
                                @endphp


                            <td class="text-center" data-order="{{ $order }}">
                                {{ $display }}
                            </td>

                            <td class="text-left">
                                <a class="text-blue-500 hover:text-blue-700"
                                    href="{{ route('admin.courseApplyForm', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id]) }}"
                                    target="_blank">
                                    {{ $member->name }}&nbsp;<br>{{ $member->surname }}
                                </a>
                            </td>
                            <td class="text-center" style="display: none;">{{ $member->name }}</td>
                            <td class="text-center" style="display: none;">{{ $member->surname }}</td>
                            <td class="text-center">{{ $member->age }}</td>

                            <td class="text-center" style="display: none;">{{ $member->medical_condition }}</td>

                            <td class="text-center">
                                <div class="cell-wrap">
                                    @if (strlen($member->expertise) > 1)
                                        {{ $member->expertise }} <br>
                                    @endif
                                    @if (strlen($member->career) > 1)
                                        {{ $member->career }} <br>
                                    @endif
                                    @if (strlen($member->degree) > 1)
                                        {{ $member->degree }}
                                    @endif
                                </div>
                            </td>

                            <td class="text-center" style="display: none;">{{ $member->expertise }}</td>
                            <td class="text-center" style="display: none;">{{ $member->career }}</td>
                            <td class="text-center" style="display: none;">{{ $member->degree }}</td>

                            <td class="text-center">{{ $member->nationality }}</td>


                            <td class="text-center">
                                {{ $member->status === 'ศิษย์เตโชวิปัสสนา' ? 'O' : 'N' }}
                            </td>
                            @if ($course->hasVan())
                            <td class="text-center">
                                @php $wantsVan = \App\Models\Apply::wantsVan($member->van); @endphp
                                <button type="button"
                                    class="btn btn-xs toggle-van {{ $wantsVan ? 'btn-active' : 'btn-ghost' }}"
                                    data-apply-id="{{ $member->apply_id }}" data-van="{{ $wantsVan ? 'yes' : 'no' }}"
                                    title="คลิกเพื่อเปลี่ยนการใช้รถตู้">{{ $wantsVan ? 'Y' : '–' }}</button>
                            </td>
                            @endif


                            <td class="text-left" style="display: none">
                                {{ $member->contact_via }}
                            </td>
                            <td class="text-left" style="display: none">
                                {{ $member->phone }}
                            </td>
                            <td class="text-left" style="display: none">
                                {!! $member->email !!}
                            </td>
                            <td class="text-left" style="display: none">
                                {{ $member->line }}
                            </td>
                            <td class="text-left" style="display: none">
                                {{ $member->whatsapp }}
                            </td>

                            {{-- <td class="text-center">{{ $member->role }}</td> --}}

                            <td class="text-center shelter-col">
                                <div class="cell-edit">
                                    <span class="shelter-display">{{ $member->shelter }}</span>
                                    <button type="button" class="btn btn-xs btn-circle btn-ghost edit-shelter"
                                    data-apply-id="{{ $member->apply_id }}" data-shelter="{{ $member->shelter }}"
                                    title="แก้ไขที่พัก" aria-label="แก้ไขที่พัก">✏️</button>
                                </div>
                            </td>

                            <td class="text-left align-center relative px-2 shelter-col" style="display: none;"
                                data-order="{{ $member->shelter ?? 0 }}">
                                <div class="remark-display truncate pr-8 shelter-display">
                                    {{ $member->shelter }}
                                </div>
                            </td>


                            <td class="text-left" style="font-size: 12px">
                                @php
                                    $email = str_replace('@', '<wbr>@', e($member->email));
                                @endphp
                                <div class="cell-wrap cell-contact">
                                    <span class="whitespace-nowrap">P: {{ $member->phone }}</span><br>
                                    E:&nbsp;{!! $email !!}
                                </div>
                            </td>

                            <td class="text-center" style="font-size: 12px" data-order="{{ $member->gap }}">
                                {{ $member->gap ?? '—' }}
                            </td>
                            <td class="text-left" style="font-size: 12px">
                                @php
                                    $courses = $completedCourses[$member->uid] ?? [];
                                    $coursesService = $completedServiceCourses[$member->uid] ?? [];
                                    $historyLines = count($courses) + (count($coursesService) > 0 ? count($coursesService) + 1 : 0);
                                    $historyHidden = $historyLines > 3 ? $historyLines - 2 : 0;
                                @endphp

                                <div class="history {{ $historyHidden > 0 ? 'is-clamped' : '' }}">
                                    @foreach ($courses as $co)
                                        <div title="{{ $co->category }}"><span class="history-name">{{ str_replace('คอร์ส', '', $co->category) }}</span> <span class="history-date">({{ \Carbon\Carbon::parse($co->date_start)->format('d/m/y') }})</span></div>
                                    @endforeach
    
                                    @if (count($coursesService) > 0)
                                        <div class="history-heading">ธรรมบริกร</div>
                                        @foreach ($coursesService as $co)
                                            <div title="{{ $co->category }}"><span class="history-name">{{ str_replace('คอร์ส', '', $co->category) }}</span> <span class="history-date">({{ \Carbon\Carbon::parse($co->date_start)->format('d/m/y') }})</span></div>
                                        @endforeach
                                    @endif
                                </div>
                                @if ($historyHidden > 0)
                                    <button type="button" class="history-toggle no-export" aria-expanded="false"
                                        data-more="อีก {{ $historyHidden }} ▾">อีก {{ $historyHidden }} ▾</button>
                                @endif
                            </td>
                            <td class="text-left remark-col"
                                data-order="{{ $member->remark ?? 0 }}">
                                <div class="cell-edit">
                                <div class="remark-display">


                                    {{-- Show custom join/leave date here   --}}
                                    @php
                                        $cStartStr = \Carbon\Carbon::parse($course->date_start)->format('Y-m-d');
                                        $cEndStr = \Carbon\Carbon::parse($course->date_end)->format('Y-m-d');

                                        $mJoinStr = $member->join_date
                                            ? \Carbon\Carbon::parse($member->join_date)->format('Y-m-d')
                                            : $cStartStr;
                                        $mLeaveStr = $member->leave_date
                                            ? \Carbon\Carbon::parse($member->leave_date)->format('Y-m-d')
                                            : $cEndStr;

                                        $showDates = $mJoinStr !== $cStartStr || $mLeaveStr !== $cEndStr;
                                        $joinDay = ltrim(\Carbon\Carbon::parse($mJoinStr)->format('d'), '0');
                                        $leaveDay = ltrim(\Carbon\Carbon::parse($mLeaveStr)->format('d'), '0');
                                    @endphp

                                    <span data-course-start="{{ $cStartStr }}" data-course-end="{{ $cEndStr }}">
                                        {{ $member->remark ?? '' }}
                                        <label class="{{ !$showDates ? 'hidden' : '' }}"
                                            style="color: #d97706; font-weight: bold;">
                                            , เข้า: {{ $joinDay }}-{{ $leaveDay }}</label>
                                    </span>


                                </div>
                                <button type="button" class="btn btn-xs btn-circle btn-ghost edit-remark"
                                    data-apply-id="{{ $member->apply_id }}" data-value="{{ e($member->remark) }}"
                                    title="แก้ไขข้อมูลเพิ่มเติม" aria-label="แก้ไขข้อมูลเพิ่มเติม">✏️</button>
                                </div>
                            </td>
                            <td class="text-left align-center relative px-2 remark-col" style="display: none;"
                                data-order="{{ $member->remark ?? 0 }}">
                                <div class="remark-display truncate pr-8 remark-display">
                                    {{ $member->remark ?? '' }}
                                </div>
                            </td>

                            <td class="text-center" style="font-size: 12px">
                                @php
                                    $cookRoleLabel =
                                        $member->role === 'แม่ครัว'
                                            ? 'แม่ครัว'
                                            : ($member->role === 'ผู้ช่วยแม่ครัว'
                                                ? 'ผู้ช่วย'
                                                : '');
                                @endphp
                                <div class="status-line">
                                <span class="state-display">{{ $member->state }}</span>
                                <div class="cook-role-wrap" @if (!$cookRoleLabel) style="display: none;" @endif>
                                    <span class="badge bg-warning text-dark cook-role-display">{{ $cookRoleLabel }}</span>
                                </div>
                                <div class="dropdown dropdown-hover dropdown-end">
                                    <div tabindex="0" role="button" class="btn btn-xs btn-active">แก้ไข</div>
                                    <ul tabindex="0"
                                        class="dropdown-content z-[1] menu p-2 shadow bg-base-100 rounded-box w-52">
                                        <li>
                                            <a class="status-update-link"
                                                href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'ยื่นใบสมัคร']) }}">ยื่นใบสมัคร</a>
                                        </li>
                                        <li>
                                            <a class="status-update-link"
                                                href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'ยืนยันแล้ว']) }}">ยืนยันแล้ว</a>
                                        </li>
                                        <li>
                                            <a class="status-update-link"
                                                href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'ผ่านการอบรม']) }}">ผ่านการอบรม</a>
                                        </li>
                                        <li>
                                            <a class="status-update-link"
                                                href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'ยุติกลางคัน']) }}">ยุติกลางคัน</a>
                                        </li>
                                        <li>
                                            <a class="status-update-link"
                                                href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'ยกเลิกการสมัคร']) }}">ยกเลิกการสมัคร</a>
                                        </li>
                                    </ul>
                                </div>
                                </div>
                                <div class="updated-by">แก้ไขโดย: <span
                                        class="updated-by-display">{{ $member->updated_by === 'Anonymous' ? 'NA' : $member->updated_by }}</span></div>
                            </td>

                            <td class="text-left" style="display: none">
                                {{ $member->role }}
                            </td>

                            <td class="text-center">
                                <div class="row-actions">

                                    <a class="btn btn-xs btn-active" target="_blank"
                                        href="{{ route('courses.show', ['course_id' => $member->course_id, 'member_id' => $member->uid]) }}">ใบสมัคร</a>

                                    <button type="button" class="btn btn-xs btn-active btn-date-edit"
                                        data-apply-id="{{ $member->apply_id }}"
                                        data-join-date="{{ $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y-m-d') : \Carbon\Carbon::parse($course->date_start)->format('Y-m-d') }}"
                                        data-leave-date="{{ $member->leave_date ? \Carbon\Carbon::parse($member->leave_date)->format('Y-m-d') : \Carbon\Carbon::parse($course->date_end)->format('Y-m-d') }}">
                                        วันเข้าร่วม
                                    </button>






                                    <div class="dropdown dropdown-hover dropdown-end">
                                        <div tabindex="0" role="button" class="btn btn-xs btn-active">สมัครอื่นๆ</div>
                                        <ul tabindex="0"
                                            class="dropdown-content z-[1] menu p-2 shadow bg-base-100 rounded-box w-52">
                                            <li>
                                                <a class="status-update-link"
                                                    href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'volunteer']) }}">ธรรมบริกร</a>
                                            </li>
                                            <li>
                                                <a class="status-update-link"
                                                    href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'cook']) }}">แม่ครัว</a>
                                            </li>
                                            <li>
                                                <a class="status-update-link"
                                                    href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'cook_assistant']) }}">ผช.แม่ครัว</a>
                                            </li>
                                            <li>
                                                <a class="status-update-link"
                                                    href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'walk_in']) }}">walk
                                                    in</a>
                                            </li>
                                            <li>
                                                <a class="status-update-link"
                                                    href="{{ route('admin.courseApplyStatus', ['course_id' => $member->course_id, 'apply_id' => $member->apply_id, 'status' => 'normal']) }}">ผู้เข้าอบรม</a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <input type="checkbox" id="modal-remark" class="modal-toggle" />
    <div class="modal">
        <div class="modal-box max-w-md p-4 relative">
            <label for="modal-remark" class="btn btn-sm btn-circle absolute right-2 top-2">✕</label>
            <h3 class="text-xl font-medium mb-2">แก้ไขข้อมูลเพิ่มเติม</h3>

            <form id="form-remark">
                @csrf
                <input type="hidden" name="apply_id" id="remark-apply-id" />
                <textarea id="remark-value" name="remark" class="w-full textarea textarea-bordered mb-4" rows="3"
                    placeholder="ระบุข้อมูลเพิ่มเติม…">{{ old('remark') }}</textarea>

                <div class="flex justify-end space-x-2">
                    <label for="modal-remark" class="btn btn-ghost btn-sm">ยกเลิก</label>
                    <button type="submit" class="btn btn-primary btn-sm">บันทึก</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Edit Shelter --}}
    <input type="checkbox" id="modal-shelter" class="modal-toggle" />
    <div class="modal">
        <div class="modal-box max-w-md p-4 relative">
            <label for="modal-shelter" class="btn btn-sm btn-circle absolute right-2 top-2">✕</label>
            <h3 class="text-xl font-medium mb-2">แก้ไขที่พัก</h3>

            <form id="form-shelter">
                @csrf
                <input type="hidden" name="apply_id" id="shelter-apply-id" />

                <div class="form-control w-full mb-3">
                    <label class="label"><span class="label-text">ประเภทที่พัก</span></label>
                    <select id="shelter-type" name="shelter" class="select select-bordered w-full">
                        <option value="ทั่วไป">ทั่วไป</option>
                        <option value="กุฏิพิเศษ">กุฏิพิเศษ</option>
                    </select>
                </div>

                <div class="form-control w-full mb-4" id="shelter-room-container" style="display: none;">
                    <label class="label"><span class="label-text">หมายเลขห้อง (กุฏิ)</span></label>
                    <input type="text" id="shelter-room-number" name="room_number"
                        class="input input-bordered w-full" placeholder="ตัวอย่าง: 1, 2, 3..." />
                </div>

                <div class="flex justify-end space-x-2 border-t pt-4 mt-2">
                    <label for="modal-shelter" class="btn btn-ghost btn-sm">ยกเลิก</label>
                    <button type="submit" class="btn btn-primary btn-sm">บันทึก</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Edit Join / Leave Date --}}
    <input type="checkbox" id="modal-date-edit" class="modal-toggle" />
    <div class="modal">
        <div class="modal-box max-w-sm p-4 relative">
            <label for="modal-date-edit" class="btn btn-sm btn-circle absolute right-2 top-2">✕</label>
            <h3 class="text-xl font-medium mb-4">แก้ไขวันเข้าร่วม</h3>

            <form id="form-date-edit">
                @csrf
                <input type="hidden" name="apply_id" id="date-edit-apply-id" />

                <div class="form-control w-full mb-3">
                    <label class="label"><span class="label-text">วันเริ่มเข้าร่วม (Join Date)</span></label>
                    <input type="date" id="date-edit-join" name="join_date" class="input input-bordered w-full"
                        min="{{ \Carbon\Carbon::parse($course->date_start)->format('Y-m-d') }}"
                        max="{{ \Carbon\Carbon::parse($course->date_end)->format('Y-m-d') }}" required />
                </div>

                <div class="form-control w-full mb-4">
                    <label class="label"><span class="label-text">วันจบการเข้าร่วม (Leave Date)</span></label>
                    <input type="date" id="date-edit-leave" name="leave_date" class="input input-bordered w-full"
                        min="{{ \Carbon\Carbon::parse($course->date_start)->format('Y-m-d') }}"
                        max="{{ \Carbon\Carbon::parse($course->date_end)->format('Y-m-d') }}" required />
                </div>

                <div class="flex justify-end space-x-2 border-t pt-4 mt-2">
                    <label for="modal-date-edit" class="btn btn-ghost">ยกเลิก</label>
                    <button type="submit" class="btn btn-primary">ยืนยัน</button>
                </div>
            </form>
        </div>
    </div>




    {{-- Modal: Add Existing Member --}}
    <input type="checkbox" id="modal-add-existing" class="modal-toggle" />
    <div class="modal">
        <div class="modal-box w-11/12 max-w-5xl h-[80vh] flex flex-col p-0">
            <div class="p-4 border-b flex justify-between items-center bg-base-200">
                <h3 class="font-bold text-lg">เพิ่มผู้สมัครที่มีในระบบ</h3>
                <label for="modal-add-existing" class="btn btn-sm btn-circle btn-ghost">✕</label>
            </div>

            <div class="p-4 flex-shrink-0 bg-base-100 z-10">
                <div class="flex flex-wrap gap-2 items-end">
                    <div class="form-control w-full max-w-xs">
                        <label class="label"><span class="label-text">ชื่อ / นามสกุล</span></label>
                        <input type="text" id="search-name" class="input input-bordered w-full"
                            placeholder="พิมพ์ชื่อ หรือนามสกุล..." />
                    </div>
                    <div class="form-control w-full max-w-xs">
                        <label class="label"><span class="label-text">เบอร์โทร</span></label>
                        <input type="text" id="search-phone" class="input input-bordered w-full"
                            placeholder="พิมพ์เบอร์โทร..." />
                    </div>
                    <button class="btn btn-primary" id="btn-search-member">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        ค้นหา
                    </button>
                    <span id="search-loading" class="loading loading-spinner text-primary hidden"></span>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4 bg-base-100">
                <table class="table table-zebra w-full" id="table-search-results">
                    <thead class="sticky top-0 bg-base-100 shadow-sm z-0">
                        <tr>
                            <th>ชื่อ-นามสกุล</th>
                            <th>เพศ/อายุ</th>
                            <th>เบอร์โทร</th>
                            <th>Email</th>
                            <th class="text-right">เลือก</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- results here -->
                        <tr id="row-no-result" class="hidden">
                            <td colspan="5" class="text-center py-8 text-gray-500">
                                ไม่พบข้อมูล (ลองค้นหาด้วยคำอื่น)
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t bg-base-200 flex justify-end">
                <label for="modal-add-existing" class="btn">ปิด</label>
            </div>
        </div>
    </div>


    <script>
        $(function() {

            // 1) init DataTable + Buttons
            var table = $('#myTable').DataTable({
                pageLength: 100,
                autoWidth: false, // ความกว้างคอลัมน์คุมด้วย CSS ของ #myTable
                order: [
                    [1, 'asc']
                ],
                dom: 'Bfrtip',
                columnDefs: [{
                        targets: 18,
                        type: 'num'
                    } // your gap column
                ],
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export to Excel',
                    filename: '{{ $course->category . '_' . $course->date_start }}',
                    title: '{{ $course->category }} ({{ $course->date_start }})',
                    exportOptions: {
                        columns: '.eprint',
                        stripNewlines: false,
                        format: {
                            body: function(data, row, col, node) {
                                var $cell = $(node);
                                // รถตู้: ส่งออก Y หรือว่าง (ไม่ส่งออกขีด "–" ที่ใช้แสดงบนหน้าจอ)
                                var $van = $cell.find('.toggle-van');
                                if ($van.length) {
                                    return $van.attr('data-van') === 'yes' ? 'Y' : '';
                                }
                                // if this cell has a .remark-display inside, export only that
                                var $disp = $cell.find('.remark-display');
                                if ($disp.length) {
                                    return $disp.text().trim();
                                }

                                // preserve line breaks for Excel export
                                var $clone = $cell.clone();
                                $clone.find('.no-export').remove(); // เช่นปุ่ม "อีก N" ของคอร์สล่าสุด

                                // Strip accidental newlines from Blade HTML indentation BEFORE adding our own
                                $clone.html($clone.html().replace(/\n/g, ' '));

                                $clone.find('br').replaceWith('\n');
                                $clone.find('div').each(function() {
                                    $(this).append('\n');
                                });

                                var text = $clone.text();
                                // clean up extra whitespace but preserve newlines
                                text = text.replace(/[ \t]+/g, ' ')
                                    .replace(/\n\s+/g, '\n')
                                    .replace(/\s+\n/g, '\n')
                                    .trim();

                                return text.replace(/\n{2,}/g, '\n');
                            }
                        }
                    }

                }]
            });

            // คอร์สล่าสุด: ดูทั้งหมด / ย่อ
            // เปลี่ยนข้อความหมายเหตุโดยคงป้าย "เข้า: x-y" ไว้ (ใส่เป็นข้อความ ไม่ใช่ HTML)
        function setRemarkText($display, text) {
            $display.contents().filter(function() {
                return this.nodeType === Node.TEXT_NODE;
            }).remove();
            $display.prepend(document.createTextNode(text + ' '));
        }

        $('#myTable').on('click', '.history-toggle', function() {
                var $btn = $(this);
                var isOpen = $btn.attr('aria-expanded') === 'true';
                $btn.prev('.history').toggleClass('is-clamped', isOpen);
                $btn.attr('aria-expanded', String(!isOpen)).text(isOpen ? $btn.data('more') : 'ย่อ ▴');
            });

            // find the zero-based index of our “เพิ่มเติม” column
            var remarkColIndex = table.column('.remark-col').index();

            // 2) open modal
            $('#myTable').on('click', '.edit-remark', function() {
                var btn = $(this);
                $('#remark-apply-id').val(btn.data('apply-id'));
                $('#remark-value').val(btn.data('value') || '');
                $('#modal-remark').prop('checked', true);
            });

            // 3) AJAX submit remark
            $('#form-remark').on('submit', function(e) {
                e.preventDefault();

                var applyId = $('#remark-apply-id').val(),
                    newVal = $('#remark-value').val().trim() || '—';

                $.post('/admin/apply/' + applyId + '/remark', {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        remark: newVal
                    })
                    .done(function() {
                        // locate the row and its <td>
                        var $btn = $('#myTable button[data-apply-id="' + applyId + '"].edit-remark'),
                            $tr = $btn.closest('tr'),
                            $td = $tr.children('td').eq(remarkColIndex);

                        // 1️⃣ update the displayed text
                        var $oldDisp = $td.find('span[data-course-start]');
                        if ($oldDisp.length) {
                            setRemarkText($oldDisp, newVal);
                        } else {
                            $td.find('.remark-display').text(newVal);
                        }

                        // 2️⃣ update the data-order (for sorting/export)
                        $td.attr('data-order', newVal === '—' ? 0 : newVal);

                        // คอลัมน์ซ่อนที่ใช้ส่งออก Excel ต้องตรงกับที่แสดงบนจอ
                        $tr.children('td.remark-col').not($td).find('.remark-display').text(newVal);

                        // 3️⃣ let DataTables refresh its view (no cell.data() needed)
                        table.row($tr).invalidate().draw(false);

                        // 4️⃣ update the button’s stored value
                        $btn.data('value', newVal);

                        // close modal
                        $('#modal-remark').prop('checked', false);
                    })
                    .fail(function(xhr) {
                        swalAlert('บันทึกไม่สำเร็จ: ' + xhr.responseText, 'error');
                    });
            });

            // --- SHELTER EDIT LOGIC ---
            $('#myTable').on('click', '.edit-shelter', function() {
                var btn = $(this);
                $('#shelter-apply-id').val(btn.data('apply-id'));

                var shelter = btn.data('shelter') || 'ทั่วไป';
                if (shelter !== 'กุฏิพิเศษ') shelter = 'ทั่วไป';

                $('#shelter-type').val(shelter).trigger('change');
                $('#shelter-room-number').val('');

                $('#modal-shelter').prop('checked', true);
            });

            $('#shelter-type').on('change', function() {
                if ($(this).val() === 'กุฏิพิเศษ') {
                    $('#shelter-room-container').show();
                } else {
                    $('#shelter-room-container').hide();
                }
            });

            // สลับสถานะรถตู้ (yes/no) ของผู้สมัคร
            $('#myTable').on('click', '.toggle-van', function() {
                var $btn = $(this);
                var $tr = $btn.closest('tr');
                var newVan = $btn.data('van') === 'yes' ? 'no' : 'yes';

                $btn.prop('disabled', true);
                $.post('/admin/apply/' + $btn.data('apply-id') + '/van', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    van: newVan
                }).done(function(res) {
                    if (res.status === 'ok') {
                        $btn.data('van', res.van).attr('data-van', res.van)
                            .text(res.van === 'yes' ? 'Y' : '–')
                            .toggleClass('btn-active', res.van === 'yes')
                            .toggleClass('btn-ghost', res.van !== 'yes');
                        $tr.find('.updated-by-display').text(res.updated_by === 'Anonymous' ? 'NA' : res.updated_by);
                        table.row($tr).invalidate().draw(false);
                    } else {
                        swalAlert('ผิดพลาดในการบันทึกรถตู้', 'error');
                    }
                }).fail(function(xhr) {
                    swalAlert('บันทึกไม่สำเร็จ: ' + ((xhr.responseJSON && xhr.responseJSON.message) || xhr.status), 'error');
                }).always(function() {
                    $btn.prop('disabled', false);
                });
            });

            $('#form-shelter').on('submit', function(e) {
                e.preventDefault();

                var applyId = $('#shelter-apply-id').val();
                var shelterType = $('#shelter-type').val();
                var roomNumber = $('#shelter-room-number').val().trim();

                $.post('/admin/apply/' + applyId + '/shelter', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    shelter: shelterType,
                    room_number: roomNumber
                }).done(function(res) {
                    if (res.status === 'ok') {
                        var $btn = $('#myTable button[data-apply-id="' + applyId +
                            '"].edit-shelter');
                        var $tr = $btn.closest('tr');

                        var newDisplayText = res.shelter;
                        if (res.shelter === 'กุฏิพิเศษ') {
                            //reload page
                            location.reload();
                        }

                        $tr.find('.shelter-display').text(newDisplayText);
                        $btn.data('shelter', res.shelter);

                        // If remark was updated, update it in DOM too
                        if (res.remark) {
                            var $remarkBtn = $('#myTable button[data-apply-id="' + applyId +
                                '"].edit-remark');
                            $remarkBtn.data('value', res.remark);

                            var $td = $tr.children('td').eq(remarkColIndex);
                            var $oldDisp = $td.find('span[data-course-start]');
                            if ($oldDisp.length) {
                                setRemarkText($oldDisp, res.remark);
                            } else {
                                $td.find('.remark-display').text(res.remark);
                            }
                            $td.attr('data-order', res.remark);
                            $tr.children('td.remark-col').not($td).find('.remark-display').text(res.remark);
                        }

                        table.row($tr).invalidate().draw(false);

                        $('#modal-shelter').prop('checked', false);
                    } else {
                        swalAlert('ผิดพลาดในการบันทึกข้อมูลที่พัก', 'error');
                    }
                }).fail(function(xhr) {
                    swalAlert('บันทึกไม่สำเร็จ: ' + xhr.responseText, 'error');
                });
            });


            // --- EXISTING MEMBER SEARCH LOGIC ---
            var $modalExisting = $('#modal-add-existing');
            var $inputName = $('#search-name');
            var $inputPhone = $('#search-phone');
            var $btnSearch = $('#btn-search-member');
            var $tableBody = $('#table-search-results tbody');
            var $rowNoResult = $('#row-no-result');
            var $loading = $('#search-loading');

            // Trigger modal open
            $('.btn-open-existing-member').on('click', function(e) {
                e.preventDefault();
                $modalExisting.prop('checked', true);
                // focus input
                setTimeout(() => $inputName.focus(), 300);
            });

            // Search Trigger
            $btnSearch.on('click', doSearch);
            $inputName.on('keyup', function(e) {
                if (e.key === 'Enter') doSearch();
            });
            $inputPhone.on('keyup', function(e) {
                if (e.key === 'Enter') doSearch();
            });

            function doSearch() {
                var nameVal = $inputName.val().trim();
                var phoneVal = $inputPhone.val().trim();

                if (!nameVal && !phoneVal) {
                    swalAlert('กรุณากรอกชื่อ หรือเบอร์โทรอย่างน้อยหนึ่งช่อง', 'warning');
                    return;
                }

                $loading.removeClass('hidden');
                $rowNoResult.addClass('hidden');
                $tableBody.find('tr:not(#row-no-result)').remove();

                $.ajax({
                    url: "{{ route('admin.members.similar') }}",
                    method: 'GET',
                    data: {
                        first: nameVal,
                        phone: phoneVal
                    },
                    success: function(res) {
                        $loading.addClass('hidden');
                        if (res.ok && res.count > 0) {
                            renderRows(res.data);
                        } else {
                            $rowNoResult.removeClass('hidden');
                        }
                    },
                    error: function(err) {
                        $loading.addClass('hidden');
                        console.error(err);
                        swalAlert('เกิดข้อผิดพลาดขณะค้นหา', 'error');
                    }
                });
            }

            function renderRows(members) {
                members.forEach(function(m) {
                    var html = `
                        <tr class="hover">
                            <td>
                                <div class="font-bold text-primary">${m.name}</div>
                                <div class="text-xs text-gray-400">ID: ${m.id}</div>
                            </td>
                            <td>
                                <div>${m.gender || '-'}</div>
                                <div class="text-xs opacity-70">อายุ ${m.age || '-'}</div>
                            </td>
                            <td>${m.phone || '-'}</td>
                            <td>${m.email || '-'}</td>
                            <td class="text-right">
                                <button class="btn btn-sm btn-outline btn-success btn-select-member"
                                    data-id="${m.id}" data-name="${m.name}">
                                    เลือก
                                </button>
                            </td>
                        </tr>
                    `;
                    $tableBody.append(html);
                });
            }

            // Select Member Logic
            $tableBody.on('click', '.btn-select-member', function() {
                var memId = $(this).data('id');
                var memName = $(this).data('name');
                swalConfirm('ยืนยันเพิ่มคุณ "' + memName + '" เข้าสู่คอร์สนี้?').then(function(ok) {
                    if (ok) {
                        addExistingMember(memId);
                    }
                });
            });

            function addExistingMember(memId) {
                // Call add endpoint
                $.post("{{ route('admin.courses.addExistingMember') }}", {
                        _token: "{{ csrf_token() }}",
                        course_id: "{{ $course->id }}",
                        member_id: memId
                    })
                    .done(function(res) {
                        if (res.ok) {
                            // alert(res.message);
                            location.reload(); // reload to see new applicant
                        } else {
                            swalAlert('ไม่สามารถเพิ่มได้: ' + res.message, 'error');
                        }
                    })
                    .fail(function(xhr) {
                        var msg = 'เกิดข้อผิดพลาด';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg += ': ' + xhr.responseJSON.message;
                        }
                        swalAlert(msg, 'error');
                    });
            }

            // --- DATE EDIT MODAL LOGIC ---
            $('#myTable').on('click', '.btn-date-edit', function() {
                var btn = $(this);
                $('#date-edit-apply-id').val(btn.data('apply-id'));
                $('#date-edit-join').val(btn.data('join-date'));
                $('#date-edit-leave').val(btn.data('leave-date'));
                $('#modal-date-edit').prop('checked', true);
            });

            // --- DATE EDIT AJAX UPDATE ---
            $('#form-date-edit').on('submit', function(e) {
                e.preventDefault();

                var applyId = $('#date-edit-apply-id').val();
                var joinDate = $('#date-edit-join').val();
                var leaveDate = $('#date-edit-leave').val();

                if (joinDate > leaveDate) {
                    swalAlert('วันเริ่มเข้าร่วมต้องไม่มากกว่าวันจบการเข้าร่วม', 'warning');
                    return;
                }

                $.ajax({
                    url: '/admin/courses/applylist/' + applyId + '/update-join-date',
                    method: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        join_date: joinDate,
                        leave_date: leaveDate
                    },
                    success: function(res) {
                        if (res.success) {
                            // Update the button's data attributes so next time it opens it has the latest value
                            var $btn = $('#myTable button.btn-date-edit[data-apply-id="' +
                                applyId + '"]');
                            $btn.data('join-date', joinDate);
                            $btn.data('leave-date', leaveDate);

                            // Update the custom date label next to the remark
                            var $dateHost = $btn.closest('tr').find('span[data-course-start]');
                            var $dateLabel = $dateHost.find('label');
                            var cStart = $dateHost.attr('data-course-start');
                            var cEnd = $dateHost.attr('data-course-end');

                            var jsJoinDate = joinDate ? joinDate : cStart;
                            var jsLeaveDate = leaveDate ? leaveDate : cEnd;

                            if (jsJoinDate && jsLeaveDate && (jsJoinDate !== cStart || jsLeaveDate !== cEnd)) {
                                // Ex: "2026-03-21" -> "21", without the leading zero
                                var dJoin = jsJoinDate.split('-')[2].replace(/^0+/, '');
                                var dLeave = jsLeaveDate.split('-')[2].replace(/^0+/, '');

                                $dateLabel.text(', เข้า: ' + dJoin + '-' + dLeave).removeClass('hidden');
                            } else {
                                $dateLabel.addClass('hidden');
                            }

                            // Close modal and show small success visual (or reload if user prefers, but requested ajax)
                            $('#modal-date-edit').prop('checked', false);

                            // Optional flash or alert
                            // alert(res.message);
                        } else {
                            swalAlert('ผิดพลาด: ' + (res.message || 'ไม่ทราบสาเหตุ'), 'error');
                        }
                    },
                    error: function(xhr) {
                        var msg = 'เกิดข้อผิดพลาดในการอัพเดทวันที่';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg += ': ' + xhr.responseJSON.message;
                        }
                        swalAlert(msg, 'error');
                    }
                });
            });

            // --- เปลี่ยน "ยืนยันแล้ว" → "ผ่านการอบรม" ทั้งคอร์ส (มีป๊อปอัปยืนยัน; สถานะอื่นไม่เปลี่ยน) ---
            $('#btn-bulk-pass').on('click', function() {
                var $b = $(this);
                var count = parseInt($b.data('count'), 10) || 0;
                if (count === 0) {
                    swalAlert('ไม่มีผู้สมัครที่สถานะ "ยืนยันแล้ว" ในคอร์สนี้', 'info');
                    return;
                }
                var text = 'ผู้สมัครที่สถานะ "ยืนยันแล้ว" จำนวน ' + count + ' คน จะถูกเปลี่ยนเป็น "ผ่านการอบรม"\n' +
                    'สถานะอื่น (ยื่นใบสมัคร, ยุติกลางคัน, ยกเลิก ฯลฯ) จะไม่เปลี่ยน และระบบจะบันทึกชื่อผู้ดำเนินการ';
                var ask = (typeof Swal === 'undefined')
                    ? Promise.resolve(confirm(text))
                    : Swal.fire({
                        title: 'เปลี่ยนเป็น "ผ่านการอบรม" ทั้งคอร์ส?',
                        text: text,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'ยืนยัน เปลี่ยนสถานะ',
                        cancelButtonText: 'ยกเลิก',
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#adb5bd'
                    }).then(function(r) { return r.isConfirmed; });
                ask.then(function(ok) {
                    if (!ok) return;
                    $b.prop('disabled', true);
                    $.ajax({
                        url: $b.data('url'),
                        method: 'POST',
                        data: { _token: $('meta[name="csrf-token"]').attr('content') },
                        headers: { 'Accept': 'application/json' },
                        success: function(res) {
                            swalAlert('เปลี่ยนเป็น "ผ่านการอบรม" แล้ว ' + res.count + ' คน (โดย ' + res.updated_by + ')', 'success');
                            setTimeout(function() { window.location.reload(); }, 1500);
                        },
                        error: function(xhr) {
                            $b.prop('disabled', false);
                            swalAlert('บันทึกไม่สำเร็จ: ' + ((xhr.responseJSON && xhr.responseJSON.message) || xhr.status), 'error');
                        }
                    });
                });
            });

            // --- AJAX STATUS UPDATE LOGIC ---
            $('#myTable').on('click', '.status-update-link', function(e) {
                e.preventDefault();
                var $btn = $(this);
                var url = $btn.attr('href');
                var $tr = $btn.closest('tr');

                // เปลี่ยนเป็น "ยืนยันแล้ว" / "ยกเลิกสมัคร": ถามแอดมินว่าจะส่งอีเมล/SMS แจ้งผู้สมัครด้วยหรือไม่ (ส่งเมื่อเลือกส่งเท่านั้น)
                var targetStatus = decodeURIComponent(url.split('/').pop());
                var currentState = $.trim($tr.find('.state-display').text());
                var askKind = null;
                if (targetStatus === 'ยืนยันแล้ว' && currentState !== 'ยืนยันแล้ว') {
                    askKind = 'confirm';
                } else if (targetStatus === 'ยกเลิกการสมัคร' && currentState !== 'ยกเลิกสมัคร') {
                    askKind = 'cancel';
                }
                if (!askKind) {
                    updateStatus(url, $tr);
                    return;
                }

                askNotify(askKind).then(function(choice) {
                    if (choice === 'notify') {
                        updateStatus(url + (url.indexOf('?') === -1 ? '?' : '&') + 'notify=1', $tr);
                    } else if (choice === 'silent') {
                        updateStatus(url, $tr);
                    }
                    // choice === 'cancel': ไม่เปลี่ยนสถานะ
                });
            });

            // ถามว่าจะส่งอีเมล/SMS แจ้งผู้สมัครด้วยไหม → 'notify' | 'silent' | 'cancel'
            // kind: 'confirm' = ยืนยันการสมัคร, 'cancel' = แจ้งยกเลิก
            function askNotify(kind) {
                var isCancel = kind === 'cancel';
                var statusLabel = isCancel ? 'ยกเลิกสมัคร' : 'ยืนยันแล้ว';
                var questionText = isCancel
                    ? 'ต้องการส่งอีเมลและ SMS แจ้งการยกเลิกให้ผู้สมัครทันทีด้วยหรือไม่?'
                    : 'ต้องการส่งอีเมลและ SMS ยืนยันการสมัครให้ผู้สมัครด้วยหรือไม่?';
                if (typeof Swal === 'undefined') {
                    var notify = confirm(questionText + '\n\nตกลง = เปลี่ยนสถานะและส่งอีเมล/SMS\nยกเลิก = เปลี่ยนสถานะอย่างเดียว (ไม่ส่ง)');
                    return Promise.resolve(notify ? 'notify' : 'silent');
                }
                return Swal.fire({
                    title: 'เปลี่ยนสถานะเป็น "' + statusLabel + '"',
                    text: questionText,
                    icon: 'question',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'เปลี่ยนสถานะ + ส่งอีเมล/SMS',
                    denyButtonText: 'เปลี่ยนสถานะอย่างเดียว',
                    cancelButtonText: 'ยกเลิก',
                    confirmButtonColor: '#c9a750',
                    denyButtonColor: '#6c757d',
                    cancelButtonColor: '#adb5bd'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        return 'notify';
                    }
                    return result.isDenied ? 'silent' : 'cancel';
                });
            }

            function updateStatus(url, $tr) {
                $.ajax({
                    url: url,
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        if (res.success) {
                            $tr.find('.state-display').text(res.state);
                            if (res.notified) {
                                var noticeLabel = res.cancelled ? 'แจ้งยกเลิก' : 'ยืนยัน';
                                swalAlert('ส่งอีเมล' + noticeLabel + ': ' + (res.notified.email ? 'สำเร็จ' : 'ไม่สำเร็จ/ไม่มีอีเมล') +
                                    '\nส่ง SMS ' + noticeLabel + ': ' + (res.notified.sms ? 'สำเร็จ' : 'ไม่สำเร็จ/ไม่มีเบอร์มือถือไทย'), 'info');
                            }
                            $tr.find('.updated-by-display').text(res.updated_by ===
                                'Anonymous' ? 'NA' : res.updated_by);

                            // อัปเดตป้ายบทบาทครัว (แม่ครัว/ผู้ช่วย) ตามที่เลือก
                            var cookLabel = res.role === 'แม่ครัว' ? 'แม่ครัว' :
                                (res.role === 'ผู้ช่วยแม่ครัว' ? 'ผู้ช่วย' : '');
                            var $cookWrap = $tr.find('.cook-role-wrap');
                            if (cookLabel) {
                                $cookWrap.find('.cook-role-display').text(cookLabel);
                                $cookWrap.show();
                            } else {
                                $cookWrap.hide();
                            }

                            // Also drop the menu
                            if (document.activeElement) {
                                document.activeElement.blur();
                            }

                            // ถ้าสถานะยกเลิก/คืนสถานะ ไม่ตรงกับแท็บปัจจุบัน ให้เอาแถวออกจากตาราง
                            var isCancelTab = new URLSearchParams(window.location.search).get('group') === 'cancel';
                            if (typeof res.cancelled !== 'undefined' && res.cancelled !== isCancelTab) {
                                table.row($tr).remove().draw(false);
                            }
                        } else {
                            swalAlert('ผิดพลาด: ' + (res.message || 'ไม่ทราบสาเหตุ'), 'error');
                        }
                    },
                    error: function(xhr) {
                        var msg = 'เกิดข้อผิดพลาดในการอัพเดทสถานะ';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg += ': ' + xhr.responseJSON.message;
                        }
                        swalAlert(msg, 'error');
                    }
                });
            }

        });
    </script>
@endsection
