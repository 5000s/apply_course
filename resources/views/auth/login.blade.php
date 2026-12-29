@extends('layouts.app')

{{-- หน้าแรก (ผู้ที่ยังไม่เข้าสู่ระบบถูกส่งมาที่นี่) — ใช้ธีมเดียวกับหน้าสมัครคอร์ส direct --}}
@section('body_class', 'bodhi-theme')

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/bodhi-theme.css') }}" rel="stylesheet">
    <style>
        /* แถบเมนูด้านบน (มาจาก layouts.app) ให้โทนเดียวกับธีม เฉพาะหน้านี้ */
        .bodhi-theme .navbar {
            background: #fffdf8 !important;
            border-bottom: 1px solid #eee;
            box-shadow: none !important;
        }

        .bodhi-theme .navbar .nav-link {
            color: var(--bodhi-brown) !important;
            font-weight: 600;
        }

        /* public/css/app.css ตั้งสีปุ่ม btn-danger ตรงๆ จึงต้อง override ที่ background/border */
        .bodhi-theme .navbar .btn-danger {
            background-color: var(--bodhi-gold);
            border-color: var(--bodhi-gold);
            box-shadow: none !important;
        }

        .bodhi-theme .navbar .btn-danger:hover,
        .bodhi-theme .navbar .btn-danger:focus,
        .bodhi-theme .navbar .btn-danger:active {
            background-color: var(--bodhi-gold-2);
            border-color: var(--bodhi-gold-2);
        }

        .bodhi-home-hero .hero-image-wrap {
            position: relative;
        }

        /* ไล่เงาใต้รูป ให้ชื่อสถานที่อ่านออกบนรูป */
        .bodhi-home-hero .hero-image-wrap::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(0, 0, 0, 0) 45%, rgba(36, 28, 18, .55) 100%);
        }

        .bodhi-home-hero .hero-caption {
            position: absolute;
            left: 1.5rem;
            bottom: 1.1rem;
            z-index: 1;
            color: #fff;
            font-weight: 600;
            letter-spacing: .5px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, .4);
        }

        .bodhi-home-title {
            color: var(--bodhi-brown);
            font-weight: 700;
            font-size: clamp(1.5rem, 1.25rem + .8vw, 1.85rem);
            text-wrap: balance;
        }

        .bodhi-home-hero .hero-image {
            object-position: center 65%;
        }

        .bodhi-home-lead {
            color: var(--bodhi-mute);
        }

        .bodhi-home-login {
            background: var(--bodhi-soft);
            border-radius: .85rem;
        }

        .bodhi-home .form-control {
            border-radius: .6rem;
            padding: .65rem .85rem;
        }

        .bodhi-home .form-control:focus {
            border-color: var(--bodhi-gold);
            box-shadow: 0 0 0 .2rem rgba(201, 167, 80, .2);
        }

        .bodhi-home .form-check-input:checked {
            background-color: var(--bodhi-gold);
            border-color: var(--bodhi-gold);
        }

        .bodhi-home .link-bodhi {
            color: var(--bodhi-brown);
            text-decoration-color: rgba(201, 167, 80, .6);
            text-underline-offset: 3px;
        }

        .bodhi-home .link-bodhi:hover {
            color: var(--bodhi-gold-2);
        }

        /* เส้นคั่น "สำหรับผู้ที่ไม่เคยเข้าระบบมาก่อน" */
        .bodhi-divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--bodhi-brown);
            font-weight: 600;
        }

        .bodhi-divider::before,
        .bodhi-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--bodhi-gold), transparent);
        }

        /* การ์ดเลือก ศิษย์เก่า / ศิษย์ใหม่ */
        .bodhi-choice {
            border-top: 4px solid var(--bodhi-gold);
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .bodhi-choice.is-new {
            border-top-color: var(--bodhi-green);
        }

        .bodhi-choice:hover {
            transform: translateY(-2px);
            box-shadow: 0 .5rem 1.25rem rgba(90, 70, 50, .12) !important;
        }

        .bodhi-choice-title {
            color: var(--bodhi-brown);
            font-weight: 700;
        }

        .btn-bodhi-green {
            --bs-btn-color: #fff;
            --bs-btn-bg: var(--bodhi-green);
            --bs-btn-border-color: var(--bodhi-green);
            --bs-btn-hover-color: #fff;
            --bs-btn-hover-bg: #1b3a2e;
            --bs-btn-hover-border-color: #1b3a2e;
            --bs-btn-active-bg: #1b3a2e;
            --bs-btn-focus-shadow-rgb: 36, 75, 60;
        }

        @media (prefers-reduced-motion: reduce) {
            .bodhi-choice {
                transition: none;
            }

            .bodhi-choice:hover {
                transform: none;
            }
        }
    </style>
@endpush

@section('content')
    <div class="container bodhi-home" style="max-width: 960px;">

        {{-- รูปสถานที่ + เข้าสู่ระบบ --}}
        <div class="card shadow-sm bodhi-home-hero mb-4 overflow-hidden">
            <div class="hero-image-wrap">
                <img src="{{ asset('images/Saraburi.jpeg') }}" alt="{{ __('auth.home.place') }}" class="hero-image"
                    width="1600" height="1001" fetchpriority="high">
                <div class="hero-caption">{{ __('auth.home.place') }}</div>
            </div>

            <div class="card-body p-4 p-lg-5">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-6">
                        <h1 class="bodhi-home-title mb-2">{{ __('auth.home.title') }}</h1>
                        <p class="bodhi-home-lead mb-0">{{ __('auth.home.lead') }}</p>
                    </div>

                    <div class="col-lg-6">
                        <div class="bodhi-home-login p-4">
                            @if (!empty($staff))
                            {{-- เจ้าหน้าที่ (แอดมิน/editor): อีเมล + รหัสผ่าน (ศิษย์เข้าด้วย Google / LINE / ลิงก์ทางอีเมล) --}}
                            <form method="POST" action="{{ route('login') }}">
                                @csrf

                                <div class="mb-3">
                                    <label for="email" class="form-label">{{ __('auth.Email Address') }}</label>
                                    <input id="email" type="email"
                                        class="form-control @error('email') is-invalid @enderror" name="email"
                                        value="{{ old('email', request('email')) }}" required autofocus
                                        autocomplete="email">
                                    @error('email')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">{{ __('auth.Password') }}</label>
                                    <input id="password" type="password"
                                        class="form-control @error('password') is-invalid @enderror" name="password"
                                        required autocomplete="current-password">
                                    @error('password')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                            {{ old('remember') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="remember">{{ __('auth.Remember Me') }}</label>
                                    </div>
                                    @if (Route::has('password.request'))
                                        <a class="link-bodhi small" href="{{ route('password.request') }}">
                                            {{ __('auth.Forgot Your Password?') }}
                                        </a>
                                    @endif
                                </div>

                                <button type="submit" class="btn btn-bodhi btn-lg w-100 fw-semibold">
                                    {{ __('auth.Login') }}
                                </button>
                            </form>
                            @else
                            {{-- เข้าสู่ระบบด้วย Google / LINE / ลิงก์ทางอีเมล (แสดงเฉพาะผู้ให้บริการที่ตั้งค่าใน .env แล้ว) --}}
                            @php $socialProviders = app(\App\Services\SocialLogin::class)->enabledProviders(); @endphp
                            @if (session('social_status'))
                                <div class="alert alert-success small mb-3" role="status">{{ session('social_status') }}</div>
                            @endif
                            @error('social')
                                <div class="alert alert-danger small mb-3" role="alert">{{ $message }}</div>
                            @enderror
                            <div class="d-grid gap-2">
                                @if (in_array('google', $socialProviders, true))
                                    <a href="{{ route('auth.social.redirect', 'google') }}"
                                        class="btn btn-outline-secondary btn-lg fw-semibold">
                                        {{ __('auth.social.google') }}
                                    </a>
                                @endif
                                @if (in_array('line', $socialProviders, true))
                                    <a href="{{ route('auth.social.redirect', 'line') }}"
                                        class="btn btn-lg fw-semibold text-white" style="background-color: #06c755;">
                                        {{ __('auth.social.line') }}
                                    </a>
                                @endif
                                @if ($socialProviders)
                                    <div class="text-center text-muted small">{{ __('auth.social.or') }}</div>
                                @endif
                                <a href="{{ route('auth.social.link.form') }}" class="btn btn-bodhi btn-lg fw-semibold">
                                    {{ __('auth.social.email') }}
                                </a>
                            </div>
                            <div class="text-center text-muted small mt-2">{{ __('auth.social.note') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- สำหรับผู้ที่ไม่เคยเข้าระบบมาก่อน --}}
        <div class="bodhi-divider my-4">{{ __('auth.notice') }}</div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card shadow-sm h-100 bodhi-choice">
                    <div class="card-body p-4 d-flex flex-column text-center">
                        <h2 class="h5 bodhi-choice-title mb-2">{{ __('auth.alumni.title') }}</h2>
                        <p class="text-muted flex-grow-1">{{ __('auth.alumni.desc') }}</p>
                        <a href="{{ route('request-access') }}" class="btn btn-bodhi w-100 py-3 fw-semibold">
                            {{ __('auth.alumni.button') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm h-100 bodhi-choice is-new">
                    <div class="card-body p-4 d-flex flex-column text-center">
                        <h2 class="h5 bodhi-choice-title mb-2">{{ __('auth.new.title') }}</h2>
                        <p class="text-muted flex-grow-1">{{ __('auth.new.desc') }}</p>
                        <a href="{{ route('register') }}" class="btn btn-bodhi-green w-100 py-3 fw-semibold">
                            {{ __('auth.new.button') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.bodhi-footer')
@endsection
