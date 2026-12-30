@extends('layouts.app')

@section('title', 'Tiket Helpdesk — ' . $ticket->ticket_number)
@section('page_title', 'Helpdesk: ' . $ticket->ticket_number)
@section('page_subtitle', $ticket->subject)

@section('content')
@php $canManage = auth()->user()->can('helpdesk.manage'); @endphp

<div class="row g-3">
    {{-- Kolom Kiri: Info Driver, Detail Tiket, Aksi Status --}}
    <div class="col-lg-4">
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <div class="text-muted small">Driver Pelapor</div>
                    <h2 class="h6 fw-bold mb-0">{{ $ticket->user?->name ?? '-' }}</h2>
                    <div class="small text-muted">{{ $ticket->user?->identity_number ?? $ticket->user?->username }} · {{ $ticket->user?->phone ?? '-' }}</div>
                </div>
                <span class="badge {{ $ticket->statusBadgeClass() }}">{{ $ticket->statusLabel() }}</span>
            </div>

            <dl class="row small mb-3">
                <dt class="col-5 text-muted">Waktu Lapor</dt>
                <dd class="col-7">{{ $ticket->created_at?->translatedFormat('d M Y, H:i') }} WIB</dd>
                <dt class="col-5 text-muted">Kategori</dt>
                <dd class="col-7"><span class="badge bg-light text-dark border">{{ $ticket->categoryLabel() }}</span></dd>
                <dt class="col-5 text-muted">Prioritas</dt>
                <dd class="col-7"><span class="badge {{ $ticket->priorityBadgeClass() }}">{{ $ticket->priorityLabel() }}</span></dd>
                <dt class="col-5 text-muted">Lokasi</dt>
                <dd class="col-7">{{ $ticket->location ?? '—' }}</dd>
                <dt class="col-5 text-muted">Armada / Nopol</dt>
                <dd class="col-7 font-monospace">{{ $ticket->vehicle_plate ?? '—' }}</dd>
                <dt class="col-5 text-muted">Sumber</dt>
                <dd class="col-7">{{ $ticket->submitted_via === 'driver' ? 'Driver (HP)' : 'Admin Kantor' }}</dd>
                @if($ticket->assignee)
                    <dt class="col-5 text-muted">Petugas</dt>
                    <dd class="col-7">{{ $ticket->assignee->name }}</dd>
                @endif
                @if($ticket->resolved_at)
                    <dt class="col-5 text-muted">Diselesaikan</dt>
                    <dd class="col-7">{{ $ticket->resolved_at->translatedFormat('d M Y, H:i') }} WIB</dd>
                @endif
            </dl>

            <div class="d-grid gap-2">
                @if($ticket->user?->isDriver() && auth()->user()->can('drivers.manage'))
                    <a href="{{ route('drivers.show', $ticket->user) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-person-badge me-1"></i> Lihat Profil Driver
                    </a>
                @endif
                @can('kasuistis.manage')
                    <a href="{{ route('kasuistis.create', ['user_id' => $ticket->user_id]) }}" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-car-front me-1"></i> Eskalasi ke Kasuistis (Kecelakaan)
                    </a>
                @endcan
                <a href="{{ route('helpdesk.index') }}" class="btn btn-sm btn-light border">
                    &larr; Kembali ke Helpdesk Driver
                </a>
            </div>
        </div>

        @if($canManage)
        <div class="kb-card p-4">
            <h3 class="h6 fw-semibold mb-3">Update Status &amp; Penyelesaian</h3>
            <form method="POST" action="{{ route('helpdesk.status.update', $ticket) }}">
                @csrf
                @method('PUT')
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Status Tiket</label>
                    <select name="status" class="form-select form-select-sm" required>
                        @foreach(\App\Modules\Core\Models\DriverTicket::STATUS_LABELS as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('status', $ticket->status) === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Prioritas</label>
                    <select name="priority" class="form-select form-select-sm" required>
                        @foreach(\App\Modules\Core\Models\DriverTicket::PRIORITY_LABELS as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('priority', $ticket->priority) === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Kategori</label>
                    <select name="category" class="form-select form-select-sm" required>
                        @foreach(\App\Modules\Core\Models\DriverTicket::CATEGORY_LABELS as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('category', $ticket->category) === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Ringkasan Solusi / Catatan Akhir</label>
                    <textarea name="resolution_note" class="form-control form-control-sm" rows="3" placeholder="Tulis hasil penanganan / solusi agar tercatat rapi...">{{ old('resolution_note', $ticket->resolution_note) }}</textarea>
                </div>
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-check-circle me-1"></i> Simpan Perubahan Status
                </button>
            </form>
        </div>
        @endif
    </div>

    {{-- Kolom Kanan: Uraian Laporan + Percakapan / Tindak Lanjut --}}
    <div class="col-lg-8">
        <div class="kb-card p-4 mb-3">
            <h3 class="h6 fw-semibold mb-2">Uraian Permasalahan</h3>
            <p class="small mb-3" style="white-space: pre-line;">{{ $ticket->description }}</p>

            @if($ticket->attachment_path)
                @php $isPdf = str_contains((string) $ticket->attachment_mime, 'pdf'); @endphp
                <div class="border-top pt-3">
                    <div class="small fw-semibold mb-2">Lampiran Bukti Awal</div>
                    @if(! $isPdf)
                        <a href="{{ route('helpdesk.attachment', [$ticket, 'ticket']) }}" target="_blank" class="d-inline-block mb-2">
                            <img src="{{ route('helpdesk.attachment', [$ticket, 'ticket']) }}" alt="Lampiran" class="img-fluid rounded border" style="max-height: 240px;">
                        </a>
                    @endif
                    <div>
                        <a href="{{ route('helpdesk.attachment', [$ticket, 'ticket']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-paperclip me-1"></i> Buka Lampiran ({{ $ticket->attachment_name ?? 'Bukti' }})
                        </a>
                    </div>
                </div>
            @endif

            @if($ticket->resolution_note)
                <div class="alert alert-success small mt-3 mb-0">
                    <div class="fw-semibold mb-1"><i class="bi bi-check2-circle me-1"></i>Catatan Solusi / Penyelesaian</div>
                    <div style="white-space: pre-line;">{{ $ticket->resolution_note }}</div>
                </div>
            @endif
        </div>

        <div class="kb-card p-4" id="bagian-tanggapan">
            <h3 class="h6 fw-semibold mb-3"><i class="bi bi-chat-dots text-primary me-1"></i>Riwayat Tanggapan &amp; Tindak Lanjut ({{ $ticket->replies->count() }})</h3>

            @if($ticket->replies->isEmpty())
                <p class="small text-muted mb-3">Belum ada tanggapan pada laporan ini.</p>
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
                                        <span class="badge bg-secondary ms-1">Driver</span>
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

            @if($canManage)
                <form method="POST" action="{{ route('helpdesk.reply', $ticket) }}" enctype="multipart/form-data" class="border rounded p-3 bg-light">
                    @csrf
                    <div class="small fw-semibold mb-2">Kirim Tanggapan Resmi ke Driver</div>
                    <div class="mb-2">
                        <textarea name="message" class="form-control form-control-sm" rows="3" required placeholder="Tulis arahan, update perbaikan, atau solusi untuk driver..."></textarea>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Ubah Status Sekaligus</label>
                            <select name="new_status" class="form-select form-select-sm">
                                <option value="">Otomatis (Diproses jika masih Baru)</option>
                                @foreach(\App\Modules\Core\Models\DriverTicket::STATUS_LABELS as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Lampiran (Opsional)</label>
                            <input type="file" name="attachment" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="bi bi-send me-1"></i> Kirim Balasan
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
