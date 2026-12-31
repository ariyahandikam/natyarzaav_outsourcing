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

            {{-- Input file asli (tetap dipakai saat submit form) --}}
            <input type="file" id="lvAttachment" name="attachment"
                   class="d-none @error('attachment') is-invalid @enderror"
                   accept="image/*,.pdf">
            <input type="hidden" id="lvAttachmentBase64" name="attachment_base64" value="">

            <div class="row g-2 mb-2">
                <div class="col-6">
                    <button type="button" id="btnOpenCameraProof" class="btn btn-outline-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-camera-fill me-1"></i> Ambil Foto
                    </button>
                </div>
                <div class="col-6">
                    <button type="button" id="btnPickFileProof" class="btn btn-outline-secondary w-100 py-2 fw-semibold">
                        <i class="bi bi-folder2-open me-1"></i> Pilih File
                    </button>
                </div>
            </div>

            {{-- Preview bukti terpilih --}}
            <div id="lvProofPreview" class="border rounded-3 p-2 bg-light d-none align-items-center gap-2">
                <img id="lvProofThumb" src="" alt="Preview bukti" class="rounded border d-none" style="width: 58px; height: 58px; object-fit: cover;">
                <span id="lvProofFileIcon" class="rounded bg-danger-subtle text-danger d-none align-items-center justify-content-center" style="width: 58px; height: 58px; font-size: 1.5rem;">
                    <i class="bi bi-file-earmark-pdf-fill"></i>
                </span>
                <div class="flex-grow-1 small" style="min-width: 0;">
                    <div id="lvProofName" class="fw-semibold text-dark text-truncate"></div>
                    <div id="lvProofSize" class="text-muted"></div>
                </div>
                <button type="button" id="btnClearProof" class="btn btn-sm btn-outline-danger" title="Hapus bukti">
                    <i class="bi bi-trash"></i>
                </button>
            </div>

            <div id="lvAttachmentError" class="text-danger small fw-semibold mt-1 d-none">
                <i class="bi bi-exclamation-circle-fill me-1"></i>Bukti pendukung wajib diambil lewat kamera atau dipilih dari file.
            </div>
            <div class="form-text">Wajib diisi. Foto kamera otomatis dikompres agar cepat terunggah (JPG/PNG/PDF, maks. 4 MB).</div>
            @error('attachment')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
            <i class="bi bi-send-fill me-1"></i> Kirim Pengajuan
        </button>
    </form>
</div>

