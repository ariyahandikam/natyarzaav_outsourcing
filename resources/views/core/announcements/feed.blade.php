@extends('layouts.app')

@section('title', 'Berita & Acara')
@section('page_title', 'Berita & Acara')
@section('page_subtitle', 'Pengumuman resmi, info operasional, serta jadwal Bimtek & kegiatan PT Natyarzaav')

@push('styles')
<style>
    .bg-indigo { background-color: #4338ca !important; }
    .kb-feed-card {
        display: flex;
        gap: 0.85rem;
        padding: 0.9rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        text-decoration: none;
        color: #0f172a;
        transition: transform 0.14s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .kb-feed-card:hover {
        transform: translateY(-2px);
        border-color: #99f6e4;
        box-shadow: 0 8px 20px rgba(19, 78, 74, 0.09);
        color: #0f172a;
    }
    .kb-feed-thumb {
        width: 78px;
        height: 78px;
        border-radius: 13px;
        flex-shrink: 0;
        object-fit: cover;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.65rem;
    }
    .kb-feed-body {
        min-width: 0;
        flex: 1 1 0%;
    }
    .kb-feed-title {
        font-size: 0.98rem;
        font-weight: 700;
        line-height: 1.3;
        color: #0f172a;
        margin-bottom: 0.25rem;
    }
    .kb-feed-excerpt {
        font-size: 0.84rem;
        color: #475569;
        line-height: 1.4;
        margin-bottom: 0.4rem;
    }
</style>
@endpush

@section('content')
@php
    $tabs = [
        'all' => 'Semua',
        'penting' => 'Penting',
        'pengumuman' => 'Pengumuman',
        'acara' => 'Acara',
        'bimtek' => 'Bimtek',
        'operasional' => 'Operasional',
    ];
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="d-flex gap-2 flex-wrap">
        @foreach($tabs as $key => $label)
            <a href="{{ route('announcements.feed', ['category' => $key]) }}"
               class="btn btn-sm rounded-pill px-3 {{ $category === $key ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Beranda
    </a>
</div>

@if($feedItems->isEmpty())
    <div class="kb-card p-5 text-center text-muted">
        <i class="bi bi-megaphone fs-1 d-block mb-2 opacity-50"></i>
        <div class="fw-semibold text-dark mb-1">Belum ada berita atau acara pada kategori ini</div>
        <div class="small">Pengumuman dan jadwal kegiatan terbaru dari PT Natyarzaav akan muncul di sini.</div>
    </div>
@else
    <div class="d-flex flex-column gap-3" style="max-width: 820px;">
        @foreach($feedItems as $item)
            <a href="{{ $item['url'] }}" class="kb-feed-card">
                @if($item['image_url'])
                    <img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" class="kb-feed-thumb border">
                @else
                    <span class="kb-feed-thumb {{ $item['icon_bg'] }}">
                        <i class="bi {{ $item['icon'] }}"></i>
                    </span>
                @endif
                <div class="kb-feed-body">
                    <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                        @if($item['is_pinned'])
                            <span class="badge bg-dark text-white" style="font-size: 0.66rem;">
                                <i class="bi bi-pin-angle-fill me-1"></i>Disematkan
                            </span>
                        @endif
                        <span class="badge {{ $item['badge_class'] }}" style="font-size: 0.68rem;">{{ $item['category_label'] }}</span>
                        @if($item['date_label'])
                            <span class="text-muted ms-1" style="font-size: 0.76rem;">
                                <i class="bi bi-clock me-1"></i>{{ $item['date_label'] }}
                            </span>
                        @endif
                    </div>
                    <div class="kb-feed-title">{{ $item['title'] }}</div>
                    <div class="kb-feed-excerpt">{{ $item['excerpt'] }}</div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        @if($item['meta_label'])
                            <span class="text-muted" style="font-size: 0.76rem;">
                                <i class="bi bi-geo-alt me-1"></i>{{ $item['meta_label'] }}
                            </span>
                        @else
                            <span></span>
                        @endif
                        <span class="small fw-semibold text-primary">{{ $item['cta_label'] }} <i class="bi bi-chevron-right"></i></span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
