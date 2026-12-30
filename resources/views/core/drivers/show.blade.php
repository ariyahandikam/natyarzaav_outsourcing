@extends('layouts.app')

@section('title', 'Detail Driver')
@section('page_title', 'Profil Driver: ' . $driver->name)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="kb-card p-4 text-center">
            @if($driver->profile?->photo_path)
                <img src="{{ route('users.photo', $driver) }}?v={{ $driver->profile->updated_at?->timestamp }}" alt="Foto Driver" class="rounded-circle mb-3 border" style="width: 112px; height: 112px; object-fit: cover;">
            @else
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 96px; height: 96px; font-size: 2.5rem;">
                    <i class="bi bi-person-badge"></i>
                </div>
            @endif
            <h2 class="h6 fw-bold mb-1">{{ $driver->name }}</h2>
            <div class="small text-muted mb-2">{{ $driver->username }} · {{ $driver->identity_number ?? 'Tanpa No. Identitas' }}</div>
            <div class="mb-3">
                <span class="badge {{ $driver->isActive() ? 'bg-success' : 'bg-secondary' }}">{{ $driver->isActive() ? 'Aktif' : 'Nonaktif' }}</span>
                @if($driver->faceProfiles->where('status', 'approved')->isNotEmpty())
                    <span class="badge bg-info text-dark">Wajah Disetujui</span>
                @endif
                @if($activeDriverSp = $driver->highestActiveWarning())
                    <a href="{{ route('warnings.show', $activeDriverSp) }}" class="badge {{ $activeDriverSp->levelBadgeClass() }} text-decoration-none">
                        {{ $activeDriverSp->levelLabel() }} Aktif
                    </a>
                @endif
            </div>
            <div class="d-grid gap-2">
                @if($driver->isActive())
                    <a href="{{ route('drivers.edit', $driver) }}" class="btn btn-primary btn-sm">Edit Profil Driver</a>
                    @can('attendance.face.approve')
                        <a href="{{ route('attendance.face.admin.enroll', ['user_id' => $driver->id]) }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-person-bounding-box me-1"></i> Daftarkan Wajah Driver
                        </a>
                    @endcan
                    @can('bpjs.manage')
                        <a href="{{ route('bpjs.edit', $driver) }}" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-heart-pulse me-1"></i> Atur BPJS (Kesehatan &amp; JKK)
                        </a>
                    @endcan
                    @can('equipment.manage')
                        <a href="{{ route('equipment.edit', $driver) }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-bag-check me-1"></i> Atur Kelengkapan Kerja
                        </a>
                    @endcan
                    @can('warnings.manage')
                        <a href="{{ route('warnings.create', ['user_id' => $driver->id]) }}" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-exclamation-triangle me-1"></i> Beri Surat Peringatan (SP)
                        </a>
                    @endcan
                    @can('kasuistis.manage')
                        <a href="{{ route('kasuistis.create', ['user_id' => $driver->id]) }}" class="btn btn-outline-dark btn-sm">
                            <i class="bi bi-car-front me-1"></i> Catat Kasuistis (Kecelakaan)
                        </a>
                    @endcan
                    @can('helpdesk.manage')
                        <a href="{{ route('helpdesk.create', ['user_id' => $driver->id]) }}" class="btn btn-outline-info btn-sm text-dark">
                            <i class="bi bi-headset me-1"></i> Catat Helpdesk Driver
                        </a>
                    @endcan
                    @can('users.reset-password')
                        <form method="POST" action="{{ route('users.reset-password', $driver) }}" onsubmit="return confirm('Terbitkan password sementara baru?')">
                            @csrf
                            <button type="submit" class="btn btn-outline-warning btn-sm w-100">Reset Password Sementara</button>
                        </form>
                    @endcan
                @else
                    <div class="alert alert-secondary small py-2 px-3 mb-1 text-start">
                        <i class="bi bi-pause-circle me-1"></i> Akun driver sedang <strong>Nonaktif</strong>. Aktifkan kembali untuk mengedit profil, BPJS, wajah, atau menerbitkan SP.
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled>Edit Profil Driver</button>
                    @can('bpjs.manage')
                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled><i class="bi bi-heart-pulse me-1"></i> Atur BPJS (Kesehatan &amp; JKK)</button>
                    @endcan
                    @can('warnings.manage')
                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled><i class="bi bi-exclamation-triangle me-1"></i> Beri Surat Peringatan (SP)</button>
                    @endcan
                @endif
                @can('users.toggle-status')
                    <form method="POST" action="{{ route('users.toggle-status', $driver) }}" onsubmit="return confirm('Ubah status aktif driver ini?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm w-100 {{ $driver->isActive() ? 'btn-outline-danger' : 'btn-success' }}">
                            {{ $driver->isActive() ? 'Nonaktifkan Akun' : 'Aktifkan Kembali' }}
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="kb-card p-4 mb-3">
            <h3 class="h6 fw-semibold mb-3">Biodata Driver</h3>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $driver->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $driver->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Nomor SIM</dt>
                <dd class="col-sm-8">{{ $driver->profile?->driver_license_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Info Trayek</dt>
                <dd class="col-sm-8">{{ $driver->profile?->route_info ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Alamat</dt>
                <dd class="col-sm-8">{{ $driver->profile?->address ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Tanggal Bergabung</dt>
                <dd class="col-sm-8">{{ $driver->profile?->joined_at?->format('d/m/Y') ?? '—' }}</dd>
            </dl>
        </div>

        {{-- Kontrak Kerja & Sertifikat Mitra Driver --}}
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Kontrak Kerja &amp; Sertifikat Mitra Driver</h3>
                @can('contracts.manage')
                    <a href="{{ route('recruitment.contracts.create-existing', $driver) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-plus me-1"></i> Buat Kontrak &amp; Sertifikat (Driver Eksisting)
                    </a>
                @endcan
            </div>

            @if($driver->driverContracts->isEmpty())
                <p class="text-muted small mb-0">Driver ini belum memiliki Kontrak Kerja Mitra Driver. Gunakan tombol di kanan atas untuk jalur cepat migrasi driver eksisting.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>No. Kontrak</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Sertifikat</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->driverContracts as $c)
                                <tr>
                                    <td class="font-monospace small">{{ $c->contract_number }}</td>
                                    <td class="small">{{ $c->effective_from->format('d/m/Y') }} s/d {{ $c->effective_until->format('d/m/Y') }}</td>
                                    <td><span class="badge {{ $c->statusBadgeClass() }}">{{ $c->statusLabel() }}</span></td>
                                    <td class="small">
                                        @if($c->certificate)
                                            <a href="{{ route('recruitment.certificates.show', $c->certificate) }}" class="badge {{ $c->certificate->statusBadgeClass() }} text-decoration-none">
                                                <i class="bi bi-award me-1"></i>{{ $c->certificate->certificate_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('recruitment.contracts.show', $c) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Kepesertaan BPJS Kesehatan & Ketenagakerjaan (JKK) --}}
        @can('bpjs.view')
        @php
            $drvBpjs = $driver->bpjs;
            $drvHStat = $driver->bpjsHealthStatus();
            $drvEStat = $driver->bpjsEmploymentStatus();
            $drvProgs = is_array($drvBpjs?->employment_programs) ? $drvBpjs->employment_programs : [];
        @endphp
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">BPJS Kesehatan &amp; Ketenagakerjaan (JKK)</h3>
                @can('bpjs.manage')
                    <a href="{{ route('bpjs.edit', $driver) }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-pencil-square me-1"></i> Perbarui BPJS
                    </a>
                @endcan
            </div>

            <div class="row g-3 small">
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">BPJS Kesehatan</span>
                            <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($drvHStat) }}">
                                {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($drvHStat) }}
                            </span>
                        </div>
                        <div class="text-muted">No. Kartu: <span class="font-monospace text-dark">{{ $drvBpjs?->health_number ?? '—' }}</span></div>
                        <div class="text-muted">Kelas: <span class="text-dark">{{ $drvBpjs?->health_class ?? '—' }}</span> · Aktif: <span class="text-dark">{{ $drvBpjs?->health_active_since?->format('d/m/Y') ?? '—' }}</span></div>
                        @if($drvBpjs?->health_card_path)
                            <div class="mt-2">
                                <a href="{{ route('bpjs.card', [$driver, 'health']) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2">
                                    <i class="bi bi-card-image me-1"></i>Lihat Kartu
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">BPJS Ketenagakerjaan (JKK)</span>
                            <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($drvEStat) }}">
                                {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($drvEStat) }}
                            </span>
                        </div>
                        <div class="text-muted">No. KPJ: <span class="font-monospace text-dark">{{ $drvBpjs?->employment_number ?? '—' }}</span></div>
                        <div class="text-muted">Program: <span class="text-dark">{{ !empty($drvProgs) ? implode(', ', $drvProgs) : '—' }}</span></div>
                        @if($drvBpjs?->employment_card_path)
                            <div class="mt-2">
                                <a href="{{ route('bpjs.card', [$driver, 'employment']) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                    <i class="bi bi-card-image me-1"></i>Lihat Kartu
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endcan

        {{-- Kasuistis (Riwayat Kecelakaan & Status Talangan) --}}
        @can('kasuistis.view')
        @php
            $drvAccidents = $driver->accidentCases;
            $drvOutstandingAdvance = $driver->activeAccidentAdvanceTotal();
        @endphp
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h3 class="h6 fw-semibold mb-0">Kasuistis (Kecelakaan &amp; Talangan)</h3>
                    @if($drvOutstandingAdvance > 0)
                        <div class="small text-danger fw-semibold">
                            Total Sisa Talangan Aktif: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($drvOutstandingAdvance) }}
                        </div>
                    @endif
                </div>
                @can('kasuistis.manage')
                    <a href="{{ route('kasuistis.create', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-plus-lg me-1"></i> Catat Kasus
                    </a>
                @endcan
            </div>

            @if($drvAccidents->isEmpty())
                <p class="text-muted small mb-0">Tidak ada riwayat kecelakaan (Kasuistis bersih).</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle small">
                        <thead>
                            <tr>
                                <th>No. Kasus &amp; Tgl</th>
                                <th>Ringkasan &amp; Nopol</th>
                                <th>Biaya</th>
                                <th>Talangan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($drvAccidents as $acc)
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="font-monospace fw-semibold">{{ $acc->case_number }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $acc->incident_at?->format('d/m/Y') }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $acc->summary }}</div>
                                        @if($acc->vehicle_plate)
                                            <span class="badge bg-dark-subtle text-dark font-monospace">{{ $acc->vehicle_plate }}</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap fw-semibold">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($acc->total_cost) }}</td>
                                    <td>
                                        <span class="badge {{ $acc->advanceBadgeClass() }}">{{ $acc->advanceStatusLabel() }}</span>
                                        @if($acc->remainingAdvance() > 0)
                                            <div class="text-danger fw-semibold" style="font-size: 0.72rem;">Sisa {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($acc->remainingAdvance()) }}</div>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $acc->statusBadgeClass() }}">{{ $acc->statusLabel() }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('kasuistis.show', $acc) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endcan

        {{-- Helpdesk Driver (Riwayat Laporan Permasalahan) --}}
        @can('helpdesk.view')
        @php $drvTickets = $driver->helpdeskTickets; @endphp
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Helpdesk Driver (Laporan Kendala)</h3>
                @can('helpdesk.manage')
                    <a href="{{ route('helpdesk.create', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-lg me-1"></i> Catat Laporan
                    </a>
                @endcan
            </div>

            @if($drvTickets->isEmpty())
                <p class="text-muted small mb-0">Belum ada laporan permasalahan driver pada Helpdesk.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle small">
                        <thead>
                            <tr>
                                <th>No. Tiket &amp; Tgl</th>
                                <th>Kategori &amp; Judul</th>
                                <th>Prioritas</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($drvTickets->take(10) as $t)
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="font-monospace fw-semibold">{{ $t->ticket_number }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $t->created_at?->format('d/m/Y') }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $t->categoryLabel() }}</span>
                                        <div>{{ $t->subject }}</div>
                                    </td>
                                    <td><span class="badge {{ $t->priorityBadgeClass() }}">{{ $t->priorityLabel() }}</span></td>
                                    <td><span class="badge {{ $t->statusBadgeClass() }}">{{ $t->statusLabel() }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('helpdesk.show', $t) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endcan

        {{-- Surat Peringatan (SP 1, SP 2, SP 3) --}}
        @can('warnings.view')
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Surat Peringatan (SP 1–3)</h3>
                @can('warnings.manage')
                    <a href="{{ route('warnings.create', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-plus-lg me-1"></i> Terbitkan SP
                    </a>
                @endcan
            </div>

            @if($driver->warnings->isEmpty())
                <p class="text-muted small mb-0">Tidak ada riwayat Surat Peringatan (Bersih).</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Tingkat &amp; No. Surat</th>
                                <th>Perihal</th>
                                <th>Berlaku s/d</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->warnings as $w)
                                <tr>
                                    <td class="small">
                                        <span class="badge {{ $w->levelBadgeClass() }} me-1">{{ $w->levelLabel() }}</span>
                                        <span class="font-monospace">{{ $w->warning_number }}</span>
                                    </td>
                                    <td class="small">{{ $w->subject }}</td>
                                    <td class="small">{{ $w->valid_until->format('d/m/Y') }}</td>
                                    <td><span class="badge {{ $w->effectiveStatusBadgeClass() }}">{{ $w->effectiveStatusLabel() }}</span></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('warnings.show', $w) }}" class="btn btn-outline-primary">Detail</a>
                                            <a href="{{ route('warnings.print', $w) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak A4"><i class="bi bi-printer"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endcan

        {{-- Kelengkapan Kerja Driver (ID Card, Seragam, KIP, dll.) --}}
        @can('equipment.view')
        @php $drvEqMap = $driver->equipments->keyBy('equipment_item_id'); @endphp
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Kelengkapan Kerja Driver</h3>
                <div class="d-flex gap-2">
                    <a href="{{ route('equipment.print', $driver) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-printer me-1"></i> Tanda Terima A4
                    </a>
                    @can('equipment.manage')
                        <a href="{{ route('equipment.edit', $driver) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-square me-1"></i> Perbarui
                        </a>
                    @endcan
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle small">
                    <thead>
                        <tr>
                            <th>Atribut</th>
                            <th>Status</th>
                            <th>Detail (No. / Ukuran / Qty)</th>
                            <th>Tgl. Terima</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($equipmentItems as $item)
                            @php
                                $eq = $drvEqMap->get($item->id);
                                $st = $eq?->status ?? 'not_issued';
                                $dets = [];
                                if ($eq?->item_number) $dets[] = 'No: '.$eq->item_number;
                                if ($eq?->size) $dets[] = 'Uk. '.$eq->size;
                                if ($eq && $eq->status === 'issued') $dets[] = $eq->quantity.' pcs';
                                if ($eq?->expires_at) $dets[] = 's/d '.$eq->expires_at->format('d/m/Y');
                            @endphp
                            <tr>
                                <td class="fw-medium">{{ $item->name }}</td>
                                <td>
                                    <span class="badge {{ \App\Modules\Core\Models\EmployeeEquipment::statusBadgeClass($st) }}">
                                        {{ \App\Modules\Core\Models\EmployeeEquipment::statusLabel($st) }}
                                    </span>
                                </td>
                                <td class="text-muted">{{ !empty($dets) ? implode(' · ', $dets) : '—' }}</td>
                                <td>{{ $eq?->issued_date?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endcan

        {{-- Riwayat Bimtek & Pembinaan --}}
        @can('training.view')
        @php
            $drvTrainings = $driver->trainingAttendances->sortByDesc(fn ($a) => $a->session?->session_date?->timestamp ?? 0);
            $drvTrTotal = $drvTrainings->count();
            $drvTrPresent = $drvTrainings->where('status', 'present')->count();
            $drvTrPct = $drvTrTotal > 0 ? (int) round(($drvTrPresent / $drvTrTotal) * 100) : null;
        @endphp
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h3 class="h6 fw-semibold mb-0">Bimtek &amp; Pembinaan</h3>
                    @if($drvTrTotal > 0)
                        <div class="small text-muted">
                            Hadir <strong>{{ $drvTrPresent }}</strong> dari <strong>{{ $drvTrTotal }}</strong> kegiatan ({{ $drvTrPct }}%)
                            @if($drvTrPct === 100)
                                <span class="badge bg-success ms-1">Selalu Ikut</span>
                            @endif
                        </div>
                    @endif
                </div>
                <a href="{{ route('trainings.recap') }}" class="btn btn-sm btn-outline-primary">Rekap Bimtek</a>
            </div>

            @if($drvTrainings->isEmpty())
                <p class="text-muted small mb-0">Belum ada riwayat keikutsertaan Bimtek &amp; Pembinaan.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kegiatan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($drvTrainings->take(8) as $att)
                                <tr>
                                    <td class="small">{{ $att->session?->session_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="small fw-medium">{{ $att->session?->title ?? '-' }}</td>
                                    <td><span class="badge {{ $att->statusBadgeClass() }}">{{ $att->statusLabel() }}</span></td>
                                    <td class="text-end">
                                        @if($att->session)
                                            <a href="{{ route('trainings.show', $att->session) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endcan

        {{-- Penugasan Lokasi + Riwayat --}}
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-semibold mb-0">Penugasan Lokasi Absensi &amp; Riwayat</h3>
                <a href="{{ route('attendance.location-assignments.index', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-primary">Kelola Penugasan</a>
            </div>
            @if($driver->locationAssignments->isEmpty())
                <p class="text-muted small mb-0">Belum ada penugasan lokasi untuk driver ini.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Lokasi</th>
                                <th>Berlaku</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->locationAssignments as $la)
                                @php $isCurrent = $la->effective_from->lte(now()) && ($la->effective_until === null || $la->effective_until->gte(now()->startOfDay())); @endphp
                                <tr>
                                    <td>{{ $la->location?->name }} ({{ $la->location?->radius_meters }} m)</td>
                                    <td class="small">{{ $la->effective_from->format('d/m/Y') }} s/d {{ $la->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}</td>
                                    <td><span class="badge {{ $isCurrent ? 'bg-success' : 'bg-secondary' }}">{{ $isCurrent ? 'Aktif' : 'Riwayat' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Penugasan Jadwal + Riwayat --}}
        <div class="kb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-semibold mb-0">Penugasan Jadwal Kerja &amp; Riwayat</h3>
                <a href="{{ route('attendance.schedule-assignments.index', ['user_id' => $driver->id]) }}" class="btn btn-sm btn-outline-primary">Kelola Jadwal</a>
            </div>
            @if($driver->scheduleAssignments->isEmpty())
                <p class="text-muted small mb-0">Belum ada penugasan jadwal kerja.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Jadwal</th>
                                <th>Berlaku</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($driver->scheduleAssignments as $sa)
                                @php $isCurrent = $sa->effective_from->lte(now()) && ($sa->effective_until === null || $sa->effective_until->gte(now()->startOfDay())); @endphp
                                <tr>
                                    <td>{{ $sa->schedule?->name }}</td>
                                    <td class="small">{{ $sa->effective_from->format('d/m/Y') }} s/d {{ $sa->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}</td>
                                    <td><span class="badge {{ $isCurrent ? 'bg-success' : 'bg-secondary' }}">{{ $isCurrent ? 'Aktif' : 'Riwayat' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
