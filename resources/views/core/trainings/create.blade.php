@extends('layouts.app')

@section('title', 'Buat Agenda Bimtek & Pembinaan')
@section('page_title', 'Buat Agenda Bimtek & Pembinaan')
@section('page_subtitle', 'Kode kegiatan dan kode/QR absensi mandiri otomatis diterbitkan saat disimpan')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <form method="POST" action="{{ route('trainings.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Judul Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ old('title') }}" maxlength="180" required placeholder="Contoh: Bimtek Keselamatan Berkendara &amp; SOP Layanan Feeder">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori Kegiatan <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', 'bimtek') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Narasumber / Pembina (Opsional)</label>
                        <input type="text" name="instructor" class="form-control" value="{{ old('instructor') }}" maxlength="150" placeholder="Contoh: Dishub Kota Bandung / Tim Operasional">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                        <input type="date" name="session_date" class="form-control" value="{{ old('session_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jam Mulai</label>
                        <input type="time" name="start_time" class="form-control" value="{{ old('start_time', '09:00') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jam Selesai</label>
                        <input type="time" name="end_time" class="form-control" value="{{ old('end_time', '11:00') }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Lokasi Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="location" class="form-control" value="{{ old('location') }}" maxlength="180" required placeholder="Contoh: Kantor PT Natyarza Artha Vardhana / Aula Terminal">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ringkasan Materi / Agenda (Opsional)</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Poin-poin pembinaan, tujuan bimtek, atau perlengkapan yang perlu dibawa peserta...">{{ old('description') }}</textarea>
                </div>

                <hr class="my-3">

                <div class="mb-3">
                    <label class="form-label small fw-semibold d-block mb-2">Target Peserta Kegiatan <span class="text-danger">*</span></label>
                    <div class="d-flex flex-column gap-2">
                        <label class="border rounded p-2 px-3 d-flex align-items-center gap-2 bg-light" style="cursor: pointer;">
                            <input type="radio" name="target_scope" value="all_drivers" class="form-check-input mt-0" @checked(old('target_scope', 'all_drivers') === 'all_drivers')>
                            <span class="small"><strong>Semua Driver Aktif</strong> — otomatis mengundang seluruh akun mitra driver yang aktif</span>
                        </label>
                        <label class="border rounded p-2 px-3 d-flex align-items-center gap-2 bg-light" style="cursor: pointer;">
                            <input type="radio" name="target_scope" value="all_operational" class="form-check-input mt-0" @checked(old('target_scope') === 'all_operational')>
                            <span class="small"><strong>Semua Pegawai Operasional Aktif</strong> — mencakup driver dan staf operasional (non-admin)</span>
                        </label>
                        <label class="border rounded p-2 px-3 d-flex align-items-center gap-2 bg-light" style="cursor: pointer;">
                            <input type="radio" name="target_scope" value="selected" class="form-check-input mt-0" @checked(old('target_scope') === 'selected')>
                            <span class="small"><strong>Pilih Peserta Tertentu</strong> — centang manual pegawai/driver yang diundang</span>
                        </label>
                    </div>
                </div>

                <div id="kbSelectedParticipantsBox" class="border rounded p-3 mb-3 {{ old('target_scope') === 'selected' ? '' : 'd-none' }}">
                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" id="kbParticipantFilter" class="form-control" placeholder="Cari nama atau no. identitas peserta...">
                    </div>
                    <div style="max-height: 220px; overflow-y: auto;" class="small">
                        @php $oldIds = array_map('intval', (array) old('participant_ids', [])); @endphp
                        @foreach($employees as $emp)
                            <label class="d-flex align-items-center gap-2 py-1 border-bottom kb-part-row" data-search="{{ mb_strtolower($emp->name.' '.$emp->identity_number.' '.$emp->category?->name) }}" style="cursor: pointer;">
                                <input type="checkbox" name="participant_ids[]" value="{{ $emp->id }}" class="form-check-input mt-0" @checked(in_array($emp->id, $oldIds, true))>
                                <span class="fw-medium">{{ $emp->name }}</span>
                                <span class="text-muted">({{ $emp->category?->name ?? '-' }}{{ $emp->identity_number ? ' · '.$emp->identity_number : '' }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="open_now" value="1" id="openNowCheck" @checked(old('open_now'))>
                    <label class="form-check-label small fw-medium" for="openNowCheck">
                        Langsung buka absensi sekarang (Status: Berlangsung — kode &amp; QR langsung bisa dipakai driver di HP)
                    </label>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Simpan Agenda Bimtek
                    </button>
                    <a href="{{ route('trainings.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-4 small">
            <h2 class="h6 fw-semibold mb-3">Cara Kerja Absensi Bimtek</h2>
            <ol class="ps-3 text-muted mb-0">
                <li class="mb-2">Buat agenda kegiatan dan pilih target peserta.</li>
                <li class="mb-2">Saat acara dimulai, klik <strong>Buka Absensi</strong> — sistem menampilkan <strong>QR Code &amp; Kode 6 Digit</strong> agar driver bisa absen sendiri dari HP.</li>
                <li class="mb-2">Admin juga bisa langsung <strong>centang hadir manual</strong> atau klik <strong>Tandai Semua Hadir</strong> di 1 layar.</li>
                <li class="mb-0">Setelah selesai, klik <strong>Tandai Selesai</strong> — peserta yang belum absen otomatis dicatat <em>Tidak Hadir</em> dan langsung masuk ke <strong>Rekap Keaktifan</strong>.</li>
            </ol>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const radios = document.querySelectorAll('input[name="target_scope"]');
        const box = document.getElementById('kbSelectedParticipantsBox');
        const filter = document.getElementById('kbParticipantFilter');
        const rows = document.querySelectorAll('.kb-part-row');

        radios.forEach((r) => {
            r.addEventListener('change', () => {
                if (box) box.classList.toggle('d-none', r.value !== 'selected' || !r.checked);
            });
        });

        filter?.addEventListener('input', () => {
            const q = (filter.value || '').trim().toLowerCase();
            rows.forEach((row) => {
                const hay = row.getAttribute('data-search') || '';
                row.classList.toggle('d-none', q !== '' && !hay.includes(q));
            });
        });
    })();
</script>
@endpush
@endsection
