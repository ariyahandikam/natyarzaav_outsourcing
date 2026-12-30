@extends('layouts.app')

@section('title', 'Detail Bimtek & Absensi')
@section('page_title', $training->title)
@section('page_subtitle', $training->code . ' · ' . $training->session_date->translatedFormat('l, d F Y') . ' · ' . $training->timeRangeLabel())

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="{{ route('trainings.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kegiatan
    </a>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('trainings.print', $training) }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-printer me-1"></i> Cetak Daftar Hadir (A4)
        </a>
        @can('training.manage')
            @if($training->status === 'scheduled')
                <form method="POST" action="{{ route('trainings.update-status', $training) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="ongoing">
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-play-circle me-1"></i> Buka Absensi (QR &amp; Kode)
                    </button>
                </form>
            @elseif($training->status === 'ongoing')
                <form method="POST" action="{{ route('trainings.update-status', $training) }}" onsubmit="return confirm('Tandai kegiatan Selesai? Peserta yang belum absen akan otomatis dicatat Tidak Hadir.')">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <input type="hidden" name="mark_unmarked_absent" value="1">
                    <button type="submit" class="btn btn-sm btn-dark">
                        <i class="bi bi-check2-circle me-1"></i> Tandai Selesai &amp; Tutup Absensi
                    </button>
                </form>
            @elseif($training->status === 'completed')
                <form method="POST" action="{{ route('trainings.update-status', $training) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="ongoing">
                    <button type="submit" class="btn btn-sm btn-outline-success">Buka Kembali Absensi</button>
                </form>
            @endif
        @endcan
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="kb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 pb-2 border-bottom">
                <div>
                    <span class="badge {{ $training->statusBadgeClass() }} me-1">{{ $training->statusLabel() }}</span>
                    <span class="badge bg-light text-dark border">{{ $training->categoryLabel() }}</span>
                </div>
                <span class="font-monospace small text-muted">{{ $training->code }}</span>
            </div>

            <dl class="row small mb-2">
                <dt class="col-sm-3 text-muted">Lokasi</dt>
                <dd class="col-sm-9">{{ $training->location }}</dd>
                <dt class="col-sm-3 text-muted">Narasumber</dt>
                <dd class="col-sm-9">{{ $training->instructor ?: '—' }}</dd>
                @if($training->description)
                    <dt class="col-sm-3 text-muted">Materi / Catatan</dt>
                    <dd class="col-sm-9" style="white-space: pre-line;">{{ $training->description }}</dd>
                @endif
            </dl>

            <div class="row g-2 pt-2 border-top text-center">
                <div class="col-3">
                    <div class="small text-muted">Peserta</div>
                    <div class="h5 fw-bold mb-0">{{ $stats['total'] }}</div>
                </div>
                <div class="col-3">
                    <div class="small text-muted">Hadir</div>
                    <div class="h5 fw-bold text-success mb-0" id="kbTrainingPresentStat">{{ $stats['present'] }}</div>
                </div>
                <div class="col-3">
                    <div class="small text-muted">Izin</div>
                    <div class="h5 fw-bold text-warning-emphasis mb-0">{{ $stats['excused'] }}</div>
                </div>
                <div class="col-3">
                    <div class="small text-muted">Tidak Hadir</div>
                    <div class="h5 fw-bold text-danger mb-0">{{ $stats['absent'] }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Panel QR & Kode Dinamis (Berubah Tiap 60 Detik) --}}
    <div class="col-lg-4">
        <div class="kb-card p-4 h-100 text-center d-flex flex-column justify-content-center">
            <div class="small text-uppercase fw-semibold text-muted mb-1">
                Absen Mandiri Driver (QR Dinamis)
            </div>
            @if($training->isCheckinOpen())
                <div class="d-inline-block p-2 bg-white border rounded mx-auto my-2" id="kbTrainingQrBox">
                    {!! $checkinQrSvg !!}
                </div>
                <div class="small text-muted">Kode Dinamis 6 Digit:</div>
                <div class="h3 fw-bold font-monospace text-primary mb-1" id="kbTrainingCodeText" style="letter-spacing: 0.18em;">{{ $currentDynamicCode }}</div>

                <div class="mx-auto w-100 mt-1 mb-2" style="max-width: 230px;">
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-success" id="kbTrainingTimerBar" style="width: {{ (int) round(($secondsRemaining / 60) * 100) }}%; transition: width 0.8s linear;"></div>
                    </div>
                    <div class="small text-muted mt-1" id="kbTrainingTimerText">
                        Berganti otomatis dalam <strong>{{ $secondsRemaining }}</strong> detik
                    </div>
                </div>

                <div class="d-grid gap-1 mt-1">
                    <button type="button" class="btn btn-sm btn-outline-dark" id="kbOpenProjectorBtn">
                        <i class="bi bi-arrows-fullscreen me-1"></i> Mode Layar Penuh (Proyektor)
                    </button>
                </div>
                <div class="text-muted mt-2" style="font-size: 0.72rem;">
                    Anti titip absen: foto QR/kode otomatis kedaluwarsa setelah berganti.
                </div>
            @else
                <div class="py-3 text-muted small">
                    <i class="bi bi-qr-code fs-1 d-block mb-2 opacity-50"></i>
                    <div>Status saat ini: <strong>{{ $training->statusLabel() }}</strong>.</div>
                    @if($training->status === 'scheduled')
                        <div class="mt-1">Klik <strong>Buka Absensi (QR &amp; Kode)</strong> di atas saat acara dimulai agar driver dapat absen dari HP.</div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Tabel Absensi Peserta 1 Layar --}}
