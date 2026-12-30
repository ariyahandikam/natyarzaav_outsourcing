@extends('layouts.app')

@section('title', 'Bimtek & Pembinaan Saya')
@section('page_title', 'Bimtek & Pembinaan')
@section('page_subtitle', 'Absen kehadiran kegiatan pembinaan dengan kode/QR dan lihat riwayat keikutsertaan Anda')

@section('content')
<div class="row g-3 mb-4">
    {{-- Form Absen Mandiri dengan Kode 6 Digit --}}
    <div class="col-lg-6">
        <div class="kb-card p-4 h-100">
            <h2 class="h6 fw-bold mb-1">
                <i class="bi bi-qr-code-scan text-primary me-1"></i> Absen Hadir Kegiatan Bimtek
            </h2>
            <p class="small text-muted mb-3">
                Scan <strong>QR Code</strong> di layar Admin/Proyektor menggunakan kamera HP, atau ketik <strong>Kode 6 Digit</strong> secara manual.
            </p>

            {{-- Tombol & Area Kamera Scan QR Langsung --}}
            <div class="d-grid mb-3">
                <button type="button" id="kbStartQrScanBtn" class="btn btn-primary btn-lg fw-semibold">
                    <i class="bi bi-camera-fill me-2"></i> Scan QR dengan Kamera
                </button>
            </div>

            <div id="kbQrScannerWrap" class="d-none mb-3">
                <div class="position-relative rounded-3 overflow-hidden bg-dark mx-auto" style="max-width: 380px; aspect-ratio: 4 / 3;">
                    <video id="kbQrVideo" playsinline muted style="width: 100%; height: 100%; object-fit: cover;"></video>
                    <div
                        class="position-absolute top-50 start-50 translate-middle border border-2 border-warning rounded-3"
                        style="width: 62%; height: 62%; box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.38); pointer-events: none;"
                    ></div>
                </div>
                <div class="d-grid mt-2">
                    <button type="button" id="kbStopQrScanBtn" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Tutup Kamera
                    </button>
                </div>
            </div>

            <div id="kbQrScanStatus" class="small mb-2"></div>

            <div class="text-center small text-muted mb-2">— atau masukkan kode 6 digit manual —</div>

            <form method="POST" action="{{ route('trainings.self-checkin') }}" id="kbTrainingCheckinForm">
                @csrf
                <div class="input-group mb-2">
                    <input
                        type="text"
                        name="checkin_code"
                        id="kbTrainingCodeInput"
                        class="form-control form-control-lg font-monospace text-uppercase fw-bold text-center"
                        style="letter-spacing: 0.2em;"
                        maxlength="12"
                        value="{{ old('checkin_code', $prefillCode) }}"
                        placeholder="XXXXXX"
                        required
                    >
                    <button type="submit" class="btn btn-outline-primary px-4 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Hadir
                    </button>
                </div>
                @if($prefillCode)
                    <div class="small text-success">
                        <i class="bi bi-qr-code me-1"></i>Kode dari QR Code sudah terisi otomatis — klik tombol <strong>Hadir</strong> untuk konfirmasi.
                    </div>
                @endif
            </form>

            @if($openSessions->isNotEmpty())
                <div class="mt-3 pt-3 border-top">
                    <div class="small fw-semibold text-success mb-2">
                        <i class="bi bi-broadcast me-1"></i> Sedang Berlangsung Sekarang:
                    </div>
                    @foreach($openSessions as $os)
                        <div class="small bg-light border rounded p-2 mb-1">
                            <div class="fw-semibold">{{ $os->title }}</div>
                            <div class="text-muted">{{ $os->session_date->translatedFormat('d M Y') }} · {{ $os->location }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Ringkasan Keaktifan Pribadi --}}
    <div class="col-lg-6">
        <div class="kb-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h2 class="h6 fw-bold mb-3">Ringkasan Keikutsertaan Anda</h2>
                <div class="row g-2 text-center mb-3">
                    <div class="col-4">
                        <div class="border rounded p-2 bg-light">
                            <div class="small text-muted">Kegiatan</div>
                            <div class="h4 fw-bold mb-0">{{ $totalSessions }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2 bg-light">
                            <div class="small text-muted">Hadir</div>
                            <div class="h4 fw-bold text-success mb-0">{{ $presentCount }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2 bg-light">
                            <div class="small text-muted">Keaktifan</div>
                            <div class="h4 fw-bold text-primary mb-0">{{ $rate !== null ? $rate.'%' : '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="small text-muted">
                @if($rate === 100)
                    <span class="badge bg-success me-1">Selalu Ikut (100%)</span> Luar biasa! Pertahankan kehadiran penuh Anda pada setiap kegiatan pembinaan.
                @elseif($rate !== null && $rate >= 75)
                    <span class="badge bg-primary me-1">Aktif</span> Kehadiran pembinaan Anda sudah baik.
                @elseif($rate !== null)
                    <span class="badge bg-warning text-dark me-1">Perlu Ditingkatkan</span> Usahakan mengikuti kegiatan pembinaan berikutnya.
                @else
                    Belum ada riwayat kegiatan pembinaan yang tercatat pada akun Anda.
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Riwayat Kegiatan --}}
<div class="kb-card">
    <div class="p-3 border-bottom">
        <h2 class="h6 fw-semibold mb-0">Riwayat &amp; Jadwal Bimtek Saya</h2>
    </div>
    @if($attendances->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-mortarboard"></i>
            <div class="small">Belum ada kegiatan Bimtek &amp; Pembinaan yang tercatat untuk akun Anda.</div>
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($attendances as $att)
                @php $s = $att->session; @endphp
                <div class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                        <div>
                            <div class="fw-semibold">{{ $s?->title ?? '-' }}</div>
                            <div class="small text-muted">
                                {{ $s?->session_date?->translatedFormat('l, d M Y') }} · {{ $s?->timeRangeLabel() }} · {{ $s?->location }}
                            </div>
                        </div>
                        <span class="badge {{ $att->statusBadgeClass() }}">{{ $att->statusLabel() }}</span>
                    </div>
                    @if($att->checked_in_at)
                        <div class="small text-success">
                            <i class="bi bi-check-circle-fill me-1"></i>Tercatat hadir pukul {{ $att->checked_in_at->format('H:i') }} WIB ({{ $att->methodLabel() }})
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
