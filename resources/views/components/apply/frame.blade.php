{{-- กรอบหน้า/อีเมลผลการสมัคร: หน้าเว็บใช้ Bootstrap ตามเดิม ส่วนอีเมลใส่สไตล์ inline เพราะโปรแกรมอีเมลไม่โหลด CSS ภายนอก --}}
@props(['email' => false])
<div class="container py-5" @if ($email) style="max-width: 680px; margin: 0 auto; padding: 24px 16px;" @endif>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0"
                @if ($email) style="background: #ffffff; border: 1px solid #eeeeee; border-radius: 16px;" @endif>
                <div class="card-body p-4 p-md-5" @if ($email) style="padding: 32px;" @endif>
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
