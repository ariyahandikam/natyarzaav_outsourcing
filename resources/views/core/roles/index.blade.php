@extends('layouts.app')

@section('title', 'Hak Akses Role')
@section('page_title', 'Hak Akses Role')
@section('page_subtitle', 'Atur modul yang dapat diakses oleh setiap role di sistem Natyarzaav Outsourcing')

@section('content')
@php
    $totalModules = count($modules);
@endphp

<div class="kb-card p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap gap-2" role="tablist" aria-label="Pilih Role">
            @foreach($roles as $role)
                @php
                    $isCurrent = $activeRole && $activeRole->id === $role->id;
                    $activeCount = $roleActiveCounts[$role->id] ?? 0;
                @endphp
                <a href="{{ route('roles.index', ['role' => $role->name]) }}"
                   class="kb-role-tab {{ $isCurrent ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $isCurrent ? 'true' : 'false' }}">
                    <span class="fw-semibold">{{ $role->name }}</span>
                    <span class="kb-role-tab-meta">
                        @if($role->name === 'Super Admin')
                            Penuh
                        @else
                            {{ $activeCount }}/{{ $totalModules }}
                        @endif
                    </span>
                </a>
            @endforeach
        </div>

        <div class="small text-muted d-flex align-items-center gap-1">
            <i class="bi bi-shield-lock text-primary"></i>
            <span>Pengaturan per modul · {{ $totalModules }} modul operasional</span>
        </div>
    </div>
</div>