{{-- Modal Kamera Langsung (bekerja langsung di APK WebView & Browser) --}}
<div class="modal fade" id="lvCameraModal" tabindex="-1" aria-labelledby="lvCameraModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header py-2 px-3">
                <h2 class="modal-title h6 fw-bold mb-0" id="lvCameraModalLabel">
                    <i class="bi bi-camera-fill text-primary me-1"></i> Foto Bukti Pendukung
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-2 bg-dark text-center position-relative">
                <video id="lvCamVideo" autoplay playsinline muted class="w-100 rounded" style="max-height: 62vh; object-fit: cover; background: #0f172a;"></video>
                <canvas id="lvCamCanvas" class="d-none"></canvas>
                <div id="lvCamError" class="alert alert-danger small m-2 d-none text-start"></div>
            </div>
            <div class="modal-footer py-2 px-3 justify-content-between">
                <button type="button" id="btnSwitchCam" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-repeat me-1"></i> Ganti Kamera
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="btnSnapProof" class="btn btn-primary fw-semibold px-4" disabled>
                        <i class="bi bi-camera-fill me-1"></i> Jepret Foto
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[action="{{ route('leaves.mine.store') }}"]');
    const startEl = document.getElementById('lvStart');
    const endEl = document.getElementById('lvEnd');
    const daysEl = document.getElementById('lvDaysCount');
    const doctorAlert = document.getElementById('lvDoctorAlert');
    const attLabel = document.getElementById('lvAttachmentLabel');
    const typeRadios = document.querySelectorAll('input[name="type"]');

    const fileInput = document.getElementById('lvAttachment');
    const b64Input = document.getElementById('lvAttachmentBase64');
    const attErr = document.getElementById('lvAttachmentError');
    const previewBox = document.getElementById('lvProofPreview');
    const previewThumb = document.getElementById('lvProofThumb');
    const previewIcon = document.getElementById('lvProofFileIcon');
    const previewName = document.getElementById('lvProofName');
    const previewSize = document.getElementById('lvProofSize');
    const btnOpenCam = document.getElementById('btnOpenCameraProof');
    const btnPickFile = document.getElementById('btnPickFileProof');
    const btnClear = document.getElementById('btnClearProof');

    const camModalEl = document.getElementById('lvCameraModal');
    const camVideo = document.getElementById('lvCamVideo');
    const camCanvas = document.getElementById('lvCamCanvas');
    const camError = document.getElementById('lvCamError');
    const btnSwitchCam = document.getElementById('btnSwitchCam');
    const btnSnapProof = document.getElementById('btnSnapProof');

    let camStream = null;
    let facingMode = 'environment';
    let camModal = null;
    let previewUrl = null;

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

    const formatBytes = (b) => b < 1024 * 1024
        ? `${Math.max(1, Math.round(b / 1024))} KB`
        : `${(b / (1024 * 1024)).toFixed(2)} MB`;

    const showPreview = (file) => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        if (!file) {
            previewBox.classList.add('d-none');
            previewBox.classList.remove('d-flex');
            return;
        }
        attErr.classList.add('d-none');
        previewName.textContent = file.name;
        previewSize.textContent = formatBytes(file.size);
        previewBox.classList.remove('d-none');
        previewBox.classList.add('d-flex');

        if (file.type && file.type.startsWith('image/')) {
            previewUrl = URL.createObjectURL(file);
            previewThumb.src = previewUrl;
            previewThumb.classList.remove('d-none');
            previewIcon.classList.add('d-none');
            previewIcon.classList.remove('d-inline-flex');
        } else {
            previewThumb.classList.add('d-none');
            previewIcon.classList.remove('d-none');
            previewIcon.classList.add('d-inline-flex');
        }
    };

    const stopCam = () => {
        if (camStream) {
            camStream.getTracks().forEach((t) => t.stop());
            camStream = null;
        }
        if (camVideo) camVideo.srcObject = null;
        btnSnapProof.disabled = true;
    };

    const startCam = async () => {
        stopCam();
        camError.classList.add('d-none');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            camError.textContent = 'Kamera tidak didukung di perangkat ini. Gunakan tombol Pilih File.';
            camError.classList.remove('d-none');
            return;
        }
        try {
            camStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facingMode }, width: { ideal: 1280 }, height: { ideal: 960 } },
                audio: false,
            });
            camVideo.srcObject = camStream;
            await camVideo.play();
            btnSnapProof.disabled = false;
        } catch (err) {
            camError.textContent = 'Tidak dapat membuka kamera (' + (err.message || 'izin ditolak') + '). Pastikan izin Kamera aktif atau gunakan tombol Pilih File.';
            camError.classList.remove('d-none');
        }
    };

    btnPickFile?.addEventListener('click', () => fileInput?.click());

    fileInput?.addEventListener('change', () => {
        const f = fileInput.files && fileInput.files[0];
        if (b64Input) b64Input.value = '';
        showPreview(f || null);
    });

    btnClear?.addEventListener('click', () => {
        fileInput.value = '';
        if (b64Input) b64Input.value = '';
        showPreview(null);
    });

    btnOpenCam?.addEventListener('click', () => {
        if (!camModal && window.bootstrap && window.bootstrap.Modal) {
            camModal = new window.bootstrap.Modal(camModalEl);
        }
        camModal?.show();
        startCam();
    });

    btnSwitchCam?.addEventListener('click', () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        startCam();
    });

    btnSnapProof?.addEventListener('click', () => {
        if (!camVideo.videoWidth || !camVideo.videoHeight) return;
        const maxDim = 1280;
        let w = camVideo.videoWidth;
        let h = camVideo.videoHeight;
        if (w > maxDim || h > maxDim) {
            const scale = maxDim / Math.max(w, h);
            w = Math.round(w * scale);
            h = Math.round(h * scale);
        }
        camCanvas.width = w;
        camCanvas.height = h;
        const ctx = camCanvas.getContext('2d');
        ctx.drawImage(camVideo, 0, 0, w, h);

        const dataUrl = camCanvas.toDataURL('image/jpeg', 0.85);
        if (b64Input) b64Input.value = dataUrl;

        camCanvas.toBlob((blob) => {
            if (!blob) return;
            const fileName = 'bukti-izin-' + Date.now() + '.jpg';
            const captured = new File([blob], fileName, { type: 'image/jpeg' });
            try {
                const dt = new DataTransfer();
                dt.items.add(captured);
                fileInput.files = dt.files;
            } catch (e) {
                // Tetap aman lewat hidden input attachment_base64
            }
            showPreview(captured);
            camModal?.hide();
        }, 'image/jpeg', 0.85);
    });

    camModalEl?.addEventListener('hidden.bs.modal', stopCam);

    form?.addEventListener('submit', (e) => {
        const hasFile = fileInput.files && fileInput.files.length > 0;
        const hasB64 = b64Input && b64Input.value.startsWith('data:image/');
        if (!hasFile && !hasB64) {
            e.preventDefault();
            attErr.classList.remove('d-none');
            btnOpenCam?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    startEl?.addEventListener('change', update);
    endEl?.addEventListener('change', update);
    typeRadios.forEach((r) => r.addEventListener('change', update));
    update();
});
</script>
@endpush
