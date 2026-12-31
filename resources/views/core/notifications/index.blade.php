@extends('layouts.app')

@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi')
@section('page_subtitle', 'Pemberitahuan penting seputar SP, Berita & Acara, Bimtek, Izin & Cuti, Helpdesk, dan Kasuistis')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3" style="max-width: 760px;">
    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Beranda
    </a>
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-check2-all me-1"></i> Tandai Semua Dibaca ({{ $unreadCount }})
            </button>
        </form>
    @endif
</div>

<div class="kb-card overflow-hidden" style="max-width: 760px;">
    @if($notifications->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-bell-slash"></i>
            <div class="fw-medium text-dark mb-1">Belum ada notifikasi</div>
            <div class="small">Pemberitahuan baru seperti SP, Berita &amp; Acara, Bimtek, atau status pengajuan Izin/Cuti akan muncul di sini.</div>
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($notifications as $n)
                <a href="{{ route('notifications.open', $n) }}"
                   class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-3 {{ $n->isUnread() ? 'bg-primary-subtle bg-opacity-25' : '' }}">
                    <span class="rounded-3 {{ $n->iconWrapClass() }} d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.2rem;">
                        <i class="bi {{ $n->icon }}"></i>
                    </span>
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="small fw-semibold text-muted">{{ $n->categoryLabel() }}</span>
                            <span class="text-muted flex-shrink-0" style="font-size: 0.72rem;">
                                {{ $n->created_at?->copy()->locale('id')->diffForHumans() }}
                                @if($n->isUnread())
                                    <span class="d-inline-block rounded-circle bg-danger ms-1" style="width: 7px; height: 7px;" title="Belum dibaca"></span>
                                @endif
                            </span>
                        </div>
                        <div class="fw-bold text-dark mb-1" style="font-size: 0.94rem;">{{ $n->title }}</div>
                        <div class="small text-secondary" style="line-height: 1.4;">{{ $n->body }}</div>
                    </div>
                </a>
            @endforeach
        </div>
        @if($notifications->hasPages())
            <div class="p-3 border-top">{{ $notifications->links() }}</div>
        @endif
    @endif
</div>
@endsection
