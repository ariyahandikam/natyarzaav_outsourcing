@extends('layouts.app')

@section('title', $announcement->title)
@section('page_title', 'Detail Berita & Acara')
@section('page_subtitle', $announcement->categoryLabel())

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('announcements.feed') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    @if($isStaff)
        @can('announcements.manage')
            <a href="{{ route('announcements.admin.edit', $announcement) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-pencil me-1"></i> Edit Berita
            </a>
        @endcan
    @endif
</div>

<article class="kb-card overflow-hidden" style="max-width: 820px;">
    @if($announcement->image_path)
        <div class="bg-light border-bottom text-center">
            <img src="{{ route('announcements.image', $announcement) }}" alt="{{ $announcement->title }}"
                 class="img-fluid w-100" style="max-height: 440px; object-fit: contain;">
        </div>
    @endif

    <div class="p-3 p-sm-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            @if($announcement->is_pinned)
                <span class="badge bg-dark text-white"><i class="bi bi-pin-angle-fill me-1"></i>Disematkan</span>
            @endif
            <span class="badge {{ $announcement->categoryBadgeClass() }}">{{ $announcement->categoryLabel() }}</span>
            @if($announcement->status === 'draft')
                <span class="badge bg-secondary">Draft</span>
            @endif
            <span class="small text-muted">
                <i class="bi bi-clock me-1"></i>{{ ($announcement->published_at ?? $announcement->created_at)->copy()->locale('id')->translatedFormat('l, d F Y · H:i') }} WIB
            </span>
        </div>

        <h1 class="h4 fw-bold text-dark mb-3">{{ $announcement->title }}</h1>

        @if($announcement->event_date || $announcement->event_time || $announcement->event_location)
            <div class="rounded-4 border border-primary-subtle p-3 mb-4" style="background: #f0fdfa;">
                <div class="small fw-bold text-primary mb-2">
                    <i class="bi bi-calendar-event-fill me-1"></i>Informasi Acara
                </div>
                <div class="row g-2 small">
                    @if($announcement->event_date)
                        <div class="col-sm-4">
                            <div class="text-muted">Tanggal</div>
                            <div class="fw-semibold text-dark">{{ $announcement->event_date->copy()->locale('id')->translatedFormat('l, d F Y') }}</div>
                        </div>
                    @endif
                    @if($announcement->event_time)
                        <div class="col-sm-4">
                            <div class="text-muted">Jam</div>
                            <div class="fw-semibold text-dark">{{ $announcement->event_time }}</div>
                        </div>
                    @endif
                    @if($announcement->event_location)
                        <div class="col-sm-4">
                            <div class="text-muted">Lokasi</div>
                            <div class="fw-semibold text-dark">{{ $announcement->event_location }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="text-dark" style="font-size: 1rem; line-height: 1.75; white-space: pre-line;">{{ $announcement->body }}</div>

        @if($announcement->attachment_path || $announcement->external_url)
            <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                @if($announcement->attachment_path)
                    <a href="{{ route('announcements.attachment', $announcement) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-paperclip me-1"></i> Buka Lampiran ({{ $announcement->attachment_name ?? 'Berkas' }})
                    </a>
                @endif
                @if($announcement->external_url)
                    <a href="{{ $announcement->external_url }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tautan
                    </a>
                @endif
            </div>
        @endif

        <div class="small text-muted mt-4 pt-3 border-top d-flex justify-content-between flex-wrap gap-2">
            <span>Diterbitkan oleh: <strong>{{ $announcement->creator?->name ?? 'Admin PT Natyarzaav' }}</strong></span>
            @if($announcement->expires_at)
                <span>Tayang s/d {{ $announcement->expires_at->format('d/m/Y') }}</span>
            @endif
        </div>
    </div>
</article>
@endsection
