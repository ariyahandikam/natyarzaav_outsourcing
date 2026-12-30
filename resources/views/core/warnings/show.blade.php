@extends('layouts.app')

@section('title', 'Detail Surat Peringatan')
@section('page_title', $warning->levelFullLabel())
@section('page_subtitle', 'Nomor Surat: ' . $warning->warning_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="{{ route('warnings.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar SP
    </a>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('warnings.print', $warning) }}" target="_blank" class="btn btn-sm btn-primary">
            <i class="bi bi-printer me-1"></i> Cetak Surat Resmi (A4)
        </a>
        @can('warnings.manage')
            @if($warning->level < 3 && $warning->isCurrentlyActive())
                <a href="{{ route('warnings.create', ['user_id' => $warning->user_id]) }}" class="btn btn-sm btn-outline-warning text-dark">
                    <i class="bi bi-plus-circle me-1"></i> Terbitkan SP Lanjutan
                </a>
            @endif
        @endcan
    </div>
</div>

@if($warning->level === 3 && $warning->isCurrentlyActive())
    <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small">
            <strong><i class="bi bi-exclamation-octagon-fill me-1"></i>Peringatan Terakhir (SP 3 Aktif):</strong>
            Apabila pegawai kembali melanggar, manajemen dapat menindaklanjuti melalui proses Pemutusan Kontrak Kerja.
        </div>
        @if($warning->user?->latestDriverContract && auth()->user()->can('contracts.view'))
            <a href="{{ route('recruitment.contracts.show', $warning->user->latestDriverContract) }}" class="btn btn-sm btn-danger">
                Buka Kontrak Kerja <i class="bi bi-arrow-right ms-1"></i>
            </a>
        @endif
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <div>
                    <div class="mb-1">
                        <span class="badge {{ $warning->levelBadgeClass() }} me-1">{{ $warning->levelLabel() }}</span>
                        <span class="badge {{ $warning->effectiveStatusBadgeClass() }}">{{ $warning->effectiveStatusLabel() }}</span>
                        <span class="badge bg-light text-dark border ms-1">{{ $warning->categoryLabel() }}</span>
                    </div>
                    <h2 class="h5 fw-bold mb-1">{{ $warning->subject }}</h2>
                    <div class="font-monospace small text-muted">{{ $warning->warning_number }}</div>
                </div>
            </div>

            <dl class="row small mb-3">
                <dt class="col-sm-4 text-muted">Pegawai / Mitra</dt>
                <dd class="col-sm-8">
                    <span class="fw-semibold">{{ $warning->user?->name ?? '-' }}</span>
                    @if($warning->user?->isDriver() && auth()->user()->can('drivers.manage'))
                        · <a href="{{ route('drivers.show', $warning->user) }}" class="text-decoration-none">Profil Driver</a>
                    @elseif($warning->user && auth()->user()->can('users.view'))
                        · <a href="{{ route('users.show', $warning->user) }}" class="text-decoration-none">Profil Pengguna</a>
                    @endif
                    <div class="text-muted">{{ $warning->user?->category?->name ?? '-' }} · {{ $warning->user?->identity_number ?? 'Tanpa No. Identitas' }}</div>
                </dd>

                <dt class="col-sm-4 text-muted">Tanggal Kejadian</dt>
                <dd class="col-sm-8">{{ $warning->incident_date?->translatedFormat('d F Y') ?? '—' }}</dd>

                <dt class="col-sm-4 text-muted">Tanggal Terbit</dt>
                <dd class="col-sm-8">{{ $warning->issued_date->translatedFormat('d F Y') }}</dd>

                <dt class="col-sm-4 text-muted">Masa Berlaku Hingga</dt>
                <dd class="col-sm-8 fw-semibold">{{ $warning->valid_until->translatedFormat('d F Y') }}</dd>

                <dt class="col-sm-4 text-muted">Diterbitkan Oleh</dt>
                <dd class="col-sm-8">{{ $warning->issuer?->name ?? '-' }}</dd>
            </dl>

            <div class="mb-3">
                <div class="small fw-semibold text-muted mb-1">Uraian Pelanggaran &amp; Pembinaan</div>
                <div class="p-3 bg-light border rounded small" style="white-space: pre-line; line-height: 1.7;">{{ $warning->description }}</div>
            </div>

            <div class="p-3 border rounded small bg-warning bg-opacity-10 border-warning border-opacity-25">
                <div class="fw-semibold text-dark mb-1">Ketentuan &amp; Konsekuensi {{ $warning->levelLabel() }}</div>
                <div class="text-dark">{{ $warning->consequenceText() }}</div>
            </div>

            @if($warning->isRevoked())
                <div class="alert alert-secondary small mt-3 mb-0">
                    <strong>Surat Peringatan Dicabut</strong> pada {{ $warning->revoked_at?->format('d/m/Y H:i') }} WIB oleh {{ $warning->revoker?->name ?? '-' }}.<br>
                    Alasan: {{ $warning->revoke_reason }}
                </div>
            @endif
        </div>

        @if($otherWarnings->isNotEmpty())
            <div class="kb-card p-4">
                <h3 class="h6 fw-semibold mb-3">Riwayat Surat Peringatan Lainnya — {{ $warning->user?->name }}</h3>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>No. Surat</th>
                                <th>Tingkat</th>
                                <th>Perihal</th>
                                <th>Berlaku s/d</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($otherWarnings as $ow)
                                <tr>
                                    <td class="font-monospace small">{{ $ow->warning_number }}</td>
                                    <td><span class="badge {{ $ow->levelBadgeClass() }}">{{ $ow->levelLabel() }}</span></td>
                                    <td class="small">{{ $ow->subject }}</td>
                                    <td class="small">{{ $ow->valid_until->format('d/m/Y') }}</td>
                                    <td><span class="badge {{ $ow->effectiveStatusBadgeClass() }}">{{ $ow->effectiveStatusLabel() }}</span></td>
                                    <td class="text-end"><a href="{{ route('warnings.show', $ow) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-4 mb-3">
            <h3 class="h6 fw-semibold mb-3">Arsip &amp; Lampiran</h3>

            <div class="mb-3 pb-3 border-bottom small">
                <div class="fw-semibold mb-1">Bukti Pendukung Pelanggaran</div>
                @if($warning->evidence_path)
                    <a href="{{ route('warnings.document', [$warning, 'evidence']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-paperclip me-1"></i> Lihat Bukti ({{ $warning->evidence_original_name }})
                    </a>
                @else
                    <span class="text-muted">Tidak ada lampiran bukti.</span>
                @endif
            </div>

            <div class="small">
                <div class="fw-semibold mb-1">Arsip SP Bertanda Tangan</div>
                @if($warning->signed_document_path)
                    <div class="mb-2">
                        <a href="{{ route('warnings.document', [$warning, 'signed']) }}" target="_blank" class="btn btn-sm btn-success">
                            <i class="bi bi-file-earmark-check me-1"></i> Lihat Scan Bertanda Tangan
                        </a>
                    </div>
                @else
                    <p class="text-muted mb-2">Belum ada arsip scan/foto surat bertanda tangan.</p>
                @endif

                @can('warnings.manage')
                    <form method="POST" action="{{ route('warnings.upload-signed', $warning) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label small text-muted mb-1">{{ $warning->signed_document_path ? 'Perbarui' : 'Unggah' }} Scan / Foto SP Bertanda Tangan</label>
                        <input type="file" name="signed_document" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.pdf" required>
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-upload me-1"></i> Unggah Arsip TTD
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @can('warnings.manage')
            @if(! $warning->isRevoked())
                <div class="kb-card p-4 border-danger border-opacity-25">
                    <h3 class="h6 fw-semibold text-danger mb-2">Cabut Surat Peringatan</h3>
                    <p class="small text-muted mb-2">Gunakan fitur ini jika SP dibatalkan atau dilakukan pemutihan oleh manajemen. Histori tetap tercatat di Audit Log.</p>
                    <form method="POST" action="{{ route('warnings.revoke', $warning) }}" onsubmit="return confirm('Yakin ingin mencabut Surat Peringatan ini?')">
                        @csrf
                        <div class="mb-2">
                            <textarea name="revoke_reason" class="form-control form-control-sm" rows="2" required placeholder="Alasan pencabutan SP..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                            <i class="bi bi-x-circle me-1"></i> Cabut Surat Peringatan
                        </button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
