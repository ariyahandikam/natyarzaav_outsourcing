@extends('layouts.app')

@section('title', 'Jadwal Kerja Saya')
@section('page_title', 'Jadwal Kerja')
@section('page_subtitle', \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y'))

@section('content')
@php
    $sch = $activeScheduleAssignment?->schedule;
    $todaySummary = $sch?->todaySummary();
    $todayDow = \Illuminate\Support\Carbon::parse($today)->dayOfWeekIso;
    $openBefore = (int) ($sch?->checkin_open_before_minutes ?? 60);
    $enforceWindow = (bool) \App\Support\SettingsRepository::get('enforce_schedule_time_window', true);
@endphp

<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-7">
        @if(! $sch)
            <div class="kb-card p-4 text-center mb-3">
                <div class="text-muted mb-2"><i class="bi bi-calendar-x fs-1"></i></div>
                <div class="fw-semibold mb-1">Belum Ada Jadwal Kerja Aktif</div>
                <div class="small text-muted mb-3">
                    Anda belum memiliki penugasan jadwal kerja untuk hari ini. Silakan hubungi Admin KOBANTER.
                </div>
                <a href="{{ route('attendance.clock.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-geo-alt me-1"></i> Ke Halaman Absensi
                </a>
            </div>
        @else
            {{-- Ringkasan Hari Ini & Countdown --}}
            <div class="kb-card p-3 p-md-4 mb-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="text-muted" style="font-size: 0.78rem;">Jadwal Aktif Anda</div>
                        <div class="fw-bold fs-6">{{ $sch->name }}</div>
                    </div>
                    <span class="badge {{ $sch->type === 'flexible' ? 'bg-info text-dark' : 'bg-primary' }}">
                        {{ $sch->type === 'flexible' ? 'Fleksibel' : 'Tetap' }}
                    </span>
                </div>

                @include('attendance.partials.schedule-countdown', ['countdown' => $countdown ?? null])

                @if($todaySummary['is_working_day'])
                    @php
                        $openFrom = \Illuminate\Support\Carbon::parse($today . ' ' . $todaySummary['start_time'], config('app.timezone'))
                            ->subMinutes($openBefore)
                            ->format('H:i');
                    @endphp
                    <div class="row g-2 text-center mt-1">
                        <div class="col-6">
                            <div class="border rounded p-2 bg-light h-100">
                                <div class="text-muted" style="font-size: 0.72rem;">Jam Masuk</div>
                                <div class="fw-bold text-primary">
                                    @if($sch->type === 'flexible' && $todaySummary['latest_check_in'])
                                        {{ $todaySummary['start_time'] }}–{{ $todaySummary['latest_check_in'] }}
                                    @else
                                        {{ $todaySummary['start_time'] }} WIB
                                    @endif
                                </div>
                                @if($enforceWindow)
                                    <div class="text-muted" style="font-size: 0.7rem;">Dibuka {{ $openFrom }} WIB</div>
                                @endif
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2 bg-light h-100">
                                <div class="text-muted" style="font-size: 0.72rem;">Jam Pulang</div>
                                <div class="fw-bold text-dark">
                                    {{ $todaySummary['end_time'] ? $todaySummary['end_time'] . ' WIB' : 'Fleksibel' }}
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    Toleransi telat {{ $todaySummary['tolerance_minutes'] }} mnt
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="small text-muted mt-2">
                        <i class="bi bi-alarm text-warning me-1"></i>
                        Batas tepat waktu hari ini: <strong>{{ $todaySummary['on_time_deadline'] }} WIB</strong>
                    </div>
                @else
                    <div class="alert alert-success py-2 px-3 small mb-0">
                        <i class="bi bi-calendar-check me-1"></i>
                        Hari <strong>{{ $todaySummary['day_name'] }}</strong> adalah <strong>Hari Libur</strong> sesuai jadwal Anda.
                    </div>
                @endif

                <div class="small text-muted mt-2 pt-2 border-top d-flex flex-wrap justify-content-between gap-2">
                    <span>
                        <i class="bi bi-calendar-range me-1"></i>
                        Berlaku: <strong>{{ $activeScheduleAssignment->effective_from->format('d/m/Y') }}</strong>
                        – <strong>{{ $activeScheduleAssignment->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}</strong>
                    </span>
                    <span>Maks. {{ $sch->max_sessions_per_day }} sesi/hari</span>
                </div>
            </div>

            {{-- Jadwal Lengkap Senin–Minggu --}}
            <div class="kb-card mb-3 overflow-hidden">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small"><i class="bi bi-calendar-week text-primary me-1"></i> Jadwal Mingguan</span>
                    <span class="text-muted" style="font-size: 0.75rem;">Zona waktu WIB</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Hari</th>
                                <th>Masuk</th>
                                <th>Pulang</th>
                                <th class="text-end pe-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sch->rules->where('sequence', 1) as $rule)
                                @php $isToday = $rule->day_of_week === $todayDow; @endphp
                                <tr class="{{ $isToday ? 'table-primary' : '' }}">
                                    <td class="ps-3 fw-medium">
                                        {{ \App\Modules\Attendance\Models\AttendanceScheduleRule::dayName($rule->day_of_week) }}
                                        @if($isToday)
                                            <span class="badge bg-primary ms-1" style="font-size: 0.65rem;">Hari Ini</span>
                                        @endif
                                    </td>
                                    @if($rule->is_working_day && $rule->start_time)
                                        <td>
                                            @if($sch->type === 'flexible' && $rule->latest_check_in)
                                                {{ substr($rule->start_time, 0, 5) }}–{{ substr($rule->latest_check_in, 0, 5) }}
                                            @else
                                                {{ substr($rule->start_time, 0, 5) }}
                                            @endif
                                        </td>
                                        <td>{{ $rule->end_time ? substr($rule->end_time, 0, 5) : '—' }}</td>
                                        <td class="text-end pe-3"><span class="badge bg-success-subtle text-success">Kerja</span></td>
                                    @else
                                        <td class="text-muted">—</td>
                                        <td class="text-muted">—</td>
                                        <td class="text-end pe-3"><span class="badge bg-secondary-subtle text-secondary">Libur</span></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Lokasi Tugas Aktif --}}
        <div class="kb-card p-3 mb-3">
            <div class="fw-semibold small mb-2">
                <i class="bi bi-pin-map-fill text-primary me-1"></i> Lokasi Absensi Aktif
            </div>
            @if($activeLocations->isEmpty())
                <div class="small text-muted">Belum ada lokasi absensi aktif yang ditugaskan.</div>
            @else
                <ul class="list-group list-group-flush small">
                    @foreach($activeLocations as $locAssign)
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $locAssign->location?->name }}</div>
                                    @if($locAssign->location?->address)
                                        <div class="text-muted" style="font-size: 0.78rem;">{{ $locAssign->location->address }}</div>
                                    @endif
                                </div>
                                <span class="badge bg-light text-dark border text-nowrap">
                                    Radius {{ $locAssign->location?->radius_meters }} m
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Riwayat Penugasan Jadwal (jika lebih dari 1) --}}
        @if($scheduleHistory->count() > 1)
            <div class="kb-card p-3 mb-3">
                <details>
                    <summary class="fw-semibold small text-muted" style="cursor: pointer;">
                        Riwayat Penugasan Jadwal ({{ $scheduleHistory->count() }})
                    </summary>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Jadwal</th>
                                    <th>Periode</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($scheduleHistory as $hist)
                                    <tr>
                                        <td class="fw-medium">{{ $hist->schedule?->name ?? '-' }}</td>
                                        <td class="text-muted">
                                            {{ $hist->effective_from->format('d/m/Y') }} – {{ $hist->effective_until?->format('d/m/Y') ?? 'Seterusnya' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        @endif
    </div>
</div>
@endsection