@if($activeRole)
    @php
        $states = $roleModuleStates[$activeRole->id] ?? [];
        $activeCount = $roleActiveCounts[$activeRole->id] ?? 0;
        $isSuperAdmin = $activeRole->name === 'Super Admin';
    @endphp

    <div class="kb-card overflow-hidden">
        <div class="p-4 border-bottom bg-light bg-opacity-50 d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h2 class="h5 fw-bold mb-0">{{ $activeRole->name }}</h2>
                    <span class="badge bg-white text-dark border fw-normal">{{ $activeRole->users_count }} akun terhubung</span>
                    @if($isSuperAdmin)
                        <span class="badge bg-dark">Akses Penuh Otomatis</span>
                    @else
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="kbActiveModuleBadge">
                            {{ $activeCount }} dari {{ $totalModules }} modul aktif
                        </span>
                    @endif
                </div>
                @if(! empty($roleDescriptions[$activeRole->name]))
                    <div class="small text-muted mt-1">{{ $roleDescriptions[$activeRole->name] }}</div>
                @endif
            </div>

            @if(! $isSuperAdmin)
                <div class="small text-muted text-md-end">
                    <div>Menu <strong>Hak Akses Role</strong> dikunci khusus untuk Super Admin.</div>
                </div>
            @endif
        </div>

        @if($isSuperAdmin)
            <div class="p-4">
                <div class="alert alert-light border small d-flex align-items-start gap-2 mb-3">
                    <i class="bi bi-shield-check text-success fs-5"></i>
                    <div>
                        <strong>Super Admin</strong> otomatis memiliki akses penuh ke seluruh <strong>{{ $totalModules }} modul operasional</strong> serta modul <strong>Hak Akses Role</strong> sehingga tidak perlu diatur manual dan tidak dapat dinonaktifkan.
                    </div>
                </div>

                <div class="row g-2">
                    @foreach($modules as $module)
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between gap-2 bg-white">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="kb-module-icon-box"><i class="bi {{ $module['icon'] }}"></i></span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-dark text-truncate">{{ $module['name'] }}</div>
                                        <div class="text-muted text-truncate" style="font-size: 0.76rem;">{{ $module['desc'] }}</div>
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Akses Penuh</span>
                            </div>
                        </div>
                    @endforeach
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 d-flex align-items-center justify-content-between gap-2 bg-white">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span class="kb-module-icon-box"><i class="bi bi-shield-lock"></i></span>
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-dark text-truncate">Hak Akses Role</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.76rem;">Mengatur hak akses modul untuk setiap role sistem.</div>
                                </div>
                            </div>
                            <span class="badge bg-dark flex-shrink-0">Khusus Super Admin</span>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('roles.update', $activeRole) }}" id="kbRoleAccessForm">
                @csrf
                @method('PUT')

                <div class="divide-y">
                    @foreach($modules as $key => $module)
                        @php $currentState = $states[$key] ?? ($module['type'] === 'level' ? 'none' : 'off'); @endphp
                        <div class="kb-module-row" data-module-row>
                            <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                                <span class="kb-module-icon-box mt-1"><i class="bi {{ $module['icon'] }}"></i></span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="fw-semibold text-dark">{{ $module['name'] }}</span>
                                        <span class="kb-module-group-pill">{{ $module['group'] }}</span>
                                    </div>
                                    <div class="small text-muted mt-1">{{ $module['desc'] }}</div>
                                </div>
                            </div>

                            <div class="kb-module-control flex-shrink-0">
                                @if($module['type'] === 'level')
                                    <div class="btn-group btn-group-sm kb-seg-group" role="group" aria-label="Tingkat akses {{ $module['name'] }}">
                                        @foreach($module['levels'] as $levelKey => $levelMeta)
                                            @php $inputId = "mod_{$activeRole->id}_{$key}_{$levelKey}"; @endphp
                                            <input type="radio"
                                                   class="btn-check"
                                                   name="modules[{{ $key }}]"
                                                   id="{{ $inputId }}"
                                                   value="{{ $levelKey }}"
                                                   data-module-input="level"
                                                   autocomplete="off"
                                                   @checked($currentState === $levelKey)>
                                            <label class="btn btn-outline-secondary" for="{{ $inputId }}">
                                                {{ $levelMeta['label'] }}
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    @php $switchId = "mod_{$activeRole->id}_{$key}"; @endphp
                                    <input type="hidden" name="modules[{{ $key }}]" value="off">
                                    <div class="form-check form-switch kb-module-switch d-flex align-items-center gap-2 mb-0">
                                        <input class="form-check-input m-0"
                                               type="checkbox"
                                               role="switch"
                                               name="modules[{{ $key }}]"
                                               id="{{ $switchId }}"
                                               value="on"
                                               data-module-input="toggle"
                                               @checked($currentState === 'on')>
                                        <label class="form-check-label small fw-medium kb-switch-label" for="{{ $switchId }}">
                                            {{ $currentState === 'on' ? 'Aktif' : 'Nonaktif' }}
                                        </label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="p-4 border-top bg-light bg-opacity-50 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="small text-muted">
                        Perubahan hak akses modul langsung berlaku pada menu sidebar dan proteksi fitur role <strong>{{ $activeRole->name }}</strong>.
                    </span>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Hak Akses {{ $activeRole->name }}
                    </button>
                </div>
            </form>
        @endif
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('kbRoleAccessForm');
        if (!form) return;

        const badge = document.getElementById('kbActiveModuleBadge');
        const rows = Array.from(form.querySelectorAll('[data-module-row]'));
        const total = rows.length;

        const updateSummary = () => {
            let active = 0;

            rows.forEach((row) => {
                const toggle = row.querySelector('[data-module-input="toggle"]');
                if (toggle) {
                    const isOn = toggle.checked;
                    if (isOn) active++;
                    const label = row.querySelector('.kb-switch-label');
                    if (label) {
                        label.textContent = isOn ? 'Aktif' : 'Nonaktif';
                        label.classList.toggle('text-primary', isOn);
                        label.classList.toggle('text-muted', !isOn);
                    }
                    row.classList.toggle('is-enabled', isOn);
                    return;
                }

                const checkedLevel = row.querySelector('[data-module-input="level"]:checked');
                const isOn = checkedLevel && checkedLevel.value !== 'none';
                if (isOn) active++;
                row.classList.toggle('is-enabled', Boolean(isOn));
            });

            if (badge) {
                badge.textContent = active + ' dari ' + total + ' modul aktif';
            }
        };

        form.addEventListener('change', updateSummary);
        updateSummary();
    })();
</script>
@endpush
