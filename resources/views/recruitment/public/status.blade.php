@extends('layouts.guest')

@section('title', 'Cek Status Lamaran Mitra Driver')
@section('wave_mode', 'status')
@section('card_class', 'kb-auth-friendly')
@section('wrapper_class', 'kb-auth-friendly-wrap')
@section('card_style', 'max-width: 600px;')

@section('wave_hero')
    @include('partials.auth-wave-hero', [
        'mode' => 'status',
        'splash' => false,
        'heroTitle' => 'Cek Status Pendaftaran',
        'heroSubtitle' => 'Masukkan <strong>Kode Lamaran</strong> dan <strong>Nomor HP</strong> yang Anda pakai saat mendaftar.',
    ])
@endsection

@section('content')
    @include('partials.auth-friendly-styles')

    <div class="kb-friendly">
        <form method="GET" action="{{ route('recruitment.public.status') }}" class="row g-3 mb-4 kb-stagger" data-delay="1">
            <div class="col-sm-6">
                <label class="form-label" for="f_code">Kode Lamaran</label>
                <input type="text" id="f_code" name="code" class="form-control" value="{{ $code }}" placeholder="Contoh: REK-2026-0001" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="f_phone">Nomor HP</label>
                <input type="tel" id="f_phone" name="phone" inputmode="numeric" class="form-control" value="{{ $phone }}" placeholder="08xxxxxxxxxx" required>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary w-100 kb-f-btn">
                    <i class="bi bi-search"></i> Cek Status Lamaran
                </button>
            </div>
        </form>

        @if($notFound)
            <div class="alert alert-warning" style="border-radius: 14px;">
                <i class="bi bi-exclamation-circle-fill me-1"></i>
                Data lamaran dengan kode <strong>{{ $code }}</strong> dan nomor HP tersebut tidak ditemukan. Mohon periksa kembali tulisan kode dan nomor HP Anda.
            </div>
        @elseif($application)
            <div class="kb-f-section mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <span class="font-monospace fw-bold fs-5">{{ $application->application_code }}</span>
                    <span class="badge {{ $application->statusBadgeClass() }} px-3 py-2" style="font-size: 0.92rem;">{{ $application->statusLabel() }}</span>
                </div>
                <div class="fw-bold fs-5 text-dark">{{ $application->name }}</div>
                <div class="text-muted" style="font-size: 0.95rem;">SIM: {{ $application->driver_license_type }} ({{ $application->driver_license_number }})</div>
                <div class="text-muted" style="font-size: 0.92rem;">Diajukan: {{ $application->created_at->format('d/m/Y H:i') }} WIB</div>

                @if(in_array($application->status, ['submitted', 'document_review'], true))
                    <div class="alert alert-info mt-3 mb-0" style="border-radius: 12px;">
                        <i class="bi bi-hourglass-split me-1"></i>
                        Berkas pendaftaran Anda sedang diperiksa oleh tim Admin PT. Natyarza Artha Vardhana. Silakan cek kembali secara berkala.
                    </div>
                @elseif($application->status === 'revision_needed')
                    <div class="alert alert-warning mt-3 mb-3" style="border-radius: 12px;">
                        <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Catatan Revisi dari Admin:</strong><br>
                        {{ $application->revision_notes }}
                    </div>
                    <form method="POST" action="{{ route('recruitment.public.resubmit') }}" enctype="multipart/form-data" class="mt-2">
                        @csrf
                        <input type="hidden" name="application_code" value="{{ $application->application_code }}">
                        <input type="hidden" name="phone" value="{{ $application->phone }}">
                        <div class="mb-3">
                            <label class="form-label">Unggah Ulang KTP <span class="kb-opt">(jika diminta)</span></label>
                            <input type="file" name="ktp" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Unggah Ulang SIM <span class="kb-opt">(jika diminta)</span></label>
                            <input type="file" name="sim" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Unggah Ulang KK / Pas Foto <span class="kb-opt">(opsional)</span></label>
                            <input type="file" name="kk" class="form-control mb-2" accept=".jpg,.jpeg,.png,.pdf">
                            <input type="file" name="pas_foto" class="form-control" accept=".jpg,.jpeg,.png">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Unggah Ulang SKCK / Surat Keterangan Sehat <span class="kb-opt">(jika diminta)</span></label>
                            <input type="file" name="skck" class="form-control mb-2" accept=".jpg,.jpeg,.png,.pdf">
                            <input type="file" name="surat_sehat" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <button type="submit" class="btn btn-warning w-100 kb-f-btn">
                            <i class="bi bi-upload"></i> Kirim Berkas Perbaikan
                        </button>
                    </form>
                @elseif($application->status === 'interview_scheduled')
                    <div class="mt-3 p-3 rounded-4 border border-primary" style="background: #eff6ff;">
                        <div class="fw-bold text-primary mb-2" style="font-size: 1.12rem;">
                            <i class="bi bi-calendar-check-fill me-1"></i>Undangan Jadwal Wawancara
                        </div>
                        <p class="mb-3" style="font-size: 0.96rem;">
                            Selamat! Berkas KTP &amp; SIM Anda sudah dinyatakan <strong>Valid</strong>. Anda diundang untuk mengikuti wawancara pada jadwal berikut:
                        </p>
                        <div class="bg-white rounded-3 p-3 border mb-2">
                            <div class="mb-2">
                                <div class="text-muted" style="font-size: 0.85rem;">Hari, Tanggal &amp; Jam</div>
                                <div class="fw-bold text-dark" style="font-size: 1.1rem;">
                                    <i class="bi bi-clock-fill text-primary me-1"></i>{{ $application->formattedInterviewSchedule() }}
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted" style="font-size: 0.85rem;">Lokasi Wawancara</div>
                                <div class="fw-semibold text-dark">
                                    <i class="bi bi-geo-alt-fill text-primary me-1"></i>{{ $application->interview_location ?: 'Kantor PT. Natyarza Artha Vardhana' }}
                                </div>
                            </div>
                            @if($application->interview_pic)
                                <div class="mb-2">
                                    <div class="text-muted" style="font-size: 0.85rem;">Bertemu Dengan (PIC)</div>
                                    <div class="fw-semibold text-dark">{{ $application->interview_pic }}</div>
                                </div>
                            @endif
                            @if($application->interview_notes)
                                <div class="pt-2 mt-2 border-top">
                                    <div class="text-muted" style="font-size: 0.85rem;">Catatan &amp; Yang Harus Dibawa</div>
                                    <div class="text-dark fw-medium">{{ $application->interview_notes }}</div>
                                </div>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size: 0.88rem;">
                            <i class="bi bi-info-circle me-1"></i>Jika berhalangan hadir, silakan hubungi Admin PT. Natyarza Artha Vardhana melalui WhatsApp untuk penjadwalan ulang.
                        </div>
                    </div>
                @elseif($application->status === 'assessment')
                    <div class="alert alert-primary mt-3 mb-0" style="border-radius: 12px;">
                        <i class="bi bi-clipboard2-check-fill me-1"></i>
                        Anda sedang berada pada tahap <strong>Penilaian &amp; Orientasi</strong>. Tim Admin sedang menyelesaikan proses verifikasi dan penilaian Anda.
                    </div>
                @elseif($application->status === 'passed')
                    <div class="alert alert-success mt-3 mb-0" style="border-radius: 12px;">
                        <i class="bi bi-award-fill me-1"></i>
                        Selamat! Anda <strong>Lulus Seleksi</strong>. Silakan datang ke kantor PT Natyarzaav dengan membawa KTP &amp; SIM asli untuk penandatanganan Kontrak Kerja Mitra Driver.
                    </div>
                @elseif($application->status === 'contracted' && $application->contract)
                    <div class="alert alert-info mt-3 mb-0" style="border-radius: 12px;">
                        Kontrak Kerja <strong>{{ $application->contract->contract_number }}</strong> telah dibuat
                        (Status: <strong>{{ $application->contract->statusLabel() }}</strong>).
                        @if($application->contract->certificate)
                            <div class="mt-2">Sertifikat Resmi: <strong>{{ $application->contract->certificate->certificate_number }}</strong>. Silakan masuk (login) untuk mengunduh sertifikat Anda.</div>
                        @endif
                    </div>
                @elseif($application->status === 'rejected')
                    <div class="alert alert-danger mt-3 mb-0" style="border-radius: 12px;">
                        <strong>Alasan Penolakan:</strong> {{ $application->rejection_reason }}
                    </div>
                @endif
            </div>
        @endif

        <div class="d-grid gap-2 mt-4 kb-stagger" data-delay="2">
            <a href="{{ route('recruitment.public.create') }}" data-wave-nav="register" class="btn btn-outline-primary kb-f-btn-secondary">
                <i class="bi bi-pencil-square"></i> Daftar Baru Mitra Driver
            </a>
        </div>

        <div class="kb-f-switch-line kb-stagger" data-delay="2">
            Sudah punya akun?
            <a href="{{ route('login') }}" data-wave-nav="login">Masuk</a>
        </div>
    </div>
@endsection
