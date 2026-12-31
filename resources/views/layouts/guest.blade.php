<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @php $isNativeDriverApp = str_contains((string) request()->userAgent(), 'NatyarzaavDriverApp'); @endphp
    <meta name="viewport" content="width=device-width, initial-scale=1{{ $isNativeDriverApp ? ', maximum-scale=1, user-scalable=no' : '' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — Natyarzaav Outsourcing</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="kb-auth-wrapper @yield('wrapper_class', '')">
    <div class="kb-auth-card @yield('card_class', '')" style="@yield('card_style', '')">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-4">
            <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none text-dark">
                <img src="{{ asset('images/logo-nav-dark.png') }}" alt="PT. Natyarza Artha Vardhana" style="height: 44px; width: auto; max-width: 225px; object-fit: contain;">
            </a>
            <a href="{{ route('home') }}" class="small text-muted text-decoration-none flex-shrink-0" title="Kembali ke Beranda">
                <i class="bi bi-arrow-left me-1"></i>Beranda
            </a>
        </div>

        @if(session('status'))
            <div class="alert alert-success small">{{ session('status') }}</div>
        @endif
        @if(session('success'))
            <div class="alert alert-success small">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Mohon periksa kembali isian berikut:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</div>
@stack('scripts')
</body>
</html>
