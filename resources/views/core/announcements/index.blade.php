@extends('layouts.app')

@section('title', 'Berita & Acara')
@section('page_title', 'Berita & Acara')
@section('page_subtitle', 'Kelola pengumuman, info operasional, dan agenda acara untuk Beranda Driver')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Total Berita</div>
            <div class="h4 fw-bold mb-0">{{ $stats['total'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Sedang Tayang</div>
            <div class="h4 fw-bold text-success mb-0">{{ $stats['published'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Disematkan (Pin)</div>
            <div class="h4 fw-bold text-primary mb-0">{{ $stats['pinned'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Draft</div>
            <div class="h4 fw-bold text-secondary mb-0">{{ $stats['draft'] }}</div>
        </div>
    </div>
</div>

<div class="kb-card p-3 p-sm-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 220px;" value="{{ $search }}" placeholder="Cari judul, isi, lokasi...">
            <select name="category" class="form-select form-select-sm" style="width: auto;">
                <option value="all">Semua Kategori</option>
                @foreach(\App\Modules\Core\Models\Announcement::CATEGORY_LABELS as $k => $label)
                    <option value="{{ $k }}" @selected($category === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="all" @selected($status === 'all')>Semua Status</option>
                <option value="published" @selected($status === 'published')>Tayang</option>
                <option value="draft" @selected($status === 'draft')>Draft</option>
                <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if($search !== '' || $category !== 'all' || $status !== 'all')
                <a href="{{ route('announcements.admin.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>

        <div class="d-flex gap-2">
            <a href="{{ route('announcements.feed') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-eye me-1"></i> Preview Feed
            </a>
            @can('announcements.manage')
                <a href="{{ route('announcements.admin.create') }}" class="btn btn-sm btn-primary fw-semibold">
                    <i class="bi bi-plus-lg me-1"></i> Buat Berita / Acara
                </a>
            @endcan
        </div>
    </div>

    @if($announcements->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-megaphone"></i>
            <div class="fw-medium text-dark mb-1">Belum ada berita atau pengumuman</div>
            <div class="small">Buat pengumuman baru agar otomatis tampil di Beranda Driver. Jadwal Bimtek yang berlangsung / akan datang otomatis ikut tampil di feed driver.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Judul &amp; Ringkasan</th>
                        <th>Kategori</th>
                        <th>Jadwal / Masa Tayang</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($announcements as $item)
                        <tr>
                            <td style="min-width: 240px;">
                                <div class="d-flex align-items-center gap-2">
                                    @if($item->image_path)
                                        <img src="{{ route('announcements.image', $item) }}" alt="Poster" class="rounded border flex-shrink-0" style="width: 48px; height: 48px; object-fit: cover;">
                                    @else
                                        <span class="rounded d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $item->categoryIconBg() }}" style="width: 48px; height: 48px; font-size: 1.15rem;">
                                            <i class="bi {{ $item->categoryIcon() }}"></i>
                                        </span>
                                    @endif
                                    <div style="min-width: 0;">
                                        <a href="{{ route('announcements.show', $item) }}" class="fw-semibold text-decoration-none text-dark">
                                            @if($item->is_pinned)
                                                <i class="bi bi-pin-angle-fill text-danger me-1" title="Disematkan"></i>
                                            @endif
                                            {{ $item->title }}
                                        </a>
                                        <div class="text-muted text-truncate" style="max-width: 340px;">{{ $item->excerpt(75) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $item->categoryBadgeClass() }}">{{ $item->categoryLabel() }}</span>
                            </td>
                            <td>
                                @if($item->event_date)
                                    <div class="fw-medium"><i class="bi bi-calendar-event me-1 text-primary"></i>{{ $item->event_date->format('d/m/Y') }} {{ $item->event_time }}</div>
                                @endif
                                <div class="text-muted">Tayang: {{ ($item->published_at ?? $item->created_at)->format('d/m/Y H:i') }}</div>
                                @if($item->expires_at)
                                    <div class="{{ $item->isExpired() ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        s/d {{ $item->expires_at->format('d/m/Y') }} @if($item->isExpired()) (Berakhir) @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($item->status === 'draft')
                                    <span class="badge bg-secondary">Draft</span>
                                @elseif($item->isExpired())
                                    <span class="badge bg-light text-muted border">Berakhir</span>
                                @else
                                    <span class="badge bg-success">Tayang</span>
                                @endif
                                @if($item->attachment_path)
                                    <div class="text-muted mt-1"><i class="bi bi-paperclip"></i> Lampiran</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('announcements.show', $item) }}" class="btn btn-sm btn-outline-secondary" title="Lihat">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @can('announcements.manage')
                                    <form method="POST" action="{{ route('announcements.admin.pin', $item) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $item->is_pinned ? 'btn-danger' : 'btn-outline-danger' }}" title="{{ $item->is_pinned ? 'Lepas Sematan' : 'Sematkan di Atas' }}">
                                            <i class="bi bi-pin-angle{{ $item->is_pinned ? '-fill' : '' }}"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('announcements.admin.edit', $item) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('announcements.admin.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus berita &quot;{{ addslashes($item->title) }}&quot;?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($announcements->hasPages())
            <div class="mt-3">{{ $announcements->links() }}</div>
        @endif
    @endif
</div>
@endsection
