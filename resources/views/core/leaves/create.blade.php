@extends('layouts.app')

@section('title', 'Input Izin / Cuti Driver')
@section('page_title', 'Input Izin / Cuti Driver')
@section('page_subtitle', 'Pencatatan pengajuan dari driver melalui telepon / WhatsApp kantor')

@section('content')
<div class="mb-3">
    <a href="{{ route('leaves.admin.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="kb-card p-3 p-sm-4" style="max-width: 720px;">
    <form method="POST" action="{{ route('leaves.admin.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Driver <span class="text-danger">*</span></label>
                <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                    <option value="">— Pilih Driver —</option>
                    @foreach($drivers as $drv)
                        <option value="{{ $drv->id }}" @selected(old('user_id') == $drv->id)>
                            {{ $drv->name }} ({{ $drv->identity_number ?? $drv->username }})
                        </option>
                    @endforeach
                </select>
                @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Jenis <span class="text-danger">*</span></label>
                <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                    @foreach(\App\Modules\Core\Models\LeaveRequest::TYPE_LABELS as $k => $label)
                        <option value="{{ $k }}" @selected(old('type') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date', now()->toDateString()) }}" required>
                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label small fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                <input type="date" name="end_date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date', now()->toDateString()) }}" required>
                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Alasan <span class="text-danger">*</span></label>
                <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" required>{{ old('reason') }}</textarea>
                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Bukti Lampiran <span class="text-muted fw-normal">(opsional untuk input kantor)</span></label>
                <input type="file" name="attachment" class="form-control form-control-sm @error('attachment') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf">
                @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status Awal <span class="text-danger">*</span></label>
                <select name="initial_status" class="form-select form-select-sm" required>
                    <option value="approved" @selected(old('initial_status', 'approved') === 'approved')>Langsung Disetujui</option>
                    <option value="pending" @selected(old('initial_status') === 'pending')>Menunggu Persetujuan</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Catatan Admin <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea name="decision_note" rows="2" class="form-control form-control-sm">{{ old('decision_note') }}</textarea>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="{{ route('leaves.admin.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                <i class="bi bi-save me-1"></i> Simpan Pengajuan
            </button>
        </div>
    </form>
</div>
@endsection
