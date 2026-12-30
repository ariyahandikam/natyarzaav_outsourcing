@extends('layouts.app')

@section('title', 'Atur BPJS Pegawai')
@section('page_title', 'Data BPJS: ' . $user->name)
@section('page_subtitle', ($user->category?->name ?? 'Pegawai') . ' · ' . ($user->identity_number ?? $user->username))

@section('content')
<div class="mb-3">
    <a href="{{ route('bpjs.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap BPJS
    </a>
    @if($user->isDriver() && auth()->user()->can('drivers.manage'))
        <a href="{{ route('drivers.show', $user) }}" class="btn btn-sm btn-outline-primary ms-1">Profil Driver</a>
    @elseif(auth()->user()->can('users.view'))
        <a href="{{ route('users.show', $user) }}" class="btn btn-sm btn-outline-primary ms-1">Profil Pengguna</a>
    @endif
</div>

<form method="POST" action="{{ route('bpjs.update', $user) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" name="redirect_to" value="{{ old('redirect_to', url()->previous() !== url()->current() ? url()->previous() : route('bpjs.index')) }}">

    <div class="row g-3">
        {{-- BPJS Kesehatan --}}
        <div class="col-lg-6">
            <div class="kb-card p-4 h-100">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-heart-pulse"></i></span>
                    <div>
                        <h2 class="h6 fw-bold mb-0">BPJS Kesehatan (JKN-KIS)</h2>
                        <div class="small text-muted">Jaminan layanan kesehatan pegawai &amp; keluarga</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Kepesertaan <span class="text-danger">*</span></label>
                    <select name="health_status" class="form-select" required>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('health_status', $bpjs?->health_status ?? 'not_registered') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-7">
                        <label class="form-label small fw-semibold">Nomor Kartu BPJS Kesehatan</label>
                        <input type="text" name="health_number" class="form-control font-monospace" value="{{ old('health_number', $bpjs?->health_number) }}" placeholder="Contoh: 0001234567890" maxlength="40">
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label small fw-semibold">Kelas (Opsional)</label>
                        <select name="health_class" class="form-select">
                            <option value="">— Pilih —</option>
                            @foreach($healthClasses as $key => $label)
                                <option value="{{ $key }}" @selected(old('health_class', $bpjs?->health_class) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Aktif Kepesertaan (Opsional)</label>
                    <input type="date" name="health_active_since" class="form-control" value="{{ old('health_active_since', $bpjs?->health_active_since?->toDateString()) }}">
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-semibold">Foto / Scan Kartu BPJS Kesehatan (Opsional)</label>
                    @if($bpjs?->health_card_path)
                        <div class="mb-2">
                            <a href="{{ route('bpjs.card', [$user, 'health']) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-card-image me-1"></i> Lihat Kartu Tersimpan ({{ $bpjs->health_card_original_name }})
                            </a>
                        </div>
                    @endif
                    <input type="file" name="health_card" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="form-text">Format JPG, PNG, atau PDF maks. 4 MB (disimpan terenkripsi).</div>
                </div>
            </div>
        </div>

        {{-- BPJS Ketenagakerjaan (JKK) --}}
        <div class="col-lg-6">
            <div class="kb-card p-4 h-100">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-shield-plus"></i></span>
                    <div>
                        <h2 class="h6 fw-bold mb-0">BPJS Ketenagakerjaan (Kecelakaan Kerja / JKK)</h2>
                        <div class="small text-muted">Perlindungan kecelakaan kerja, kematian, dan jaminan hari tua</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Kepesertaan <span class="text-danger">*</span></label>
                    <select name="employment_status" class="form-select" required>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('employment_status', $bpjs?->employment_status ?? 'not_registered') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-7">
                        <label class="form-label small fw-semibold">Nomor KPJ / Kartu BPJS Ketenagakerjaan</label>
                        <input type="text" name="employment_number" class="form-control font-monospace" value="{{ old('employment_number', $bpjs?->employment_number) }}" placeholder="Contoh: 26012345678" maxlength="40">
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label small fw-semibold">Tanggal Aktif (Opsional)</label>
                        <input type="date" name="employment_active_since" class="form-control" value="{{ old('employment_active_since', $bpjs?->employment_active_since?->toDateString()) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block mb-1">Program yang Diikuti</label>
                    @php
                        $selectedPrograms = old('employment_programs', $bpjs?->employment_programs ?? ['JKK', 'JKM']);
                        if (! is_array($selectedPrograms)) {
                            $selectedPrograms = ['JKK', 'JKM'];
                        }
                    @endphp
                    <div class="border rounded p-2 px-3 bg-light">
                        @foreach($programs as $code => $progLabel)
                            <div class="form-check small mb-1">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="employment_programs[]"
                                    value="{{ $code }}"
                                    id="prog_{{ $code }}"
                                    @checked(in_array($code, $selectedPrograms, true))
                                >
                                <label class="form-check-label" for="prog_{{ $code }}">{{ $progLabel }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-semibold">Foto / Scan Kartu BPJS Ketenagakerjaan (Opsional)</label>
                    @if($bpjs?->employment_card_path)
                        <div class="mb-2">
                            <a href="{{ route('bpjs.card', [$user, 'employment']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-card-image me-1"></i> Lihat Kartu Tersimpan ({{ $bpjs->employment_card_original_name }})
                            </a>
                        </div>
                    @endif
                    <input type="file" name="employment_card" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="form-text">Format JPG, PNG, atau PDF maks. 4 MB (disimpan terenkripsi).</div>
                </div>
            </div>
        </div>

        {{-- Catatan & Submit --}}
        <div class="col-12">
            <div class="kb-card p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Tambahan (Opsional)</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Misal: Ditanggung perusahaan mulai Januari 2027, atau menunggu validasi KK...">{{ old('notes', $bpjs?->notes) }}</textarea>
                </div>

                @if($bpjs?->updated_at)
                    <div class="small text-muted mb-3">
                        Terakhir diperbarui: {{ $bpjs->updated_at->format('d/m/Y H:i') }} WIB oleh {{ $bpjs->updatedBy?->name ?? '-' }}.
                    </div>
                @endif

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Simpan Data BPJS
                    </button>
                    <a href="{{ route('bpjs.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