<div class="kb-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 fw-semibold mb-0">Daftar Hadir Peserta ({{ $stats['total'] }})</h2>
            <div class="small text-muted">Admin dapat mengubah status kehadiran secara langsung atau klik Tandai Semua Hadir.</div>
        </div>
        @can('training.manage')
            <div class="d-flex gap-2 flex-wrap">
                @if($stats['total'] > 0)
                    <form method="POST" action="{{ route('trainings.mark-all-present', $training) }}" onsubmit="return confirm('Tandai seluruh peserta pada kegiatan ini sebagai Hadir?')">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-check-all me-1"></i> Tandai Semua Hadir
                        </button>
                    </form>
                @endif
                @if($availableUsers->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#kbAddParticipantForm">
                        <i class="bi bi-person-plus me-1"></i> Tambah Peserta
                    </button>
                @endif
            </div>
        @endcan
    </div>

    @can('training.manage')
        @if($availableUsers->isNotEmpty())
            <div class="collapse border-bottom bg-light p-3" id="kbAddParticipantForm">
                <form method="POST" action="{{ route('trainings.add-participants', $training) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold mb-1">Pilih Peserta Tambahan (tahan Ctrl untuk pilih lebih dari 1)</label>
                        <input type="search" id="kbAddParticipantSearch" class="form-control form-control-sm mb-2" placeholder="Cari nama atau no. identitas peserta tambahan...">
                        <select name="user_ids[]" id="kbAddParticipantSelect" class="form-select form-select-sm" multiple size="4" required>
                            @foreach($availableUsers as $au)
                                <option value="{{ $au->id }}" data-search="{{ mb_strtolower(($au->name ?? '').' '.($au->username ?? '').' '.($au->identity_number ?? '').' '.($au->phone ?? '')) }}">{{ $au->name }} ({{ $au->category?->name ?? '-' }}{{ $au->identity_number ? ' · '.$au->identity_number : '' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Tambahkan ke Daftar</button>
                    </div>
                </form>
            </div>
        @endif
    @endcan

    @if($training->attendances->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-people"></i>
            <div>Belum ada peserta terdaftar pada kegiatan ini.</div>
        </div>
    @else
        <form method="POST" action="{{ route('trainings.save-attendance', $training) }}" id="kbAttendanceForm">
            @csrf

            {{-- Search & Filter Instan Daftar Hadir --}}
            <div class="p-3 border-bottom bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <div class="input-group input-group-sm" style="max-width: 310px;">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input
                            type="search"
                            id="kbAttendanceSearch"
                            class="form-control border-start-0"
                            placeholder="Cari nama, no. identitas, atau HP..."
                            autocomplete="off"
                        >
                    </div>
                    <select id="kbAttendanceStatusFilter" class="form-select form-select-sm" style="width: 165px;">
                        <option value="">Semua Status</option>
                        @foreach(\App\Modules\Core\Models\TrainingAttendance::STATUSES as $sKey => $sLabel)
                            <option value="{{ $sKey }}">{{ $sLabel }}</option>
                        @endforeach
                    </select>
                    <span class="small text-muted" id="kbAttendanceMatchInfo">
                        Menampilkan <strong>{{ $stats['total'] }}</strong> dari {{ $stats['total'] }} peserta
                    </span>
                </div>

                @can('training.manage')
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Absensi
                    </button>
                @endcan
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Peserta</th>
                            <th>Status Kehadiran</th>
                            <th>Jam &amp; Metode</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody id="kbAttendanceTableBody">
                        @foreach($training->attendances as $idx => $att)
                            @php
                                $rowSearch = mb_strtolower(trim(
                                    ($att->user?->name ?? '').' '.
                                    ($att->user?->username ?? '').' '.
                                    ($att->user?->identity_number ?? '').' '.
                                    ($att->user?->phone ?? '').' '.
                                    ($att->user?->category?->name ?? '')
                                ));
                            @endphp
                            <tr class="kb-att-row" data-search="{{ $rowSearch }}" data-status="{{ $att->status }}">
                                <td class="small text-muted">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-semibold small">{{ $att->user?->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $att->user?->category?->name ?? '-' }}
                                        @if($att->user?->identity_number) · <span class="font-monospace">{{ $att->user->identity_number }}</span> @endif
                                        @if($att->user?->phone) · {{ $att->user->phone }} @endif
                                    </div>
                                </td>
                                <td style="min-width: 170px;">
                                    @can('training.manage')
                                        <select name="attendance[{{ $att->id }}][status]" class="form-select form-select-sm kb-att-status-select">
                                            @foreach(\App\Modules\Core\Models\TrainingAttendance::STATUSES as $sKey => $sLabel)
                                                <option value="{{ $sKey }}" @selected($att->status === $sKey)>{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <span class="badge {{ $att->statusBadgeClass() }}">{{ $att->statusLabel() }}</span>
                                    @endcan
                                </td>
                                <td class="small">
                                    @if($att->checked_in_at)
                                        <div class="fw-medium">{{ $att->checked_in_at->format('H:i') }} WIB</div>
                                        <div class="text-muted" style="font-size: 0.73rem;">{{ $att->methodLabel() }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td style="min-width: 180px;">
                                    @can('training.manage')
                                        <input type="text" name="attendance[{{ $att->id }}][notes]" class="form-control form-control-sm" value="{{ $att->notes }}" placeholder="Catatan (opsional)" maxlength="255">
                                    @else
                                        <span class="small text-muted">{{ $att->notes ?? '—' }}</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                        <tr id="kbAttendanceEmptyRow" class="d-none">
                            <td colspan="5" class="text-center text-muted small py-4">
                                Tidak ada peserta yang cocok dengan pencarian atau filter status.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @can('training.manage')
                <div class="p-3 border-top bg-light d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Absensi
                    </button>
                </div>
            @endcan
        </form>
    @endif
</div>

@if($training->isCheckinOpen())
    {{-- Mode Layar Penuh untuk Proyektor / TV Aula --}}
    <div
        id="kbProjectorOverlay"
        class="d-none position-fixed top-0 start-0 end-0 bottom-0 flex-column align-items-center justify-content-center p-4 text-center"
        style="z-index: 2050; background: linear-gradient(155deg, #0b0f14 0%, #111827 60%, #134e4a 100%); color: #ffffff;"
    >
        <button
            type="button"
            id="kbCloseProjectorBtn"
            class="btn btn-outline-light btn-sm position-absolute top-0 end-0 m-3"
        >
            <i class="bi bi-x-lg me-1"></i> Tutup (ESC)
        </button>

        <div class="small text-uppercase fw-semibold mb-1" style="letter-spacing: 0.14em; color: #ebc558;">
            Absensi Bimtek &amp; Pembinaan · PT. Natyarza Artha Vardhana
        </div>
        <h2 class="h3 fw-bold mb-1">{{ $training->title }}</h2>
        <div class="small mb-4" style="color: #cbd5e1;">
            {{ $training->session_date->translatedFormat('l, d F Y') }} · {{ $training->location }}
        </div>

        <div class="p-3 bg-white rounded-4 shadow-lg mb-3" id="kbProjectorQrBox">
            {!! $projectorQrSvg !!}
        </div>

        <div class="small" style="color: #cbd5e1;">Scan QR di atas atau masukkan kode berikut di menu <strong>Bimtek &amp; Pembinaan</strong>:</div>
        <div class="display-4 fw-bold font-monospace my-1" id="kbProjectorCodeText" style="letter-spacing: 0.22em; color: #ebc558;">
            {{ $currentDynamicCode }}
        </div>

        <div class="w-100 mt-2 mb-3" style="max-width: 340px;">
            <div class="progress bg-white bg-opacity-25" style="height: 8px;">
                <div class="progress-bar bg-warning" id="kbProjectorTimerBar" style="width: {{ (int) round(($secondsRemaining / 60) * 100) }}%; transition: width 0.8s linear;"></div>
            </div>
            <div class="small mt-2" id="kbProjectorTimerText" style="color: #e2e8f0;">
                Kode berganti otomatis dalam <strong>{{ $secondsRemaining }}</strong> detik
            </div>
        </div>

        <div class="badge rounded-pill bg-light text-dark px-3 py-2 fs-6">
            <i class="bi bi-people-fill text-success me-1"></i>
            Tercatat Hadir: <span id="kbProjectorPresentCount">{{ $stats['present'] }}</span> / <span id="kbProjectorTotalCount">{{ $stats['total'] }}</span> Peserta
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const endpoint = @json(route('trainings.dynamic-code', $training));
            const period = {{ (int) \App\Modules\Core\Models\TrainingSession::DYNAMIC_CODE_PERIOD_SECONDS }};
            let nextRefreshAt = Date.now() + ({{ (int) $secondsRemaining }} * 1000) + 400;
            let lastSyncAt = Date.now();
            let fetching = false;

            const qrBox = document.getElementById('kbTrainingQrBox');
            const codeText = document.getElementById('kbTrainingCodeText');
            const timerBar = document.getElementById('kbTrainingTimerBar');
            const timerText = document.getElementById('kbTrainingTimerText');
            const presentStat = document.getElementById('kbTrainingPresentStat');

            const overlay = document.getElementById('kbProjectorOverlay');
            const openBtn = document.getElementById('kbOpenProjectorBtn');
            const closeBtn = document.getElementById('kbCloseProjectorBtn');
            const projQrBox = document.getElementById('kbProjectorQrBox');
            const projCodeText = document.getElementById('kbProjectorCodeText');
            const projTimerBar = document.getElementById('kbProjectorTimerBar');
            const projTimerText = document.getElementById('kbProjectorTimerText');
            const projPresent = document.getElementById('kbProjectorPresentCount');
            const projTotal = document.getElementById('kbProjectorTotalCount');

            const getRemainingSeconds = () => {
                return Math.max(0, Math.ceil((nextRefreshAt - Date.now()) / 1000));
            };

            const renderTimer = () => {
                const rem = getRemainingSeconds();
                const pct = Math.max(0, Math.min(100, Math.round((rem / period) * 100)));
                if (timerBar) timerBar.style.width = pct + '%';
                if (timerText) timerText.innerHTML = 'Berganti otomatis dalam <strong>' + rem + '</strong> detik';
                if (projTimerBar) projTimerBar.style.width = pct + '%';
                if (projTimerText) projTimerText.innerHTML = 'Kode berganti otomatis dalam <strong>' + rem + '</strong> detik';
            };

            const refreshCode = async () => {
                if (fetching) return;
                fetching = true;
                try {
                    const url = endpoint + (endpoint.includes('?') ? '&' : '?') + '_t=' + Date.now();
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' },
                        cache: 'no-store',
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();

                    if (!data.open) {
                        window.location.reload();
                        return;
                    }

                    if (qrBox && data.qr_svg) qrBox.innerHTML = data.qr_svg;
                    if (codeText && data.code) codeText.textContent = data.code;
                    if (projQrBox && data.projector_qr_svg) projQrBox.innerHTML = data.projector_qr_svg;
                    if (projCodeText && data.code) projCodeText.textContent = data.code;
                    if (presentStat && typeof data.present_count === 'number') presentStat.textContent = data.present_count;
                    if (projPresent && typeof data.present_count === 'number') projPresent.textContent = data.present_count;
                    if (projTotal && typeof data.total_count === 'number') projTotal.textContent = data.total_count;

                    const sec = Number(data.seconds_remaining) || period;
                    nextRefreshAt = Date.now() + (sec * 1000) + 400;
                    lastSyncAt = Date.now();
                    renderTimer();
                } catch {
                    if (timerText) timerText.textContent = 'Menyambung ulang ke server...';
                    nextRefreshAt = Date.now() + 5000;
                } finally {
                    fetching = false;
                }
            };

            // Gunakan wall-clock Date.now() agar tidak pernah tertinggal saat tab sempat di-background
            window.setInterval(() => {
                if (Date.now() >= nextRefreshAt) {
                    renderTimer();
                    refreshCode();
                    return;
                }
                renderTimer();
                // Saat mode proyektor terbuka, sinkronkan hitungan hadir tiap 10 detik
                if (overlay && !overlay.classList.contains('d-none') && (Date.now() - lastSyncAt) >= 10000) {
                    refreshCode();
                }
            }, 500);

            // Langsung sinkronkan QR & kode setiap kali tab/jendela Admin dibuka kembali
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) refreshCode();
            });
            window.addEventListener('focus', refreshCode);

            const closeProjector = () => {
                overlay?.classList.add('d-none');
                overlay?.classList.remove('d-flex');
            };

            openBtn?.addEventListener('click', () => {
                overlay?.classList.remove('d-none');
                overlay?.classList.add('d-flex');
                refreshCode();
            });
            closeBtn?.addEventListener('click', closeProjector);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeProjector();
            });
        })();
    </script>
    @endpush
