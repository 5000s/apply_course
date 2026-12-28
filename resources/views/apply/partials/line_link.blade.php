{{-- ลิงก์ "รับแจ้งเตือนทาง LINE" (ผูกบัญชี LINE กับผู้สมัคร) แสดงเมื่อตั้งค่า LINE ใน .env แล้วเท่านั้น --}}
@php
    $lineLinkUrl = app(\App\Services\LineMessenger::class)->linkUrl($apply->member ?? null);
    $lineIsEn = ($lang ?? 'th') === 'en';
@endphp
@if ($lineLinkUrl)
    <div style="margin: 0 0 24px; padding: 14px 16px; border: 1px solid #06c755; border-radius: 8px; background: #f0fbf4; text-align: center;">
        <p style="margin: 0 0 10px; color: #333333; font-size: 15px;">
            {{ $lineIsEn ? 'Get updates about your application on LINE' : 'รับแจ้งเตือนการสมัครคอร์สทาง LINE' }}
        </p>
        <a href="{{ $lineLinkUrl }}"
            style="display: inline-block; padding: 10px 22px; background: #06c755; color: #ffffff; text-decoration: none; border-radius: 6px; font-size: 15px;">
            {{ $lineIsEn ? 'Connect LINE' : 'ผูกบัญชี LINE' }}
        </a>
    </div>
@endif
