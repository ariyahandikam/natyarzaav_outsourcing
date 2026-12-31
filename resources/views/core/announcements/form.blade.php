@extends('layouts.app')

@php $isEdit = $announcement->exists; @endphp

@section('title', $isEdit ? 'Edit Berita & Acara' : 'Buat Berita & Acara')
@section('page_title', $isEdit ? 'Edit Berita & Acara' : 'Buat Berita & Acara Baru')
@section('page_subtitle', 'Isi pengumuman atau jadwal acara untuk ditampilkan di Beranda Driver')

@section('content')
<div class="mb-3">
    <a href="{{ route('announcements.admin.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
</div>

<div class="kb-card p-3 p-sm-4" style="max-width: 860px;">
    <form method="POST"
          action="{{ $isEdit ? route('announcements.admin.update', $announcement) : route('announcements.admin.store') }}"
          enctype="multipart/form-data">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Judul Berita / Pengumuman <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $announcement->title) }}" required maxlength="180"
                       placeholder="Contoh: Jadwal Apel Pagi & Pembagian Seragam Baru">
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                    @foreach(\App\Modules\Core\Models\Announcement::CATEGORY_LABELS as $k => $label)
                        <option value="{{ $k }}" @selected(old('category', $announcement->category) === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Isi Berita / Pengumuman <span class="text-danger">*</span></label>
                <textarea name="body" rows="6" class="form-control @error('body') is-invalid @enderror" required
                          placeholder="Tulis informasi lengkap dengan bahasa yang jelas dan mudah dipahami driver...">{{ old('body', $announcement->body) }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <div class="small fw-semibold mb-2 text-primary">
                        <i class="bi bi-calendar-event me-1"></i>Info Acara / Kegiatan <span class="text-muted fw-normal">(opsional — isi jika berupa acara)</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Tanggal Acara</label>
                            <input type="date" name="event_date" class="form-control form-control-sm @error('event_date') is-invalid @enderror"
                                   value="{{ old('event_date', $announcement->event_date?->format('Y-m-d')) }}">
                            @error('event_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Jam Acara</label>
                            <input type="text" name="event_time" class="form-control form-control-sm @error('event_time') is-invalid @enderror"
                                   value="{{ old('event_time', $announcement->event_time) }}" placeholder="Contoh: 09:00 WIB">
                            @error('event_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Lokasi</label>
                            <input type="text" name="event_location" class="form-control form-control-sm @error('event_location') is-invalid @enderror"
                                   value="{{ old('event_location', $announcement->event_location) }}" placeholder="Contoh: Pool Utama Bandung">
                            @error('event_location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Poster / Gambar <span class="text-muted fw-normal">(opsional, JPG/PNG/WebP maks 4MB)</span></label>
                <input type="file" name="image" class="form-control form-control-sm @error('image') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp">
                @if($announcement->image_path)
                    <div class="d-flex align-items-center gap-2 mt-2">
                        <img src="{{ route('announcements.image', $announcement) }}" alt="Poster" class="rounded border" style="height: 52px; width: 52px; object-fit: cover;">
                        <label class="form-check-label small text-danger">
                            <input type="checkbox" name="remove_image" value="1" class="form-check-input me-1"> Hapus gambar saat ini
                        </label>
                    </div>
                @endif
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Lampiran Berkas <span class="text-muted fw-normal">(opsional, PDF/JPG/PNG maks 5MB)</span></label>
                <input type="file" name="attachment" class="form-control form-control-sm @error('attachment') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                @if($announcement->attachment_path)
                    <div class="small mt-2 d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('announcements.attachment', $announcement) }}" target="_blank" class="text-decoration-none">
                            <i class="bi bi-paperclip"></i> {{ $announcement->attachment_name ?? 'Lampiran' }}
                        </a>
                        <label class="form-check-label text-danger">
                            <input type="checkbox" name="remove_attachment" value="1" class="form-check-input me-1"> Hapus
                        </label>
                    </div>
                @endif
                @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold">Tautan Eksternal <span class="text-muted fw-normal">(opsional — misal Google Maps lokasi / formulir)</span></label>
                <input type="url" name="external_url" class="form-control form-control-sm @error('external_url') is-invalid @enderror"
                       value="{{ old('external_url', $announcement->external_url) }}" placeholder="https://...">
                @error('external_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                <select name="status" class="form-select form-select-sm @error('status') is-invalid @enderror" required>
                    <option value="published" @selected(old('status', $announcement->status) === 'published')>Tayang (Tampil ke Driver)</option>
                    <option value="draft" @selected(old('status', $announcement->status) === 'draft')>Draft (Disimpan Dulu)</option>
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Berakhir Tayang <span class="text-muted fw-normal">(opsional)</span></label>
                <input type="date" name="expires_at" class="form-control form-control-sm @error('expires_at') is-invalid @enderror"
                       value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d')) }}">
                <div class="form-text">Kosongkan bila tetap tayang seterusnya.</div>
                @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4 d-flex align-items-center">
                <div class="form-check mt-md-3">
                    <input class="form-check-input" type="checkbox" id="chkPin" name="is_pinned" value="1"
                           @checked(old('is_pinned', $announcement->is_pinned))>
                    <label class="form-check-label small fw-semibold" for="chkPin">
                        <i class="bi bi-pin-angle-fill text-danger me-1"></i>Sematkan di paling atas
                    </label>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="{{ route('announcements.admin.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                <i class="bi bi-save me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Berita & Acara' }}
            </button>
        </div>
    </form>
</div>
@endsection
