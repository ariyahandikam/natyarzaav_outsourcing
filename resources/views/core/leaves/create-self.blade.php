@extends('layouts.app')

@section('title', 'Ajukan Izin / Cuti')
@section('page_title', 'Ajukan Izin / Cuti')
@section('page_subtitle', 'Lengkapi formulir dan wajib unggah bukti pendukung')

@section('content')
<div class="mb-3">
    <a href="{{ route('leaves.mine') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="kb-card p-3 p-sm-4" style="max-width: 680px;">
    <div class="alert {{ $remaining > 0 ? 'alert-info' : 'alert-danger' }} py-2 px-3 small mb-3">
        <i class="bi bi-info-circle-fill me-1"></i>
        Sisa kuota bulan {{ now()->copy()->locale('id')->translatedFormat('F Y') }}: <strong>{{ $remaining }} / {{ $quota }} kali</strong> pengajuan.
    </div>

    <form method="POST" action="{{ route('leaves.mine.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="mb-3">
            <label class="form-label fw-semibold">Jenis Pengajuan <span class="text-danger">*</span></label>
            <div class="row g-2">
                @foreach(\App\Modules\Core\Models\LeaveRequest::TYPE_LABELS as $val => $label)
                    <div class="col-4">
                        <input type="radio" class="btn-check" name="type" id="type_{{ $val }}" value="{{ $val }}"
                               @checked(old('type', 'izin') === $val) required>
                        <label class="btn btn-outline-primary w-100 fw-semibold py-2" for="type_{{ $val }}">
                            @if($val === 'sakit')
                                <i class="bi bi-bandaid me-1"></i>
                            @elseif($val === 'cuti')
                                <i class="bi bi-umbrella me-1"></i>
                            @else
                                <i class="bi bi-calendar2-minus me-1"></i>
                            @endif
                            {{ $label }}
                        </label>
                    </div>
                @endforeach
            </div>
            @error('type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="form-label fw-semibold" for="lvStart">Tanggal Mulai <span class="text-danger">*</span></label>
                <input type="date" id="lvStart" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                       value="{{ old('start_date', now()->toDateString()) }}" required>
                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label fw-semibold" for="lvEnd">Tanggal Selesai <span class="text-danger">*</span></label>
                <input type="date" id="lvEnd" name="end_date" class="form-control @error('end_date') is-invalid @enderror"
                       value="{{ old('end_date', now()->toDateString()) }}" required>
                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <div class="small text-muted">
                    Total durasi: <strong id="lvDaysCount" class="text-dark">1 hari</strong>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold" for="lvReason">Alasan <span class="text-danger">*</span></label>
            <textarea id="lvReason" name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" required
                      placeholder="Jelaskan secara singkat alasan izin / sakit / cuti Anda...">{{ old('reason') }}</textarea>
            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold" id="lvAttachmentLabel" for="lvAttachment">
                Unggah Bukti Pendukung <span class="text-danger">*</span>
            </label>
            <div id="lvDoctorAlert" class="alert alert-warning py-2 px-3 small mb-2 d-none">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Karena <strong>Sakit ≥ 2 hari</strong>, Anda <strong>WAJIB melampirkan Surat Keterangan Dokter</strong> yang jelas.
            </div>
            <input type="file" id="lvAttachment" name="attachment"
                   class="form-control @error('attachment') is-invalid @enderror"
                   accept=".jpg,.jpeg,.png,.pdf" required>
            <div class="form-text">Wajib diisi. Format JPG, PNG, atau PDF (maks. 4 MB).</div>
            @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
            <i class="bi bi-send-fill me-1"></i> Kirim Pengajuan
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const startEl = document.getElementById('lvStart');
    const endEl = document.getElementById('lvEnd');
    const daysEl = document.getElementById('lvDaysCount');
    const doctorAlert = document.getElementById('lvDoctorAlert');
    const attLabel = document.getElementById('lvAttachmentLabel');
    const typeRadios = document.querySelectorAll('input[name="type"]');

    const update = () => {
        const s = startEl.value ? new Date(startEl.value + 'T00:00:00') : null;
        let e = endEl.value ? new Date(endEl.value + 'T00:00:00') : null;
        if (s && (!e || e < s)) {
            endEl.value = startEl.value;
            e = s;
        }
        const days = (s && e) ? Math.floor((e - s) / 86400000) + 1 : 0;
        daysEl.textContent = days > 0 ? `${days} hari` : '—';

        const selectedType = document.querySelector('input[name="type"]:checked')?.value || 'izin';
        const needDoctor = selectedType === 'sakit' && days >= 2;
        doctorAlert.classList.toggle('d-none', !needDoctor);
        attLabel.innerHTML = needDoctor
            ? 'Unggah Surat Keterangan Dokter <span class="text-danger">*</span>'
            : 'Unggah Bukti Pendukung <span class="text-danger">*</span>';
    };

    startEl?.addEventListener('change', update);
    endEl?.addEventListener('change', update);
    typeRadios.forEach((r) => r.addEventListener('change', update));
    update();
});
</script>
@endpush
