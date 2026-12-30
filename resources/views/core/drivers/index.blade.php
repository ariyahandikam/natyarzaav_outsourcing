@extends('layouts.app')

@section('title', 'Manajemen Driver')
@section('page_title', 'Manajemen Driver Angkot')
@section('page_subtitle', 'Daftar driver PT Natyarzaav beserta status penugasan lokasi, jadwal kerja, dan verifikasi wajah')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 flex-wrap">
        <input type="text" name="q" class="form-control form-control-sm" style="width: 240px;" value="{{ request('q') }}" placeholder="Cari nama, no. identitas, HP...">
        <select name="status" class="form-select form-select-sm" style="width: 140px;">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <select name="warning_level" class="form-select form-select-sm" style="width: 155px;">
            <option value="">Semua Peringatan</option>
            <option value="none" @selected(request('warning_level') === 'none')>Tanpa SP (Bersih)</option>
            <option value="1" @selected(request('warning_level') === '1')>SP 1 Aktif</option>
            <option value="2" @selected(request('warning_level') === '2')>SP 2 Aktif</option>
            <option value="3" @selected(request('warning_level') === '3')>SP 3 Aktif</option>
        </select>
        <select name="bpjs_filter" class="form-select form-select-sm" style="width: 175px;">
            <option value="">Semua Status BPJS</option>
            <option value="complete" @selected(request('bpjs_filter') === 'complete')>BPJS Lengkap</option>
            <option value="incomplete" @selected(request('bpjs_filter') === 'incomplete')>BPJS Belum Lengkap</option>
            <option value="health_unregistered" @selected(request('bpjs_filter') === 'health_unregistered')>Belum BPJS Kesehatan</option>
            <option value="employment_unregistered" @selected(request('bpjs_filter') === 'employment_unregistered')>Belum BPJS TK / JKK</option>
        </select>
        <select name="equipment_filter" class="form-select form-select-sm" style="width: 175px;">
            <option value="">Semua Kelengkapan</option>
            <option value="complete" @selected(request('equipment_filter') === 'complete')>Kelengkapan Lengkap</option>
            <option value="incomplete" @selected(request('equipment_filter') === 'incomplete')>Kelengkapan Belum Lengkap</option>
            <option value="damaged_lost" @selected(request('equipment_filter') === 'damaged_lost')>Ada Rusak / Hilang</option>
        </select>
        <select name="sort" class="form-select form-select-sm" style="width: 175px;" onchange="this.form.submit()" aria-label="Urutkan driver">
            <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Urutkan: Terbaru</option>
            <option value="oldest" @selected(($sort ?? '') === 'oldest')>Urutkan: Terlama</option>
            <option value="name_asc" @selected(($sort ?? '') === 'name_asc')>Urutkan: Nama (A–Z)</option>
            <option value="name_desc" @selected(($sort ?? '') === 'name_desc')>Urutkan: Nama (Z–A)</option>
            <option value="active_first" @selected(($sort ?? '') === 'active_first')>Urutkan: Aktif Dulu</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
        <a href="{{ route('drivers.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </form>

    <a href="{{ route('drivers.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Driver
    </a>
</div>

