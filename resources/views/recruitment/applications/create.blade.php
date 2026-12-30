@extends('layouts.app')

@section('title', 'Input Calon Mitra Driver')
@section('page_title', 'Input Calon Mitra Driver (Kantor)')
@section('page_subtitle', 'Pendaftaran langsung di kantor PT Natyarzaav untuk calon driver baru')

@section('content')
@php $draftDocs = $draftDocs ?? []; @endphp
<div class="kb-card p-4">
    @if(! empty($draftDocs) && $errors->any())
        <div class="alert alert-info py-2 px-3 small mb-3">
            <i class="bi bi-info-circle-fill me-1"></i>
            Berkas yang sudah diunggah sebelumnya tetap <strong>tersimpan sementara</strong>. Anda cukup memperbaiki kolom yang bertanda merah lalu simpan ulang.
        </div>
    @endif

    <form method="POST" action="{{ route('recruitment.applications.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="name" data-name-only class="form-control form-control-sm @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="Nama sesuai KTP (tanpa angka)">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Username Akun <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control form-control-sm @error('username') is-invalid @enderror" value="{{ old('username') }}" required placeholder="misal: ahmad.driver">
                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nomor HP <span class="text-danger">*</span></label>
                <input type="tel" name="phone" inputmode="numeric" maxlength="14" pattern="(08|628)[0-9]{8,12}" data-digits-only="14" data-live-validate="phone" data-live-hint="kbAdminPhoneHint"
                       class="form-control form-control-sm @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx">
                <div id="kbAdminPhoneHint" class="form-text" style="font-size: 0.72rem;">Hanya angka, 10–14 digit (diawali 08 atau 628).</div>
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Email (Opsional)</label>
                <input type="email" name="email" inputmode="email" data-live-validate="email" data-live-hint="kbAdminEmailHint"
                       class="form-control form-control-sm @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="nama@email.com">
                <div id="kbAdminEmailHint" class="form-text" style="font-size: 0.72rem;">Contoh: nama@email.com</div>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis Kelamin</label>
                <select name="gender" class="form-select form-select-sm @error('gender') is-invalid @enderror">
                    <option value="">— Pilih —</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </select>
                @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-medium mb-0">NIK (KTP)</label>
                    <span class="text-muted" id="kbAdminNikCount" style="font-size: 0.72rem;">{{ strlen((string) old('nik')) }}/16 digit</span>
                </div>
                <input type="text" name="nik" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" data-digits-only="16" data-digit-counter="kbAdminNikCount" data-live-validate="nik" data-live-hint="kbAdminNikHint"
                       class="form-control form-control-sm @error('nik') is-invalid @enderror" value="{{ old('nik') }}" placeholder="16 digit angka NIK">
                <div id="kbAdminNikHint" class="form-text" style="font-size: 0.72rem;">Tepat 16 digit angka (opsional).</div>
                @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tempat Lahir</label>
                <input type="text" name="birth_place" data-name-only class="form-control form-control-sm @error('birth_place') is-invalid @enderror" value="{{ old('birth_place') }}" placeholder="Contoh: Bandung">
                @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Tanggal Lahir</label>
                <input type="date" name="birth_date" class="form-control form-control-sm @error('birth_date') is-invalid @enderror" value="{{ old('birth_date') }}">
                @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">Alamat Domisili <span class="text-danger">*</span></label>
                <textarea name="address" class="form-control form-control-sm @error('address') is-invalid @enderror" rows="2" required>{{ old('address') }}</textarea>
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-medium">Jenis SIM <span class="text-danger">*</span></label>
                <select name="driver_license_type" class="form-select form-select-sm @error('driver_license_type') is-invalid @enderror" required>
                    <option value="SIM A Umum" @selected(old('driver_license_type') === 'SIM A Umum')>SIM A Umum</option>
                    <option value="SIM A" @selected(old('driver_license_type') === 'SIM A')>SIM A</option>
                    <option value="SIM B1 Umum" @selected(old('driver_license_type') === 'SIM B1 Umum')>SIM B1 Umum</option>
                    <option value="SIM B1" @selected(old('driver_license_type') === 'SIM B1')>SIM B1</option>
                </select>
                @error('driver_license_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Nomor SIM <span class="text-danger">*</span></label>
                <input type="text" name="driver_license_number" inputmode="numeric" minlength="12" maxlength="16" pattern="[0-9]{12,16}" data-digits-only="16" data-live-validate="sim" data-live-hint="kbAdminSimHint"
                       class="form-control form-control-sm @error('driver_license_number') is-invalid @enderror" value="{{ old('driver_license_number') }}" required placeholder="12–16 digit angka SIM">
                <div id="kbAdminSimHint" class="form-text" style="font-size: 0.72rem;">12–16 digit angka SIM.</div>
                @error('driver_license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">Masa Berlaku SIM <span class="text-danger">*</span></label>
                <input type="date" name="driver_license_expires_at" class="form-control form-control-sm @error('driver_license_expires_at') is-invalid @enderror" value="{{ old('driver_license_expires_at') }}" required>
                @error('driver_license_expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium">Rencana Trayek</label>
                @include('partials.route-selector', ['name' => 'route_preference', 'value' => old('route_preference')])
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">Pengalaman (Tahun)</label>
                <input type="number" name="experience_years" class="form-control form-control-sm @error('experience_years') is-invalid @enderror" min="0" max="60" value="{{ old('experience_years') }}">
                @error('experience_years')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">No. Identitas PT Natyarzaav (Opsional)</label>
                <input type="text" name="identity_number" class="form-control form-control-sm @error('identity_number') is-invalid @enderror" value="{{ old('identity_number') }}" placeholder="Otomatis jika kosong">
                @error('identity_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12"><hr class="my-1"><div class="small fw-semibold">Unggah Berkas Persyaratan</div></div>

            @php
                $docFields = [
                    ['name' => 'ktp', 'label' => 'KTP', 'required' => true, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                    ['name' => 'sim', 'label' => 'SIM', 'required' => true, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                    ['name' => 'kk', 'label' => 'Kartu Keluarga (Opsional)', 'required' => false, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                    ['name' => 'pas_foto', 'label' => 'Pas Foto (Opsional)', 'required' => false, 'accept' => '.jpg,.jpeg,.png'],
                    ['name' => 'skck', 'label' => 'SKCK / Domisili (Opsional)', 'required' => false, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                    ['name' => 'surat_sehat', 'label' => 'Surat Keterangan Sehat (Opsional)', 'required' => false, 'accept' => '.jpg,.jpeg,.png,.pdf'],
                ];
            @endphp

            @foreach($docFields as $df)
                @php $draft = $draftDocs[$df['name']] ?? null; @endphp
                <div class="col-md-4">
                    <label class="form-label small fw-medium">
                        {{ $df['label'] }}
                        @if($df['required']) <span class="text-danger">*</span> @endif
                    </label>
                    <input type="file" name="{{ $df['name'] }}"
                           class="form-control form-control-sm @error($df['name']) is-invalid @enderror"
                           accept="{{ $df['accept'] }}"
                           @if($df['required'] && ! $draft) required @endif>
                    @if($draft)
                        <div class="text-success mt-1" style="font-size: 0.73rem;">
                            <i class="bi bi-check-circle-fill me-1"></i>Tersimpan sementara: <strong>{{ $draft['original_name'] }}</strong> (tidak perlu unggah ulang)
                        </div>
                    @endif
                    @error($df['name'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Lamaran</button>
            <a href="{{ route('recruitment.applications.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
        </div>
    </form>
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
            if (!v) return { state: 'neutral', msg: 'Hanya angka, 10–14 digit (diawali 08 atau 628).' };
            if (!/^(08|628)/.test(v)) return { state: 'invalid', msg: 'Harus diawali 08 atau 628.' };
            if (v.length < 10) return { state: 'invalid', msg: `Minimal 10 digit (saat ini ${v.length} digit).` };
            if (v.length > 14) return { state: 'invalid', msg: 'Maksimal 14 digit angka.' };
            return { state: 'valid', msg: `Nomor HP valid (${v.length} digit).` };
        },
        email: (v) => {
            if (!v) return { state: 'neutral', msg: 'Contoh: nama@email.com' };
            if (/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(v)) return { state: 'valid', msg: 'Format email valid.' };
            return { state: 'invalid', msg: 'Format email belum sesuai (contoh: nama@email.com).' };
        },
        nik: (v) => {
            if (!v) return { state: 'neutral', msg: 'Tepat 16 digit angka (opsional).' };
            if (/^[0-9]{16}$/.test(v)) return { state: 'valid', msg: 'NIK 16 digit valid.' };
            return { state: 'invalid', msg: `Kurang ${16 - v.length} digit lagi (${v.length}/16 digit).` };
        },
        sim: (v) => {
            if (!v) return { state: 'neutral', msg: '12–16 digit angka SIM.' };
            if (/^[0-9]{12,16}$/.test(v)) return { state: 'valid', msg: `Nomor SIM valid (${v.length} digit).` };
            return { state: 'invalid', msg: `Minimal 12 digit angka (saat ini ${v.length}/12–16 digit).` };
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
                    hintEl.className = 'form-text text-success fw-medium';
                    hintEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + res.msg;
                }
            } else if (res.state === 'invalid') {
                input.classList.add('is-invalid');
                if (hintEl) {
                    hintEl.className = 'form-text text-danger';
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

    const firstInvalid = document.querySelector('.is-invalid');
    if (firstInvalid) {
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => firstInvalid.focus({ preventScroll: true }), 250);
    }
});
</script>
@endpush
