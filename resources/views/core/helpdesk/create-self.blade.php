@extends('layouts.app')

@section('title', 'Buat Laporan Kendala')
@section('page_title', 'Buat Laporan Kendala')
@section('page_subtitle', 'Sampaikan kendala operasional Anda kepada tim kantor melalui Helpdesk Driver')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="kb-card p-3 p-sm-4">
            <form method="POST" action="{{ route('helpdesk.mine.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-sm-7">
                        <label class="form-label small fw-semibold">Kategori Permasalahan <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\DriverTicket::CATEGORY_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('category', 'fleet') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label small fw-semibold">Tingkat Mendesak <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\DriverTicket::PRIORITY_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('priority', 'medium') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Judul Singkat Kendala <span class="text-danger">*</span></label>
                    <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" maxlength="200" required placeholder="Contoh: Ban belakang bocor / Rem kurang pakem / Gagal absen GPS">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Uraian Permasalahan <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Jelaskan kendala yang dialami secara jelas agar kantor bisa segera membantu...">{{ old('description') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-7">
                        <label class="form-label small fw-semibold">Lokasi Saat Ini / Kejadian (Opsional)</label>
                        <input type="text" name="location" class="form-control" value="{{ old('location') }}" maxlength="255" placeholder="Contoh: Terminal Cicaheum / Jl. Buahbatu">
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label small fw-semibold">No. Polisi / Kode Armada (Opsional)</label>
                        <input type="text" name="vehicle_plate" class="form-control" value="{{ old('vehicle_plate') }}" maxlength="40" placeholder="Contoh: D 1234 AB">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Foto Bukti / Dokumentasi (Opsional)</label>
                    <input type="file" name="attachment" class="form-control" accept="image/*,.pdf">
                    <div class="form-text">Foto kamera HP otomatis dikompresi agar cepat terkirim.</div>
                </div>

                <div class="d-grid d-sm-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send-fill me-1"></i> Kirim Laporan ke Kantor
                    </button>
                    <a href="{{ route('helpdesk.mine') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>

        <div class="small text-muted text-center mt-3">
            Jika mengalami <strong>kecelakaan lalu lintas</strong>, silakan laporkan melalui menu
            <a href="{{ route('kasuistis.mine.create') }}" class="text-danger fw-semibold">Kasuistis (Kecelakaan)</a>.
        </div>
    </div>
</div>
@endsection
