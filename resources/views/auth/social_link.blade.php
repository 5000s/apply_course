@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php $en = app()->getLocale() === 'en'; @endphp
    <div class="container" style="max-width: 520px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4">
                @if ($name)
                    <h1 class="h4 mb-3">{{ $en ? 'Find your account' : 'ค้นหาบัญชีเดิมของท่าน' }}</h1>
                    <p class="text-muted">
                        {{ $en
                            ? 'This ' . ucfirst($provider) . ' account (' . $name . ') is not linked yet. Enter the email you used with the system and we will send a confirmation link to it. After that you can sign in with ' . ucfirst($provider) . ' in one tap.'
                            : 'บัญชี ' . ucfirst($provider) . ' นี้ (' . $name . ') ยังไม่ได้เชื่อมกับบัญชีในระบบ กรุณากรอกอีเมลที่เคยใช้กับระบบ เราจะส่งลิงก์ยืนยันไปที่อีเมลนั้น หลังจากนั้นจะเข้าสู่ระบบด้วย ' . ucfirst($provider) . ' ได้ในปุ่มเดียว' }}
                    </p>
                @else
                    <h1 class="h4 mb-3">{{ $en ? 'Sign in with email' : 'เข้าสู่ระบบด้วยอีเมล' }}</h1>
                    <p class="text-muted">
                        {{ $en
                            ? 'Enter the email you used with the system. We will send a sign-in link to it (valid for 30 minutes, can be used once).'
                            : 'กรอกอีเมลที่เคยใช้กับระบบ เราจะส่งลิงก์เข้าสู่ระบบไปที่อีเมลนั้น (ลิงก์มีอายุ 30 นาที ใช้ได้ครั้งเดียว)' }}
                    </p>
                @endif

                <form method="POST" action="{{ route('auth.social.link.send') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">{{ $en ? 'Email' : 'อีเมล' }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            class="form-control @error('email') is-invalid @enderror">
                        @error('email')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-bodhi btn-lg w-100 fw-semibold">
                        {{ $name ? ($en ? 'Send confirmation link' : 'ส่งลิงก์ยืนยัน') : ($en ? 'Send sign-in link' : 'ส่งลิงก์เข้าสู่ระบบ') }}
                    </button>
                </form>

                <p class="small text-muted mt-3 mb-0">
                    {{ $en ? 'No account or no access to that email? Contact the admin at LINE OA @bodhidhammayan'
                        : 'ไม่มีบัญชี หรือเข้าอีเมลนั้นไม่ได้ ติดต่อแอดมินที่ LINE OA @bodhidhammayan' }}
                </p>
            </div>
        </div>
    </div>
@endsection
