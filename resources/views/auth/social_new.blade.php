@extends('layouts.app')

@section('body_class', 'bodhi-theme')

@section('content')
    @php
        $en = app()->getLocale() === 'en';
        $isGoogle = $provider === 'google';
    @endphp
    <div class="container" style="max-width: 520px;">
        <div class="card shadow-sm my-5">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $en ? 'New student registration' : 'ลงทะเบียนศิษย์ใหม่' }}</h1>
                <p class="text-muted">
                    {{ $isGoogle
                        ? ($en ? 'Please confirm your name. You will then fill in your personal details.' : 'กรุณายืนยันชื่อ-นามสกุลของท่าน จากนั้นจะไปกรอกข้อมูลส่วนตัว')
                        : ($en ? 'Enter your name and email. We will send a confirmation link to the email, then you can fill in your personal details.' : 'กรุณากรอกชื่อ-นามสกุลและอีเมล เราจะส่งลิงก์ยืนยันไปที่อีเมลนั้น จากนั้นจึงไปกรอกข้อมูลส่วนตัว') }}
                </p>

                <form method="POST" action="{{ $isGoogle ? route('auth.social.new.google') : route('auth.social.new.line') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">{{ $en ? 'First name' : 'ชื่อ' }}</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $givenName) }}" required autofocus
                            class="form-control @error('name') is-invalid @enderror">
                        @error('name')<span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="surname" class="form-label">{{ $en ? 'Last name' : 'นามสกุล' }}</label>
                        <input id="surname" type="text" name="surname" value="{{ old('surname', $familyName) }}" required
                            class="form-control @error('surname') is-invalid @enderror">
                        @error('surname')<span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">{{ $en ? 'Email' : 'อีเมล' }}</label>
                        @if ($isGoogle)
                            <input id="email" type="email" value="{{ $email }}" readonly class="form-control">
                        @else
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email')<span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>@enderror
                        @endif
                    </div>
                    <button type="submit" class="btn btn-bodhi-green btn-lg w-100 fw-semibold">
                        {{ $isGoogle ? ($en ? 'Continue' : 'ดำเนินการต่อ') : ($en ? 'Send confirmation link' : 'ส่งลิงก์ยืนยัน') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
