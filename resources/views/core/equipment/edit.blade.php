@extends('layouts.app')

@section('title', 'Atur Kelengkapan Driver')
@section('page_title', 'Kelengkapan Kerja: ' . $user->name)
@section('page_subtitle', ($user->category?->name ?? 'Driver') . ' · ' . ($user->identity_number ?? $user->username))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <a href="{{ route('equipment.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap Kelengkapan
        </a>
        @if($user->isDriver() && auth()->user()->can('drivers.manage'))
            <a href="{{ route('drivers.show', $user) }}" class="btn btn-sm btn-outline-primary ms-1">Profil Driver</a>
        @endif
    </div>
    <a href="{{ route('equipment.print', $user) }}" target="_blank" class="btn btn-sm btn-outline-dark">
        <i class="bi bi-printer me-1"></i> Cetak Tanda Terima (A4)
    </a>
</div>

<form method="POST" action="{{ route('equipment.update', $user) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" name="redirect_to" value="{{ old('redirect_to', url()->previous() !== url()->current() ? url()->previous() : route('equipment.index')) }}">

    <div class="row g-3">
        @foreach($items as $item)
            @php
                $eq = $eqMap->get($item->id);
                $st = old("items.{$item->id}.status", $eq?->status ?? 'not_issued');
            @endphp
            <div class="col-lg-6">
                <div class="kb-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <h2 class="h6 fw-bold mb-0">{{ $item->name }}</h2>
                            <span class="small text-muted">{{ $item->is_required ? 'Atribut Wajib' : 'Atribut Opsional' }}</span>
                        </div>
                        <span class="badge {{ \App\Modules\Core\Models\EmployeeEquipment::statusBadgeClass($st) }}">
                            {{ \App\Modules\Core\Models\EmployeeEquipment::statusLabel($st) }}
                        </span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-7">
                            <label class="form-label small fw-semibold mb-1">Status <span class="text-danger">*</span></label>
                            <select name="items[{{ $item->id }}][status]" class="form-select form-select-sm" required>
                                @foreach($statuses as $sKey => $sLabel)
                                    <option value="{{ $sKey }}" @selected($st === $sKey)>{{ $sLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label small fw-semibold mb-1">Jumlah (Pcs/Stel)</label>
                            <input type="number" name="items[{{ $item->id }}][quantity]" class="form-control form-control-sm" min="1" max="50" value="{{ old("items.{$item->id}.quantity", $eq?->quantity ?? 1) }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        @if($item->has_number)
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">Nomor {{ $item->shortName() }}</label>
                                <input type="text" name="items[{{ $item->id }}][item_number]" class="form-control form-control-sm font-monospace" value="{{ old("items.{$item->id}.item_number", $eq?->item_number) }}" placeholder="Nomor kartu / KIP" maxlength="80">
                            </div>
                        @endif

                        @if($item->has_size)
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">Ukuran</label>
                                <select name="items[{{ $item->id }}][size]" class="form-select form-select-sm">
                                    <option value="">— Pilih Ukuran —</option>
                                    @foreach($sizes as $sz)
                                        <option value="{{ $sz }}" @selected(old("items.{$item->id}.size", $eq?->size) === $sz)>{{ $sz }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Tanggal Serah Terima</label>
                            <input type="date" name="items[{{ $item->id }}][issued_date]" class="form-control form-control-sm" value="{{ old("items.{$item->id}.issued_date", $eq?->issued_date?->toDateString()) }}">
                        </div>

                        @if($item->has_expiry)
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1">Berlaku Hingga</label>
                                <input type="date" name="items[{{ $item->id }}][expires_at]" class="form-control form-control-sm" value="{{ old("items.{$item->id}.expires_at", $eq?->expires_at?->toDateString()) }}">
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Catatan (Opsional)</label>
                        <input type="text" name="items[{{ $item->id }}][notes]" class="form-control form-control-sm" value="{{ old("items.{$item->id}.notes", $eq?->notes) }}" placeholder="Misal: Ganti kartu baru / kondisi baik" maxlength="255">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold mb-1">Foto Bukti Serah Terima / Kartu (Opsional)</label>
                        @if($eq?->receipt_photo_path)
                            <div class="mb-1">
                                <a href="{{ route('equipment.photo', [$user, $eq]) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2">
                                    <i class="bi bi-image me-1"></i> Lihat Foto Tersimpan
                                </a>
                            </div>
                        @endif
                        <input type="file" name="items[{{ $item->id }}][receipt_photo]" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>
            </div>
        @endforeach

        <div class="col-12">
            <div class="kb-card p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Seluruh perubahan kelengkapan dicatat otomatis di Audit Log.
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Simpan Kelengkapan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
