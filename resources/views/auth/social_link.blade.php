@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php $en = app()->getLocale() === 'en'; @endphp
    <div class="container" style="max-width: 520px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $en ? 'Link your LINE account' : 'ผูกบัญชี LINE' }}</h1>
                <p class="text-muted">
                    {{ $en
                        ? 'This is the first time this LINE account (' . $name . ') signs in. Enter the email you used with the system and we will send a confirmation link to it. After that you can sign in with LINE in one tap.'
                        : 'บัญชี LINE นี้ (' . $name . ') เข้าสู่ระบบครั้งแรก กรุณากรอกอีเมลที่เคยใช้กับระบบ เราจะส่งลิงก์ยืนยันไปที่อีเมลนั้น หลังจากนั้นจะเข้าสู่ระบบด้วย LINE ได้ในปุ่มเดียว' }}
                </p>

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
                        {{ $en ? 'Send confirmation link' : 'ส่งลิงก์ยืนยัน' }}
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
