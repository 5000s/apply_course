@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php $en = app()->getLocale() === 'en'; @endphp
    <div class="container" style="max-width: 520px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $en ? 'Confirm your email' : 'ยืนยันอีเมล' }}</h1>
                <p>
                    {{ $en
                        ? 'Register ' . $fullName . ' (' . $email . ') with the LINE account "' . $providerName . '" and continue?'
                        : 'ลงทะเบียน ' . $fullName . ' (' . $email . ') ด้วยบัญชี LINE "' . $providerName . '" และดำเนินการต่อ ใช่หรือไม่?' }}
                </p>
                <p class="small text-muted">
                    {{ $en ? 'If you did not request this, do not continue and close this page.'
                        : 'หากท่านไม่ได้เป็นผู้ขอ กรุณาอย่าดำเนินการต่อ และปิดหน้านี้' }}
                </p>

                <form method="POST" action="{{ route('auth.social.signup.confirm.save') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="btn btn-bodhi-green btn-lg w-100 fw-semibold">
                        {{ $en ? 'Confirm and continue' : 'ยืนยันและดำเนินการต่อ' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
