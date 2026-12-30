@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="kb-card p-4 text-center">
            <div class="position-relative d-inline-block mb-3">
                @if($user->profile?->photo_path)
                    <img
                        id="kbProfilePhotoPreview"
                        src="{{ route('users.photo', $user) }}?v={{ $user->profile->updated_at?->timestamp }}"
                        alt="Foto Profil"
                        class="rounded-circle border shadow-sm"
                        style="width: 118px; height: 118px; object-fit: cover;"
                    >
                @else
                    <div
                        id="kbProfilePhotoPlaceholder"
                        class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center border"
                        style="width: 118px; height: 118px; font-size: 2.75rem;"
                    >
                        <i class="bi bi-person"></i>
                    </div>
                    <img
                        id="kbProfilePhotoPreview"
                        src=""
                        alt="Preview Foto Profil"
                        class="rounded-circle border shadow-sm d-none"
                        style="width: 118px; height: 118px; object-fit: cover;"
                    >
                @endif
                <label
                    for="kbProfilePhotoInput"
                    class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 shadow-sm d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px; cursor: pointer;"
                    title="Ganti Foto Profil"
                >
                    <i class="bi bi-camera-fill"></i>
                </label>
            </div>

            <h2 class="h6 fw-bold mb-1">{{ $user->name }}</h2>
            <div class="text-muted small mb-2">{{ $user->username }}</div>
            <span class="badge bg-primary-subtle text-primary">{{ $user->category?->name }}</span>
            <span class="badge bg-secondary-subtle text-secondary">{{ $user->getRoleNames()->implode(', ') }}</span>

            <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="mt-3 pt-3 border-top text-start">
                @csrf
                <input
                    type="file"
                    name="photo"
                    id="kbProfilePhotoInput"
                    class="d-none"
                    accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                    required
                >
                <div class="d-grid gap-2">
                    <label for="kbProfilePhotoInput" class="btn btn-sm btn-outline-secondary mb-0" style="cursor: pointer;">
                        <i class="bi bi-image me-1"></i> {{ $user->profile?->photo_path ? 'Ganti Foto Profil' : 'Unggah Foto Profil' }}
                    </label>
                    <button type="submit" id="kbProfilePhotoSubmit" class="btn btn-sm btn-primary d-none">
                        <i class="bi bi-upload me-1"></i> Simpan Foto Baru
                    </button>
                    <a href="{{ route('password.change') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-key me-1"></i> Ganti Password
                    </a>
                </div>
                <div class="text-muted text-center mt-2" style="font-size: 0.72rem;">
                    Format JPG/PNG. Foto kamera HP otomatis dioptimalkan.
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const input = document.getElementById('kbProfilePhotoInput');
            const preview = document.getElementById('kbProfilePhotoPreview');
            const placeholder = document.getElementById('kbProfilePhotoPlaceholder');
            const submitBtn = document.getElementById('kbProfilePhotoSubmit');

            input?.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                const url = URL.createObjectURL(file);
                if (preview) {
                    preview.src = url;
                    preview.classList.remove('d-none');
                }
                placeholder?.classList.add('d-none');
                submitBtn?.classList.remove('d-none');
            });
        })();
    </script>
    @endpush
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <h3 class="h6 fw-semibold mb-3">Detail Akun</h3>
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Nomor Identitas PT Natyarzaav</dt>
                <dd class="col-sm-8">{{ $user->identity_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Status Akun</dt>
                <dd class="col-sm-8"><span class="badge {{ $user->isActive() ? 'bg-success' : 'bg-danger' }}">{{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}</span></dd>
                <dt class="col-sm-4 text-muted">Nomor SIM</dt>
                <dd class="col-sm-8">{{ $user->profile?->driver_license_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Info Trayek</dt>
                <dd class="col-sm-8">{{ $user->profile?->route_info ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Login Terakhir</dt>
                <dd class="col-sm-8">{{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
            </dl>
        </div>

        @if(! $user->isManagementAccount())
        @php
            $myBpjs = $user->bpjs;
            $myHStat = $user->bpjsHealthStatus();
            $myEStat = $user->bpjsEmploymentStatus();
            $myProgs = is_array($myBpjs?->employment_programs) ? $myBpjs->employment_programs : [];
        @endphp
        <div class="kb-card p-4 mt-3">
            <h3 class="h6 fw-semibold mb-3">Kepesertaan BPJS Saya</h3>
            <div class="row g-3 small">
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">BPJS Kesehatan</span>
                            <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($myHStat) }}">
                                {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($myHStat) }}
                            </span>
                        </div>
                        <div class="text-muted">No. Kartu: <span class="font-monospace text-dark">{{ $myBpjs?->health_number ?? '—' }}</span></div>
                        <div class="text-muted">Kelas: <span class="text-dark">{{ $myBpjs?->health_class ?? '—' }}</span></div>
                        @if($myBpjs?->health_card_path)
                            <div class="mt-2">
                                <a href="{{ route('bpjs.card', [$user, 'health']) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2">
                                    <i class="bi bi-card-image me-1"></i>Lihat Kartu Digital
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">BPJS Ketenagakerjaan (JKK)</span>
                            <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($myEStat) }}">
                                {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($myEStat) }}
                            </span>
                        </div>
                        <div class="text-muted">No. KPJ: <span class="font-monospace text-dark">{{ $myBpjs?->employment_number ?? '—' }}</span></div>
                        <div class="text-muted">Program: <span class="text-dark">{{ !empty($myProgs) ? implode(', ', $myProgs) : '—' }}</span></div>
                        @if($myBpjs?->employment_card_path)
                            <div class="mt-2">
                                <a href="{{ route('bpjs.card', [$user, 'employment']) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                    <i class="bi bi-card-image me-1"></i>Lihat Kartu Digital
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @php $myEqMap = $user->equipments->keyBy('equipment_item_id'); @endphp
        <div class="kb-card p-4 mt-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Kelengkapan Kerja Saya</h3>
                <a href="{{ route('equipment.print', $user) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">
                    <i class="bi bi-printer me-1"></i> Tanda Terima
                </a>
            </div>
            <div class="row g-2 small">
                @foreach($equipmentItems as $item)
                    @php
                        $eq = $myEqMap->get($item->id);
                        $st = $eq?->status ?? 'not_issued';
                    @endphp
                    <div class="col-md-4">
                        <div class="border rounded p-2 px-3 bg-light h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1 gap-1">
                                <span class="fw-semibold">{{ $item->shortName() }}</span>
                                <span class="badge {{ \App\Modules\Core\Models\EmployeeEquipment::statusBadgeClass($st) }}">
                                    {{ \App\Modules\Core\Models\EmployeeEquipment::statusShortLabel($st) }}
                                </span>
                            </div>
                            @if($eq?->item_number)
                                <div class="text-muted font-monospace" style="font-size: 0.74rem;">No: {{ $eq->item_number }}</div>
                            @endif
                            @if($eq?->size)
                                <div class="text-muted" style="font-size: 0.74rem;">Ukuran: {{ $eq->size }} ({{ $eq->quantity }} pcs)</div>
                            @endif
                            @if($eq?->expires_at)
                                <div class="text-muted" style="font-size: 0.74rem;">s/d {{ $eq->expires_at->format('d/m/Y') }}</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