@endif

@push('scripts')
<script>
    (function () {
        const searchInput = document.getElementById('kbAttendanceSearch');
        const statusFilter = document.getElementById('kbAttendanceStatusFilter');
        const matchInfo = document.getElementById('kbAttendanceMatchInfo');
        const emptyRow = document.getElementById('kbAttendanceEmptyRow');
        const rows = Array.from(document.querySelectorAll('#kbAttendanceTableBody .kb-att-row'));
        const totalRows = rows.length;

        const applyAttendanceFilter = () => {
            const q = (searchInput?.value || '').trim().toLowerCase();
            const st = statusFilter?.value || '';
            let visible = 0;

            rows.forEach((row) => {
                const hay = row.getAttribute('data-search') || '';
                const selectEl = row.querySelector('.kb-att-status-select');
                const currentStatus = selectEl ? selectEl.value : (row.getAttribute('data-status') || '');

                const matchQ = !q || hay.includes(q);
                const matchSt = !st || currentStatus === st;
                const show = matchQ && matchSt;

                row.classList.toggle('d-none', !show);
                if (show) visible += 1;
            });

            if (emptyRow) {
                emptyRow.classList.toggle('d-none', visible > 0 || totalRows === 0);
            }
            if (matchInfo) {
                matchInfo.innerHTML = 'Menampilkan <strong>' + visible + '</strong> dari ' + totalRows + ' peserta';
            }
        };

        searchInput?.addEventListener('input', applyAttendanceFilter);
        statusFilter?.addEventListener('change', applyAttendanceFilter);
        rows.forEach((row) => {
            const sel = row.querySelector('.kb-att-status-select');
            sel?.addEventListener('change', () => {
                row.setAttribute('data-status', sel.value);
            });
        });

        // Filter cepat untuk kotak Tambah Peserta susulan
        const addSearch = document.getElementById('kbAddParticipantSearch');
        const addSelect = document.getElementById('kbAddParticipantSelect');
        if (addSearch && addSelect) {
            const opts = Array.from(addSelect.options);
            addSearch.addEventListener('input', () => {
                const q = (addSearch.value || '').trim().toLowerCase();
                opts.forEach((opt) => {
                    const hay = opt.getAttribute('data-search') || opt.textContent.toLowerCase();
                    opt.hidden = q !== '' && !hay.includes(q);
                });
            });
        }
    })();
</script>
@endpush
@endsection
