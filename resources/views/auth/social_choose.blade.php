@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php $en = app()->getLocale() === 'en'; @endphp
    <div class="container" style="max-width: 640px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4 text-center">
                <h1 class="h4 mb-2">{{ $en ? 'We could not find your account' : 'ไม่พบบัญชีของท่านในระบบ' }}</h1>
                <p class="text-muted">
                    {{ $en ? 'Signed in as ' . $name . ' (' . ucfirst($provider) . '). Are you a new student or a returning student?'
                        : 'เข้าสู่ระบบด้วย ' . ucfirst($provider) . ' ในชื่อ ' . $name . ' ท่านเป็นศิษย์ใหม่หรือศิษย์เก่า?' }}
                </p>

                <div class="row g-3 mt-2">
                    <div class="col-sm-6">
                        <div class="card h-100 border">
                            <div class="card-body d-flex flex-column">
                                <h2 class="h5">{{ $en ? 'New student' : 'ศิษย์ใหม่' }}</h2>
                                <p class="text-muted small flex-grow-1">{{ $en ? 'I have never applied or joined a course.' : 'ไม่เคยสมัครหรือเข้าร่วมคอร์สมาก่อน' }}</p>
                                <a href="{{ route('auth.social.new') }}" class="btn btn-bodhi-green w-100 fw-semibold">
                                    {{ $en ? 'Continue as new student' : 'ดำเนินการต่อ (ศิษย์ใหม่)' }}
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="card h-100 border">
                            <div class="card-body d-flex flex-column">
                                <h2 class="h5">{{ $en ? 'Returning student' : 'ศิษย์เก่า' }}</h2>
                                <p class="text-muted small flex-grow-1">{{ $en ? 'I have attended or applied before.' : 'เคยเข้าคอร์สหรือเคยส่งใบสมัครมาก่อน' }}</p>
                                <a href="{{ route('auth.social.existing') }}" class="btn btn-bodhi w-100 fw-semibold">
                                    {{ $en ? 'I am a returning student' : 'ฉันเป็นศิษย์เก่า' }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="small text-muted mt-3 mb-0">
                    {{ $en ? 'Returning students: if your account is not found, please contact the admin at LINE OA @bodhidhammayan'
                        : 'ศิษย์เก่าที่ไม่พบบัญชี กรุณาติดต่อแอดมินที่ LINE OA @bodhidhammayan' }}
                </p>
            </div>
        </div>
    </div>
@endsection
