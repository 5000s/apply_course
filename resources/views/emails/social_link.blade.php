<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $signup = !empty($signup); @endphp
    <title>{{ $signup ? ($en ? 'Confirm your email' : 'ยืนยันอีเมล') : ($en ? 'Confirm linking your LINE account' : 'ยืนยันการผูกบัญชี LINE') }}</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333333;">
    <div style="max-width: 600px; margin: 20px auto; padding: 24px; background: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px;">
        <h2 style="margin-top: 0;">{{ $signup ? ($en ? 'Confirm your email' : 'ยืนยันอีเมลเพื่อเริ่มใช้งาน') : ($en ? 'Confirm linking your LINE account' : 'ยืนยันการผูกบัญชี LINE') }}</h2>
        <p>{{ $en ? 'Dear ' . $name . ',' : 'เรียน ' . $name }}</p>
        <p>
            @if ($signup)
                {{ $en
                    ? 'Someone used your email to register with the LINE account "' . $providerName . '". If this was you, press the button below to confirm your email and continue (valid for ' . $minutes . ' minutes).'
                    : 'มีผู้ใช้อีเมลของท่านสมัครใช้งานด้วยบัญชี LINE "' . $providerName . '" หากเป็นท่านเอง กรุณากดปุ่มด้านล่างเพื่อยืนยันอีเมลและดำเนินการต่อ (ลิงก์มีอายุ ' . $minutes . ' นาที)' }}
            @else
                {{ $en
                    ? 'Someone asked to link the LINE account "' . $providerName . '" to your account so it can sign in without a password. If this was you, press the button below (valid for ' . $minutes . ' minutes).'
                    : 'มีผู้ขอผูกบัญชี LINE "' . $providerName . '" กับบัญชีของท่าน เพื่อเข้าสู่ระบบโดยไม่ต้องใช้รหัสผ่าน หากเป็นท่านเอง กรุณากดปุ่มด้านล่าง (ลิงก์มีอายุ ' . $minutes . ' นาที)' }}
            @endif
        </p>
        <p style="text-align: center; margin: 28px 0;">
            <a href="{{ $url }}" style="display: inline-block; padding: 12px 25px; background-color: #06c755; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">
                {{ $en ? 'Confirm' : 'ยืนยัน' }}
            </a>
        </p>
        <p style="color: #dc3545; font-size: 14px;">
            {{ $en ? 'If you did not request this, ignore this email and do not press the button.'
                : 'หากท่านไม่ได้เป็นผู้ขอ กรุณาเพิกเฉยต่ออีเมลนี้ และอย่ากดปุ่ม' }}
        </p>
    </div>
</body>
</html>
