{{-- ไอคอนสถานะหัวหน้า/อีเมลผลการสมัคร (success = เขียว, danger = แดง, warning = เหลือง, pending = ฟ้า)
     หน้าเว็บใช้ SVG; อีเมลใช้ตัวอักษรในวงกลมแบบ inline เพราะ Gmail ไม่แสดง <svg> --}}
@props(['type' => 'success', 'email' => false])
@php
    $emailStyle = [
        'success' => ['#198754', '&#10003;'],
        'danger' => ['#dc3545', '&#10005;'],
        'pending' => ['#0d6efd', 'i'],
    ];
@endphp
@if ($email)
    @if ($type === 'warning')
        <div style="font-size: 56px; line-height: 64px; height: 64px; color: #ffc107; text-align: center; font-family: Arial, sans-serif;">&#9888;&#65038;</div>
    @else
        <div style="width: 64px; height: 64px; line-height: 64px; margin: 0 auto; border-radius: 50%; background: {{ $emailStyle[$type][0] }}; color: #ffffff; font-size: 34px; font-weight: 700; text-align: center; font-family: Arial, sans-serif;">{!! $emailStyle[$type][1] !!}</div>
    @endif
@elseif ($type === 'success')
    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-check-circle-fill"
        viewBox="0 0 16 16">
        <path
            d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z" />
    </svg>
@elseif ($type === 'danger')
    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-x-circle-fill"
        viewBox="0 0 16 16">
        <path
            d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293 5.354 4.646z" />
    </svg>
@elseif ($type === 'warning')
    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor"
        class="bi bi-exclamation-triangle-fill" viewBox="0 0 16 16">
        <path
            d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2" />
    </svg>
@else
    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-clock-fill"
        viewBox="0 0 16 16">
        <path
            d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z" />
    </svg>
@endif
