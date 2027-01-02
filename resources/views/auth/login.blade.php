@extends('layouts.guest')

@section('title', 'Masuk')
@section('wave_mode', 'login')
@section('card_class', 'kb-auth-friendly')
@section('wrapper_class', 'kb-auth-friendly-wrap')
@section('card_style', 'max-width: 460px;')

@section('wave_hero')
    @include('partials.auth-wave-hero', [
        'mode' => 'login',
        'splash' => true,
        'heroTitle' => 'Selamat Datang',
        'heroSubtitle' => 'Masuk menggunakan <strong>username</strong> atau <strong>nomor identitas</strong> Anda.',
    ])
@endsection

@section('content')
    @include('partials.auth-friendly-styles')
    @php
        $recaptcha = app(\App\Support\RecaptchaService::class);
        $recaptchaEnabled = $recaptcha->isEnabled();
        $recaptchaSiteKey = $recaptcha->siteKey();
    @endphp

    <div class="kb-friendly">
        <form method="POST" action="{{ route('login') }}" id="kbLoginForm"
              data-recaptcha-site-key="{{ $recaptchaEnabled ? $recaptchaSiteKey : '' }}"
              data-recaptcha-script-src="{{ $recaptchaEnabled ? 'https://www.google.com/recaptcha/api.js?render=' . urlencode($recaptchaSiteKey) : '' }}"
              data-recaptcha-action="login"
              novalidate>
            @csrf

            @if($recaptchaEnabled)
                <input type="hidden" name="g-recaptcha-response" id="kbRecaptchaToken" data-recaptcha-token value="">
            @endif

            <div class="mb-3 kb-stagger" data-delay="1">
                <label for="login" class="form-label">Username / Nomor Identitas</label>
                <div class="kb-f-icon-input">
                    <i class="bi bi-person"></i>
                    <input type="text" class="form-control @error('login') is-invalid @enderror"
                           id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                           autocapitalize="none" spellcheck="false"
                           placeholder="Contoh: budi atau NTZ-MD-2026-0001">
                </div>
            </div>

            <div class="mb-3 kb-stagger" data-delay="2">
                <label for="password" class="form-label">Password</label>
                <div class="kb-f-icon-input has-eye">
                    <i class="bi bi-lock"></i>
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                           id="password" name="password" required autocomplete="current-password"
                           placeholder="Ketik password Anda">
                    <button type="button" class="kb-f-eye" data-toggle-password="password"
                            aria-label="Lihat password" title="Lihat / Sembunyikan Password">
                        <i class="bi bi-eye"></i><span>Lihat</span>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 kb-stagger" data-delay="3">
                <label class="kb-f-check" for="remember">
                    <input type="checkbox" name="remember" id="remember">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('password.request') }}" class="kb-f-link">Lupa password?</a>
            </div>

            @if($recaptchaEnabled)
                <div id="kbRecaptchaClientError" data-recaptcha-error class="alert alert-danger d-none mb-3" style="font-size: 1rem; border-radius: 12px;"></div>
            @endif

            <div class="kb-stagger" data-delay="4">
                <button type="submit" id="kbLoginSubmitBtn" data-recaptcha-submit class="btn btn-primary w-100 kb-f-btn">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk
                </button>
            </div>

            @if($recaptchaEnabled)
                <div class="text-muted text-center mt-2 kb-stagger" data-delay="5" style="font-size: 0.8rem; line-height: 1.45;">
                    <i class="bi bi-shield-check text-success me-1"></i>Dilindungi Google reCAPTCHA v3 ·
                    <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="text-muted">Privasi</a> &amp;
                    <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="text-muted">Ketentuan</a> berlaku.
                </div>
            @endif
        </form>

        <div class="kb-f-divider kb-stagger" data-delay="5"><span>atau</span></div>

        <div class="d-grid gap-2 kb-stagger" data-delay="6">
            <a href="{{ route('recruitment.public.create') }}" data-wave-nav="register" class="btn btn-outline-primary kb-f-btn-secondary">
                <i class="bi bi-pencil-square"></i> Daftar Mitra Driver
            </a>
            <a href="{{ route('recruitment.public.status') }}" data-wave-nav="status" class="btn btn-light kb-f-btn-secondary border">
                <i class="bi bi-search"></i> Cek Status Pendaftaran
            </a>
        </div>
    </div>
@endsection

@push('scripts')
@if($recaptchaEnabled)
<script src="https://www.google.com/recaptcha/api.js?render={{ urlencode($recaptchaSiteKey) }}" data-kb-recaptcha="1" async defer></script>
@endif
@endpush
