@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h2 class="h6 fw-semibold mb-1">Masuk ke Sistem</h2>
    <p class="text-muted small mb-4">Gunakan username atau nomor identitas PT Natyarzaav Anda.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="login" class="form-label small fw-medium">Username atau Nomor Identitas</label>
            <input type="text" class="form-control @error('login') is-invalid @enderror"
                   id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                   placeholder="Contoh: username atau NTZ-MD-2026-0001">
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label small fw-medium mb-1">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">Lupa password?</a>
            </div>
            <div class="input-group">
                <input type="password" class="form-control @error('password') is-invalid @enderror"
                       id="password" name="password" required autocomplete="current-password"
                       placeholder="Masukkan password Anda">
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password"
                        aria-label="Lihat password" title="Lihat / Sembunyikan Password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Ingat sesi saya</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
        </button>
    </form>

    <hr class="my-4">
    <div class="text-center small d-flex flex-column gap-1">
        <div>
            <span class="text-muted">Calon Driver Angkot?</span>
            <a href="{{ route('recruitment.public.create') }}" class="text-decoration-none fw-semibold ms-1">Daftar Rekrutmen Mitra Driver</a>
            <span class="text-muted mx-1">·</span>
            <a href="{{ route('recruitment.public.status') }}" class="text-decoration-none">Cek Status</a>
        </div>
        <div>
            <span class="text-muted">Pendaftaran kategori lain?</span>
            <a href="{{ route('register.public') }}" class="text-decoration-none fw-medium ms-1">Daftar Mandiri</a>
        </div>
    </div>
@endsection

@push('scripts')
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
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Lihat password');
        });
    });
</script>
@endpush
