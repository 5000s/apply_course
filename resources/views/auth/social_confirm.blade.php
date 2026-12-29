@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php
        $en = app()->getLocale() === 'en';
        [$local, $domain] = array_pad(explode('@', (string) $email, 2), 2, '');
        $masked = mb_substr($local, 0, 2) . str_repeat('*', max(mb_strlen($local) - 2, 0)) . ($domain !== '' ? '@' . $domain : '');
    @endphp
    <div class="container" style="max-width: 520px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $en ? 'Confirm linking' : 'ยืนยันการผูกบัญชี' }}</h1>
                <p>
                    {{ $en
                        ? 'Link the ' . ucfirst($provider) . ' account "' . $providerName . '" to the account ' . $masked . ' and sign in?'
                        : 'ผูกบัญชี ' . ucfirst($provider) . ' "' . $providerName . '" กับบัญชี ' . $masked . ' และเข้าสู่ระบบ ใช่หรือไม่?' }}
                </p>
                <p class="small text-muted">
                    {{ $en ? 'If you did not request this, do not continue and close this page.'
                        : 'หากท่านไม่ได้เป็นผู้ขอ กรุณาอย่าดำเนินการต่อ และปิดหน้านี้' }}
                </p>

                <form method="POST" action="{{ route('auth.social.link.confirm.save') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="btn btn-bodhi btn-lg w-100 fw-semibold">
                        {{ $en ? 'Confirm and sign in' : 'ยืนยันและเข้าสู่ระบบ' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
