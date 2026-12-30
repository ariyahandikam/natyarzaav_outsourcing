@extends('layouts.app')

@section('title', 'Laporkan Kecelakaan')
@section('page_title', 'Laporkan Kecelakaan (Kasuistis)')
@section('page_subtitle', 'Kirim laporan awal kejadian dari lapangan ke tim operasional kantor')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="kb-card p-3 p-sm-4">
            <form method="POST" action="{{ route('kasuistis.mine.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tanggal &amp; Jam Kejadian <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="incident_at" class="form-control" value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Tingkat Keparahan <span class="text-danger">*</span></label>
                        <select name="severity" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\AccidentCase::SEVERITY_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('severity', 'minor') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Lokasi Kejadian (TKP) <span class="text-danger">*</span></label>
                    <input type="text" name="location" class="form-control" value="{{ old('location') }}" maxlength="255" required placeholder="Contoh: Jl. Soekarno-Hatta dekat Simpang Samsat">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">No. Polisi / Kode Armada</label>
                        <input type="text" name="vehicle_plate" class="form-control" value="{{ old('vehicle_plate') }}" maxlength="40" placeholder="Contoh: D 1234 AB">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Trayek</label>
                        <input type="text" name="route_info" class="form-control" value="{{ old('route_info', $user->profile?->route_info) }}" maxlength="120" placeholder="Info trayek">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ringkasan Kejadian <span class="text-danger">*</span></label>
                    <input type="text" name="summary" class="form-control" value="{{ old('summary') }}" maxlength="200" required placeholder="Contoh: Terserempet motor di perempatan">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kronologi Kejadian <span class="text-danger">*</span></label>
                    <textarea name="chronology" class="form-control" rows="4" required placeholder="Ceritakan urutan kejadian secara jujur dan jelas...">{{ old('chronology') }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kerusakan yang Terjadi</label>
                    <textarea name="damage_description" class="form-control" rows="2" placeholder="Contoh: Spion kanan patah, body samping lecet">{{ old('damage_description') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Ada Korban Luka? (Opsional)</label>
                        <input type="text" name="injury_info" class="form-control" value="{{ old('injury_info') }}" maxlength="255" placeholder="Kosongkan jika tidak ada korban">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Info Pihak Ketiga (Opsional)</label>
                        <input type="text" name="third_party_info" class="form-control" value="{{ old('third_party_info') }}" maxlength="2000" placeholder="Nama / no. HP pihak lain jika ada">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Foto Bukti TKP / Kerusakan (Disarankan)</label>
                    <input type="file" name="evidence_photo" class="form-control" accept="image/*,.pdf">
                    <div class="form-text">Foto kamera HP otomatis dikompresi agar cepat terkirim.</div>
                </div>

                <div class="d-grid d-sm-flex gap-2">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-send-fill me-1"></i> Kirim Laporan Kecelakaan
                    </button>
                    <a href="{{ route('kasuistis.mine') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
