@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php $en = app()->getLocale() === 'en'; @endphp
    <div class="container" style="max-width: 640px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4 text-center">
                <h1 class="h4 mb-2">{{ $en ? 'We could not find your account' : 'ไม่พบบัญชีของท่านในระบบ' }}</h1>
                <p class="text-muted">
                    {{ $en ? 'Signed in as ' . $name . ' (' . ucfirst($provider) . '). This account is not linked to a student account yet.'
                        : 'เข้าสู่ระบบด้วย ' . ucfirst($provider) . ' ในชื่อ ' . $name . ' บัญชีนี้ยังไม่ได้เชื่อมกับบัญชีในระบบ' }}
                </p>

                <div class="card border mt-2 text-start">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5">{{ $en ? 'New student' : 'ศิษย์ใหม่' }}</h2>
                        <p class="text-muted small">{{ $en ? 'I have never applied or joined a course.' : 'ไม่เคยสมัครหรือเข้าร่วมคอร์สมาก่อน' }}</p>
                        <a href="{{ route('auth.social.new') }}" class="btn btn-bodhi-green w-100 fw-semibold">
                            {{ $en ? 'Continue as new student' : 'ดำเนินการต่อ (ศิษย์ใหม่)' }}
                        </a>
                    </div>
                </div>

                <p class="small mt-3 mb-0">
                    {{ $en ? 'Already applied or attended a course before?' : 'เคยสมัครหรือเคยเข้าคอร์สมาก่อน?' }}
                    <a href="{{ route('auth.social.existing') }}" class="link-bodhi fw-semibold">
                        {{ $en ? 'Confirm your email to find your account' : 'ยืนยันอีเมลเพื่อค้นหาบัญชีเดิม' }}
                    </a>
                </p>
                <p class="small text-muted mt-2 mb-0">
                    {{ $en ? 'Cannot access your old email? Contact the admin at LINE OA @bodhidhammayan'
                        : 'เข้าอีเมลเดิมไม่ได้ ติดต่อแอดมินที่ LINE OA @bodhidhammayan' }}
                </p>
            </div>
        </div>
    </div>
@endsection
