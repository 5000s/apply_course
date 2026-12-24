<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Bodhidhammayan')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- ฟอนต์ไทยอ่านง่าย (Sarabun) --}}
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">

    <link href="{{ asset('css/bodhi-theme.css') }}" rel="stylesheet">

    <!-- SweetAlert2 แทน confirm()/alert() ของเบราว์เซอร์ -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/swal-helpers.js') }}"></script>
    <script src="{{ asset('js/csrf-refresh.js') }}" data-locale="{{ app()->getLocale() }}"></script>

    @stack('head')
</head>

<body>
    {{-- Navbar --}}
    {{-- <nav class="navbar navbar-expand-lg bodhi-navbar py-2"> --}}
    {{-- <div class="container">
            <a class="navbar-brand bodhi-brand" href="{{ url('/') }}">โพธิธรรมญาณสถาน</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button> --}}
    {{-- <div id="navMain" class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto bodhi-nav">
                <li class="nav-item"><a class="nav-link" href="{{ url('/courses') }}">ตารางคอร์ส</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/stories') }}">ประสบการณ์</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/teachings') }}">ธรรมคำสอน</a></li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-sm btn-bodhi" href="{{ route('apply.direct',['course_id'=>request('course_id')]) }}">สมัครคอร์ส</a>
                </li>
            </ul>
        </div> --}}
    {{-- </div> --}}
    {{-- </nav> --}}

    {{-- Content --}}
    <main class="py-4">
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('partials.bodhi-footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