<div class="kb-card">
    @if($drivers->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-truck-front"></i>
            <div class="fw-medium text-dark mb-1">Belum ada data driver</div>
            <div class="small">Tambahkan akun driver angkot untuk mulai menugaskan lokasi dan jadwal absensi.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>No. Identitas / HP</th>
                        <th>Lokasi Tugas Aktif</th>
                        <th>Jadwal Kerja Aktif</th>
                        <th>Kontrak &amp; Sertifikat</th>
                        <th>BPJS (Kes &amp; TK)</th>
                        <th>Kelengkapan</th>
                        <th>Peringatan (SP)</th>
                        <th>Wajah</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($drivers as $drv)
                        @php $activeSp = $drv->highestActiveWarning(); @endphp
                        <tr class="{{ $drv->isActive() ? '' : 'table-light opacity-75' }}">
                            <td>
                                <a href="{{ route('drivers.show', $drv) }}" class="fw-semibold text-decoration-none">{{ $drv->name }}</a>
                                <div class="small text-muted">{{ $drv->username }} · {{ $drv->profile?->route_info ?? 'Trayek belum diisi' }}</div>
                            </td>
                            <td class="small">
                                <div class="font-monospace">{{ $drv->identity_number ?? '—' }}</div>
                                <div class="text-muted">{{ $drv->phone ?? '-' }}</div>
                            </td>
                            <td class="small">
                                @if($drv->locationAssignments->isEmpty())
                                    <span class="text-danger">Belum ditugaskan</span>
                                @else
                                    @foreach($drv->locationAssignments as $la)
                                        <span class="badge bg-light text-dark border mb-1">{{ $la->location?->name }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td class="small">
                                {{ $drv->scheduleAssignments->first()?->schedule?->name ?? 'Belum diatur' }}
                            </td>
                            <td class="small">
                                @if($drv->latestDriverContract)
                                    <span class="badge {{ $drv->latestDriverContract->statusBadgeClass() }}">{{ $drv->latestDriverContract->statusLabel() }}</span>
                                    @if($drv->latestDriverContract->certificate)
                                        <div>
                                            <a href="{{ route('recruitment.certificates.show', $drv->latestDriverContract->certificate) }}" class="text-decoration-none">
                                                <i class="bi bi-award text-success"></i> Sertifikat
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">Belum kontrak</span>
                                @endif
                            </td>
                            <td class="small">
                                @php
                                    $hStat = $drv->bpjsHealthStatus();
                                    $eStat = $drv->bpjsEmploymentStatus();
                                @endphp
                                <div class="mb-1">
                                    <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($hStat) }}" title="BPJS Kesehatan: {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($hStat) }}">
                                        Kes: {{ \App\Modules\Core\Models\EmployeeBpjs::statusShortLabel($hStat) }}
                                    </span>
                                </div>
                                <div>
                                    <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($eStat) }}" title="BPJS Ketenagakerjaan (JKK): {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($eStat) }}">
                                        TK/JKK: {{ \App\Modules\Core\Models\EmployeeBpjs::statusShortLabel($eStat) }}
                                    </span>
                                </div>
                            </td>
                            <td class="small">
                                @php
                                    $reqItems = $equipmentItems->where('is_required', true);
                                    $drvEqMap = $drv->equipments->keyBy('equipment_item_id');
                                    $missingNames = [];
                                    $issuedReqCount = 0;
                                    foreach ($reqItems as $ri) {
                                        $eqRec = $drvEqMap->get($ri->id);
                                        if ($eqRec && $eqRec->status === 'issued') {
                                            $issuedReqCount++;
                                        } else {
                                            $missingNames[] = $ri->shortName();
                                        }
                                    }
                                @endphp
                                @if($reqItems->isEmpty())
                                    <span class="text-muted">—</span>
                                @elseif(empty($missingNames))
                                    <span class="badge bg-success">Lengkap ({{ $issuedReqCount }}/{{ $reqItems->count() }})</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                        {{ $issuedReqCount }}/{{ $reqItems->count() }}
                                    </span>
                                    <div class="text-muted" style="font-size: 0.71rem;">Kurang: {{ implode(', ', $missingNames) }}</div>
                                @endif
                            </td>
                            <td class="small">
                                @if($activeSp)
                                    <a href="{{ route('warnings.show', $activeSp) }}" class="badge {{ $activeSp->levelBadgeClass() }} text-decoration-none" title="{{ $activeSp->subject }}">
                                        {{ $activeSp->levelLabel() }}
                                    </a>
                                    <div class="text-muted" style="font-size: 0.72rem;">s/d {{ $activeSp->valid_until->format('d/m/Y') }}</div>
                                @else
                                    <span class="badge bg-light text-muted border fw-normal">Bersih</span>
                                @endif
                            </td>
                            <td>
                                @if($drv->approvedFaceProfile)
                                    <span class="badge bg-success">Terverifikasi</span>
                                @else
                                    <span class="badge bg-secondary">Belum</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $drv->isActive() ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $drv->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('drivers.show', $drv) }}" class="btn btn-outline-primary">Detail</a>
                                    @if($drv->isActive())
                                        <a href="{{ route('drivers.edit', $drv) }}" class="btn btn-outline-secondary">Edit</a>
                                        @can('bpjs.manage')
                                            <a href="{{ route('bpjs.edit', $drv) }}" class="btn btn-outline-success" title="Atur BPJS Kesehatan &amp; Ketenagakerjaan">BPJS</a>
                                        @endcan
                                        @can('warnings.manage')
                                            <a href="{{ route('warnings.create', ['user_id' => $drv->id]) }}" class="btn btn-outline-danger" title="Terbitkan Surat Peringatan (SP 1–3)">SP</a>
                                        @endcan
                                    @else
                                        <button type="button" class="btn btn-outline-secondary" disabled title="Driver nonaktif — aktifkan kembali di halaman Detail">Edit</button>
                                        @can('bpjs.manage')
                                            <button type="button" class="btn btn-outline-secondary" disabled title="Driver nonaktif — aktifkan kembali di halaman Detail">BPJS</button>
                                        @endcan
                                        @can('warnings.manage')
                                            <button type="button" class="btn btn-outline-secondary" disabled title="Driver nonaktif — aktifkan kembali di halaman Detail">SP</button>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $drivers->links() }}</div>
    @endif
</div>
@endsection
