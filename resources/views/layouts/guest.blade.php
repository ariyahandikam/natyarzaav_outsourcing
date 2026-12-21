<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — KOBANTER Integrated System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="kb-auth-wrapper">
    <div class="kb-auth-card" style="@yield('card_style', '')">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-4">
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-3 text-decoration-none text-dark">
                <span class="kb-brand-mark" style="width: 44px; height: 44px; font-size: 1.2rem;">K</span>
                <div>
                    <h1 class="h5 fw-bold mb-0">KOBANTER</h1>
                    <div class="text-muted small">Koperasi Bandung Tertib Baru</div>
                </div>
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
            <div class="alert alert-danger small">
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
</body>
</html>
