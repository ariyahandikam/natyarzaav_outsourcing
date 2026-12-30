@extends('layouts.guest')

@section('title', 'Masuk')
@section('card_class', 'kb-auth-friendly')
@section('wrapper_class', 'kb-auth-friendly-wrap')
@section('card_style', 'max-width: 480px;')

@section('content')
    @include('partials.auth-friendly-styles')
    @php
        $recaptcha = app(\App\Support\RecaptchaService::class);
        $recaptchaEnabled = $recaptcha->isEnabled();
        $recaptchaSiteKey = $recaptcha->siteKey();
    @endphp

    <div class="kb-friendly">
        <h1 class="kb-f-title">Selamat Datang</h1>
        <p class="kb-f-subtitle">Silakan masuk menggunakan <strong>username</strong> atau <strong>nomor identitas</strong> Anda.</p>

        <form method="POST" action="{{ route('login') }}" id="kbLoginForm" novalidate>
            @csrf

            @if($recaptchaEnabled)
                <input type="hidden" name="g-recaptcha-response" id="kbRecaptchaToken" value="">
            @endif

            <div class="mb-3">
                <label for="login" class="form-label">Username / Nomor Identitas</label>
                <div class="kb-f-icon-input">
                    <i class="bi bi-person"></i>
                    <input type="text" class="form-control @error('login') is-invalid @enderror"
                           id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                           autocapitalize="none" spellcheck="false"
                           placeholder="Contoh: budi atau NTZ-MD-2026-0001">
                </div>
            </div>

            <div class="mb-3">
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

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <label class="kb-f-check" for="remember">
                    <input type="checkbox" name="remember" id="remember">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('password.request') }}" class="kb-f-link">Lupa password?</a>
            </div>

            @if($recaptchaEnabled)
                <div id="kbRecaptchaClientError" class="alert alert-danger d-none mb-3" style="font-size: 1rem; border-radius: 12px;"></div>
            @endif

            <button type="submit" id="kbLoginSubmitBtn" class="btn btn-primary w-100 kb-f-btn">
                <i class="bi bi-box-arrow-in-right"></i> Masuk
            </button>

            @if($recaptchaEnabled)
                <div class="text-muted text-center mt-2" style="font-size: 0.8rem; line-height: 1.45;">
                    <i class="bi bi-shield-check text-success me-1"></i>Dilindungi Google reCAPTCHA v3 ·
                    <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="text-muted">Privasi</a> &amp;
                    <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="text-muted">Ketentuan</a> berlaku.
                </div>
            @endif
        </form>

        <div class="kb-f-cta mt-4">
            <div class="kb-f-cta-title"><i class="bi bi-car-front-fill me-1"></i>Belum Punya Akun Mitra Driver?</div>
            <div class="kb-f-cta-text">Daftar menjadi Mitra Driver PT Natyarzaav secara online, lalu pantau hasil seleksinya.</div>
            <div class="d-grid gap-2">
                <a href="{{ route('recruitment.public.create') }}" class="btn btn-outline-primary kb-f-btn-secondary bg-white">
                    <i class="bi bi-pencil-square"></i> Daftar Mitra Driver
                </a>
                <a href="{{ route('recruitment.public.status') }}" class="btn btn-light kb-f-btn-secondary border">
                    <i class="bi bi-search"></i> Cek Status Pendaftaran
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@if($recaptchaEnabled)
<script src="https://www.google.com/recaptcha/api.js?render={{ urlencode($recaptchaSiteKey) }}" async defer></script>
@endif
<script>
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            const label = btn.querySelector('span');
            if (label) {
                label.textContent = isHidden ? 'Tutup' : 'Lihat';
            }
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Lihat password');
        });
    });

    @if($recaptchaEnabled)
    (function () {
        const form = document.getElementById('kbLoginForm');
        const tokenInput = document.getElementById('kbRecaptchaToken');
        const submitBtn = document.getElementById('kbLoginSubmitBtn');
        const errBox = document.getElementById('kbRecaptchaClientError');
        const siteKey = @json($recaptchaSiteKey);
        const defaultBtnHtml = submitBtn ? submitBtn.innerHTML : '';
        let submitting = false;

        const showErr = (msg) => {
            if (errBox) {
                errBox.textContent = msg;
                errBox.classList.remove('d-none');
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = defaultBtnHtml;
            }
            submitting = false;
        };

        form?.addEventListener('submit', (e) => {
            if (submitting) return;
            e.preventDefault();

            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            submitting = true;

            if (errBox) errBox.classList.add('d-none');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mohon tunggu...';
            }

            if (typeof window.grecaptcha === 'undefined') {
                showErr('Skrip Google reCAPTCHA belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
                return;
            }

            window.grecaptcha.ready(() => {
                window.grecaptcha.execute(siteKey, { action: 'login' })
                    .then((token) => {
                        if (!token) {
                            showErr('Gagal mendapatkan token verifikasi reCAPTCHA. Silakan coba lagi.');
                            return;
                        }
                        if (tokenInput) tokenInput.value = token;
                        form.submit();
                    })
                    .catch(() => {
                        showErr('Terjadi kesalahan saat memverifikasi reCAPTCHA. Muat ulang halaman lalu coba kembali.');
                    });
            });
        });
    })();
    @endif
</script>
@endpush
