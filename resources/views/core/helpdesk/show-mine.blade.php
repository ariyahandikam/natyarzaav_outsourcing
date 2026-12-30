@extends('layouts.app')

@section('title', 'Detail Laporan — ' . $ticket->ticket_number)
@section('page_title', 'Detail Laporan Helpdesk')
@section('page_subtitle', $ticket->ticket_number)

@section('content')
<div class="mb-3">
    <a href="{{ route('helpdesk.mine') }}" class="btn btn-sm btn-outline-secondary">
        &larr; Kembali ke Helpdesk Saya
    </a>
</div>

<div class="kb-card p-3 p-sm-4 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
        <div>
            <div class="font-monospace small text-primary fw-semibold">{{ $ticket->ticket_number }}</div>
            <h2 class="h6 fw-bold mb-1">{{ $ticket->subject }}</h2>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <span class="badge {{ $ticket->priorityBadgeClass() }}">{{ $ticket->priorityLabel() }}</span>
            <span class="badge {{ $ticket->statusBadgeClass() }}">{{ $ticket->statusLabel() }}</span>
        </div>
    </div>

    <dl class="row small mb-0 mt-2">
        <dt class="col-sm-4 text-muted">Waktu Lapor</dt>
        <dd class="col-sm-8">{{ $ticket->created_at?->translatedFormat('l, d F Y — H:i') }} WIB</dd>
        <dt class="col-sm-4 text-muted">Kategori</dt>
        <dd class="col-sm-8"><span class="badge bg-light text-dark border">{{ $ticket->categoryLabel() }}</span></dd>
        @if($ticket->location)
            <dt class="col-sm-4 text-muted">Lokasi</dt>
            <dd class="col-sm-8">{{ $ticket->location }}</dd>
        @endif
        @if($ticket->vehicle_plate)
            <dt class="col-sm-4 text-muted">Armada / Nopol</dt>
            <dd class="col-sm-8 font-monospace">{{ $ticket->vehicle_plate }}</dd>
        @endif
        <dt class="col-sm-4 text-muted">Uraian Kendala</dt>
        <dd class="col-sm-8" style="white-space: pre-line;">{{ $ticket->description }}</dd>
    </dl>

    @if($ticket->attachment_path)
        <div class="mt-3 pt-3 border-top">
            <a href="{{ route('helpdesk.attachment', [$ticket, 'ticket']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-paperclip me-1"></i> Lihat Lampiran Bukti
            </a>
        </div>
    @endif

    @if($ticket->resolution_note)
        <div class="alert alert-success small mt-3 mb-0">
            <div class="fw-semibold mb-1"><i class="bi bi-check2-circle me-1"></i>Hasil Penanganan / Solusi Kantor</div>
            <div style="white-space: pre-line;">{{ $ticket->resolution_note }}</div>
        </div>
    @endif
</div>

<div class="kb-card p-3 p-sm-4" id="bagian-tanggapan">
    <h3 class="h6 fw-semibold mb-3"><i class="bi bi-chat-dots text-primary me-1"></i>Tanggapan &amp; Diskusi ({{ $ticket->replies->count() }})</h3>

    @if($ticket->replies->isEmpty())
        <p class="small text-muted mb-3">Belum ada tanggapan. Tim kantor akan segera meninjau laporan Anda.</p>
    @else
        <div class="d-flex flex-column gap-3 mb-4">
            @foreach($ticket->replies as $rep)
                <div class="border rounded p-3 {{ $rep->is_staff ? 'bg-primary bg-opacity-10 border-primary-subtle' : 'bg-light' }}">
                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                        <div class="small fw-semibold">
                            {{ $rep->author?->name ?? '-' }}
                            @if($rep->is_staff)
                                <span class="badge bg-primary ms-1">Tim Kantor</span>
                            @else
                                <span class="badge bg-secondary ms-1">Anda</span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size: 0.74rem;">{{ $rep->created_at?->translatedFormat('d M Y, H:i') }} WIB</div>
                    </div>
                    <div class="small" style="white-space: pre-line;">{{ $rep->message }}</div>
                    @if($rep->attachment_path)
                        <div class="mt-2">
                            <a href="{{ route('helpdesk.attachment', [$ticket, 'reply', $rep->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                <i class="bi bi-paperclip me-1"></i>{{ $rep->attachment_name ?? 'Lihat Lampiran' }}
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if($ticket->isOpenForReply())
        <form method="POST" action="{{ route('helpdesk.mine.reply', $ticket) }}" enctype="multipart/form-data" class="border rounded p-3 bg-light">
            @csrf
            <div class="small fw-semibold mb-2">Kirim Pesan / Info Tambahan</div>
            <div class="mb-2">
                <textarea name="message" class="form-control form-control-sm" rows="3" required placeholder="Tambahkan informasi atau balas arahan dari petugas kantor..."></textarea>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-sm-8">
                    <label class="form-label small mb-1">Foto Tambahan (Opsional)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm" accept="image/*,.pdf">
                </div>
                <div class="col-sm-4">
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="bi bi-send me-1"></i> Kirim Pesan
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="alert alert-light border small text-muted mb-0">
            Laporan ini berstatus <strong>{{ $ticket->statusLabel() }}</strong>. Jika ada kendala baru, silakan buat laporan baru di menu Helpdesk Driver.
        </div>
    @endif
</div>
@endsection
