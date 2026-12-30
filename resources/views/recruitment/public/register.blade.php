@extends('layouts.guest')

@section('title', 'Rekrutmen Mitra Driver PT Natyarzaav')
@section('card_class', 'kb-auth-friendly')
@section('wrapper_class', 'kb-auth-friendly-wrap')
@section('card_style', 'max-width: 760px;')

@section('content')
    @include('partials.auth-friendly-styles')
    @php $draftDocs = $draftDocs ?? []; @endphp

    <div class="kb-friendly">
        <h1 class="kb-f-title">Pendaftaran Mitra Driver</h1>
        <p class="kb-f-subtitle mb-3">
            Isi formulir di bawah ini dengan data yang benar. Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi.
            Setelah lolos seleksi, akun driver dan <strong>Sertifikat Mitra Driver</strong> diterbitkan setelah kontrak ditandatangani di kantor PT Natyarzaav.
        </p>

        <div class="kb-f-steps-info" aria-hidden="true">
            <span><b>1</b> Data Diri</span>
            <span><b>2</b> Data SIM</span>
            <span><b>3</b> Unggah Berkas</span>
        </div>

        @if(! empty($draftDocs) && $errors->any())
            <div class="alert alert-info mb-3" style="font-size: 1rem; border-radius: 12px;">
                <i class="bi bi-info-circle-fill me-1"></i>
                Berkas yang sudah Anda unggah sebelumnya <strong>tetap tersimpan</strong>. Cukup perbaiki kolom yang berwarna merah, lalu kirim ulang.
            </div>
        @endif

        <form method="POST" action="{{ route('recruitment.public.store') }}" enctype="multipart/form-data">
            @csrf

            {{-- ============ 1. DATA DIRI ============ --}}
            <div class="kb-f-section">
                <div class="kb-f-section-head">
                    <span class="kb-f-step">1</span>
                    <div>
                        <h2 class="kb-f-section-title">Data Diri</h2>
                        <p class="kb-f-section-desc">Sesuaikan dengan data di KTP Anda.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="f_name">Nama Lengkap <span class="kb-req">*</span></label>
                        <input type="text" id="f_name" name="name" data-name-only autocomplete="name"
                               class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="Nama sesuai KTP">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_username">Username untuk Login <span class="kb-req">*</span></label>
                        <input type="text" id="f_username" name="username" autocapitalize="none" spellcheck="false" autocomplete="username"
                               class="form-control @error('username') is-invalid @enderror" value="{{ old('username') }}" required placeholder="Contoh: ahmad.driver">
                        <div class="form-text text-muted">Huruf/angka, boleh titik. Dipakai untuk masuk ke aplikasi.</div>
                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_phone">Nomor HP / WhatsApp <span class="kb-req">*</span></label>
                        <input type="tel" id="f_phone" name="phone" inputmode="numeric" maxlength="14" pattern="(08|628)[0-9]{8,12}" data-digits-only="14" data-live-validate="phone" data-live-hint="kbPhoneHint" autocomplete="tel"
                               class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx">
                        <div id="kbPhoneHint" class="form-text text-muted">Hanya angka, 10–14 digit (diawali 08).</div>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_email">Email <span class="kb-opt">(boleh dikosongkan)</span></label>
                        <input type="email" id="f_email" name="email" inputmode="email" data-live-validate="email" data-live-hint="kbEmailHint" autocomplete="email" autocapitalize="none"
                               class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="nama@email.com">
                        <div id="kbEmailHint" class="form-text text-muted">Contoh: nama@email.com</div>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_gender">Jenis Kelamin</label>
                        <select id="f_gender" name="gender" class="form-select @error('gender') is-invalid @enderror">
                            <option value="">— Pilih —</option>
                            <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                        </select>
                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" for="f_nik">NIK (Nomor KTP) <span class="kb-opt">(boleh dikosongkan)</span></label>
                            <span class="text-muted fw-semibold" id="kbNikCount" style="font-size: 0.9rem;">{{ strlen((string) old('nik')) }}/16 digit</span>
                        </div>
                        <input type="text" id="f_nik" name="nik" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" data-digits-only="16" data-digit-counter="kbNikCount" data-live-validate="nik" data-live-hint="kbNikHint"
                               class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik') }}" placeholder="16 digit angka NIK">
                        <div id="kbNikHint" class="form-text text-muted">Tepat 16 digit angka sesuai KTP.</div>
                        @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_birth_place">Tempat Lahir</label>
                        <input type="text" id="f_birth_place" name="birth_place" data-name-only class="form-control @error('birth_place') is-invalid @enderror" value="{{ old('birth_place') }}" placeholder="Contoh: Bandung">
                        @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_birth_date">Tanggal Lahir</label>
                        <input type="date" id="f_birth_date" name="birth_date" class="form-control @error('birth_date') is-invalid @enderror" value="{{ old('birth_date') }}">
                        @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_address">Alamat Rumah Lengkap <span class="kb-req">*</span></label>
                        <textarea id="f_address" name="address" class="form-control @error('address') is-invalid @enderror" rows="3" required placeholder="Nama jalan, RT/RW, kelurahan, kecamatan, kota">{{ old('address') }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- ============ 2. DATA SIM & PENGALAMAN ============ --}}
            <div class="kb-f-section">
                <div class="kb-f-section-head">
                    <span class="kb-f-step">2</span>
                    <div>
                        <h2 class="kb-f-section-title">Data SIM &amp; Pengalaman</h2>
                        <p class="kb-f-section-desc">Lihat keterangan pada kartu SIM Anda.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="f_sim_type">Jenis SIM <span class="kb-req">*</span></label>
                        <select id="f_sim_type" name="driver_license_type" class="form-select @error('driver_license_type') is-invalid @enderror" required>
                            <option value="SIM A Umum" @selected(old('driver_license_type') === 'SIM A Umum')>SIM A Umum</option>
                            <option value="SIM A" @selected(old('driver_license_type') === 'SIM A')>SIM A</option>
                            <option value="SIM B1 Umum" @selected(old('driver_license_type') === 'SIM B1 Umum')>SIM B1 Umum</option>
                            <option value="SIM B1" @selected(old('driver_license_type') === 'SIM B1')>SIM B1</option>
                        </select>
                        @error('driver_license_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_sim_no">Nomor SIM <span class="kb-req">*</span></label>
                        <input type="text" id="f_sim_no" name="driver_license_number" inputmode="numeric" minlength="12" maxlength="16" pattern="[0-9]{12,16}" data-digits-only="16" data-live-validate="sim" data-live-hint="kbSimHint"
                               class="form-control @error('driver_license_number') is-invalid @enderror" value="{{ old('driver_license_number') }}" required placeholder="12–16 digit angka">
                        <div id="kbSimHint" class="form-text text-muted">12–16 digit angka sesuai kartu SIM.</div>
                        @error('driver_license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_sim_exp">SIM Berlaku Sampai <span class="kb-req">*</span></label>
                        <input type="date" id="f_sim_exp" name="driver_license_expires_at" class="form-control @error('driver_license_expires_at') is-invalid @enderror" value="{{ old('driver_license_expires_at') }}" required>
                        @error('driver_license_expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_exp">Pengalaman Menyetir <span class="kb-opt">(tahun)</span></label>
                        <input type="number" id="f_exp" name="experience_years" inputmode="numeric" class="form-control @error('experience_years') is-invalid @enderror" min="0" max="60" value="{{ old('experience_years') }}" placeholder="Contoh: 5">
                        @error('experience_years')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Rencana Trayek <span class="kb-opt">(boleh pilih lebih dari satu)</span></label>
                        @include('partials.route-selector', ['name' => 'route_preference', 'value' => old('route_preference')])
                    </div>
                </div>
            </div>

            {{-- ============ 3. UNGGAH BERKAS ============ --}}
            <div class="kb-f-section">
                <div class="kb-f-section-head">
                    <span class="kb-f-step">3</span>
                    <div>
                        <h2 class="kb-f-section-title">Unggah Berkas</h2>
                        <p class="kb-f-section-desc">Ketuk kotak untuk memotret atau memilih foto. Maks. 4 MB per berkas.</p>
                    </div>
                </div>

                @php
                    $docFields = [
                        ['name' => 'ktp', 'label' => 'Foto KTP', 'icon' => 'bi-person-vcard', 'required' => true, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                        ['name' => 'sim', 'label' => 'Foto SIM', 'icon' => 'bi-credit-card-2-front', 'required' => true, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                        ['name' => 'kk', 'label' => 'Foto Kartu Keluarga (KK)', 'icon' => 'bi-people', 'required' => false, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                        ['name' => 'pas_foto', 'label' => 'Pas Foto Terbaru', 'icon' => 'bi-person-square', 'required' => false, 'accept' => '.jpg,.jpeg,.png'],
                        ['name' => 'skck', 'label' => 'SKCK / Surat Domisili', 'icon' => 'bi-file-earmark-text', 'required' => false, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                        ['name' => 'surat_sehat', 'label' => 'Surat Keterangan Sehat', 'icon' => 'bi-heart-pulse', 'required' => false, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                    ];
                @endphp

                <div class="row g-3">
                    @foreach($docFields as $df)
                        @php
                            $draft = $draftDocs[$df['name']] ?? null;
                            $hasErr = $errors->has($df['name']);
                            $defaultHint = $df['required'] ? 'Wajib · Ketuk untuk memilih foto' : 'Tidak wajib · Ketuk untuk memilih foto';
                        @endphp
                        <div class="col-md-6">
                            <label class="kb-f-upload {{ $draft ? 'is-filled' : '' }} {{ $hasErr ? 'is-error' : '' }}" data-upload-tile data-default-hint="{{ $defaultHint }}">
                                <input type="file" name="{{ $df['name'] }}"
                                       class="@error($df['name']) is-invalid @enderror"
                                       accept="{{ $df['accept'] }}"
                                       aria-label="{{ $df['label'] }}"
                                       @if($df['required'] && ! $draft) required @endif>
                                <span class="kb-f-upload-icon"><i class="bi {{ $draft ? 'bi-check-lg' : $df['icon'] }}" data-default-icon="{{ $df['icon'] }}"></i></span>
                                <span class="kb-f-upload-text">
                                    <span class="kb-f-upload-title">
                                        {{ $df['label'] }}
                                        @if($df['required']) <span class="kb-req text-danger">*</span> @endif
                                    </span>
                                    <span class="kb-f-upload-hint" data-upload-hint>
                                        @if($draft)
                                            Tersimpan: {{ $draft['original_name'] }}
                                        @else
                                            {{ $defaultHint }}
                                        @endif
                                    </span>
                                </span>
                            </label>
                            @if($draft)
                                <div class="form-text text-success">Sudah tersimpan, tidak perlu unggah ulang (ketuk hanya jika ingin mengganti).</div>
                            @endif
                            @error($df['name'])<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 kb-f-btn mt-1">
                <i class="bi bi-send-fill"></i> Kirim Pendaftaran
            </button>
            <p class="text-center text-muted mt-2 mb-0" style="font-size: 0.92rem;">
                Setelah dikirim, Anda bisa memantau hasilnya di menu <strong>Cek Status Pendaftaran</strong>.
            </p>
        </form>

        <div class="d-grid gap-2 mt-4">
            <a href="{{ route('recruitment.public.status') }}" class="btn btn-light border kb-f-btn-secondary">
                <i class="bi bi-search"></i> Cek Status Pendaftaran
            </a>
            <a href="{{ route('login') }}" class="btn btn-link kb-f-link">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Halaman Masuk
            </a>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-name-only]').forEach((input) => {
        const cleanName = () => {
            const cleaned = (input.value || '').replace(/[^\p{L}\s]+/gu, '');
            if (input.value !== cleaned) input.value = cleaned;
        };
        input.addEventListener('input', cleanName);
        input.addEventListener('paste', () => setTimeout(cleanName, 0));
    });

    document.querySelectorAll('[data-digits-only]').forEach((input) => {
        const maxLen = parseInt(input.dataset.digitsOnly || '0', 10);
        const counterId = input.dataset.digitCounter;
        const counterEl = counterId ? document.getElementById(counterId) : null;

        const clean = () => {
            let digits = (input.value || '').replace(/\D+/g, '');
            if (maxLen > 0) digits = digits.slice(0, maxLen);
            if (input.value !== digits) input.value = digits;
            if (counterEl && maxLen > 0) {
                counterEl.textContent = `${digits.length}/${maxLen} digit`;
                counterEl.classList.toggle('text-success', digits.length === maxLen);
                counterEl.classList.toggle('text-muted', digits.length !== maxLen);
            }
        };

        input.addEventListener('input', clean);
        input.addEventListener('paste', () => setTimeout(clean, 0));
        clean();
    });

    const validators = {
        phone: (v) => {
            if (!v) return { state: 'neutral', msg: 'Hanya angka, 10–14 digit (diawali 08).' };
            if (!/^(08|628)/.test(v)) return { state: 'invalid', msg: 'Harus diawali 08 atau 628.' };
            if (v.length < 10) return { state: 'invalid', msg: `Minimal 10 digit (saat ini ${v.length} digit).` };
            if (v.length > 14) return { state: 'invalid', msg: 'Maksimal 14 digit angka.' };
            return { state: 'valid', msg: `Nomor HP sudah benar (${v.length} digit).` };
        },
        email: (v) => {
            if (!v) return { state: 'neutral', msg: 'Contoh: nama@email.com' };
            if (/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(v)) return { state: 'valid', msg: 'Format email sudah benar.' };
            return { state: 'invalid', msg: 'Format email belum benar (contoh: nama@email.com).' };
        },
        nik: (v) => {
            if (!v) return { state: 'neutral', msg: 'Tepat 16 digit angka sesuai KTP.' };
            if (/^[0-9]{16}$/.test(v)) return { state: 'valid', msg: 'NIK 16 digit sudah benar.' };
            return { state: 'invalid', msg: `Kurang ${16 - v.length} digit lagi (${v.length}/16 digit).` };
        },
        sim: (v) => {
            if (!v) return { state: 'neutral', msg: '12–16 digit angka sesuai kartu SIM.' };
            if (/^[0-9]{12,16}$/.test(v)) return { state: 'valid', msg: `Nomor SIM sudah benar (${v.length} digit).` };
            return { state: 'invalid', msg: `Minimal 12 digit angka (saat ini ${v.length} digit).` };
        },
    };

    document.querySelectorAll('[data-live-validate]').forEach((input) => {
        const type = input.dataset.liveValidate;
        const hintEl = input.dataset.liveHint ? document.getElementById(input.dataset.liveHint) : null;
        const fn = validators[type];
        if (!fn) return;

        const runCheck = () => {
            const res = fn((input.value || '').trim());
            input.classList.remove('is-valid', 'is-invalid');
            if (res.state === 'valid') {
                input.classList.add('is-valid');
                if (hintEl) {
                    hintEl.className = 'form-text text-success fw-semibold';
                    hintEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + res.msg;
                }
            } else if (res.state === 'invalid') {
                input.classList.add('is-invalid');
                if (hintEl) {
                    hintEl.className = 'form-text text-danger fw-semibold';
                    hintEl.innerHTML = '<i class="bi bi-exclamation-circle-fill me-1"></i>' + res.msg;
                }
            } else if (hintEl) {
                hintEl.className = 'form-text text-muted';
                hintEl.textContent = res.msg;
            }
        };

        input.addEventListener('input', runCheck);
        input.addEventListener('blur', runCheck);
        if (input.value && !input.classList.contains('is-invalid')) {
            runCheck();
        }
    });

    // Kotak unggah: tampilkan nama berkas yang dipilih
    document.querySelectorAll('[data-upload-tile]').forEach((tile) => {
        const input = tile.querySelector('input[type="file"]');
        const hint = tile.querySelector('[data-upload-hint]');
        const icon = tile.querySelector('.kb-f-upload-icon i');
        const wasFilled = tile.classList.contains('is-filled');
        const initialHint = hint ? hint.textContent.trim() : '';

        input?.addEventListener('change', () => {
            const file = input.files && input.files[0];
            tile.classList.remove('is-error');
            if (file) {
                tile.classList.add('is-filled');
                if (hint) hint.textContent = 'Dipilih: ' + file.name;
                if (icon) icon.className = 'bi bi-check-lg';
            } else {
                tile.classList.toggle('is-filled', wasFilled);
                if (hint) hint.textContent = initialHint || tile.dataset.defaultHint || '';
                if (icon) icon.className = 'bi ' + (wasFilled ? 'bi-check-lg' : (icon.dataset.defaultIcon || 'bi-upload'));
            }
        });
    });

    const firstInvalid = document.querySelector('.is-invalid, .kb-f-upload.is-error');
    if (firstInvalid) {
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof firstInvalid.focus === 'function' && firstInvalid.tagName !== 'LABEL') {
            setTimeout(() => firstInvalid.focus({ preventScroll: true }), 250);
        }
    }
});
</script>
@endpush
