@extends('layouts.app')

@section('title', 'Kelola Jenis Kelengkapan')
@section('page_title', 'Kelola Jenis Kelengkapan Kerja')
@section('page_subtitle', 'Tambah atau atur jenis atribut seperti ID Card, Seragam, KIP, Topi, Rompi, dan lainnya')

@section('content')
<div class="mb-3">
    <a href="{{ route('equipment.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kelengkapan Driver
    </a>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-3">Tambah Jenis Kelengkapan Baru</h2>
            <form method="POST" action="{{ route('equipment.items.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Item Kelengkapan <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required maxlength="120" placeholder="Contoh: Ikat Kepala, Rompi Safety, Jaket">
                </div>

                <div class="mb-3 small">
                    <div class="fw-semibold text-muted mb-2" style="font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.05em;">Pengaturan Kolom Item</div>

                    <div class="d-flex flex-column gap-2">
                        <div class="form-check form-switch kb-module-switch d-flex align-items-center justify-content-between border rounded-3 px-3 py-2 ps-3 m-0">
                            <label class="form-check-label small" for="newHasSize">
                                <span class="fw-medium d-block">Punya Ukuran</span>
                                <span class="text-muted" style="font-size: 0.72rem;">Pilihan S / M / L / XL / XXL / XXXL</span>
                            </label>
                            <input class="form-check-input ms-2 flex-shrink-0" type="checkbox" role="switch" name="has_size" value="1" id="newHasSize">
                        </div>

                        <div class="form-check form-switch kb-module-switch d-flex align-items-center justify-content-between border rounded-3 px-3 py-2 ps-3 m-0">
                            <label class="form-check-label small" for="newHasNumber">
                                <span class="fw-medium d-block">Punya Nomor Kartu</span>
                                <span class="text-muted" style="font-size: 0.72rem;">Nomor ID Card, KIP, atau registrasi</span>
                            </label>
                            <input class="form-check-input ms-2 flex-shrink-0" type="checkbox" role="switch" name="has_number" value="1" id="newHasNumber">
                        </div>

                        <div class="form-check form-switch kb-module-switch d-flex align-items-center justify-content-between border rounded-3 px-3 py-2 ps-3 m-0">
                            <label class="form-check-label small" for="newHasExpiry">
                                <span class="fw-medium d-block">Punya Masa Berlaku</span>
                                <span class="text-muted" style="font-size: 0.72rem;">Tanggal kedaluwarsa (expired date)</span>
                            </label>
                            <input class="form-check-input ms-2 flex-shrink-0" type="checkbox" role="switch" name="has_expiry" value="1" id="newHasExpiry">
                        </div>

                        <div class="form-check form-switch kb-module-switch d-flex align-items-center justify-content-between border rounded-3 px-3 py-2 ps-3 m-0 bg-light">
                            <label class="form-check-label small" for="newIsRequired">
                                <span class="fw-semibold d-block">Atribut Wajib</span>
                                <span class="text-muted" style="font-size: 0.72rem;">Dihitung dalam status &ldquo;Lengkap&rdquo;</span>
                            </label>
                            <input class="form-check-input ms-2 flex-shrink-0" type="checkbox" role="switch" name="is_required" value="1" id="newIsRequired" checked>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm w-100 py-2 fw-medium">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Jenis Kelengkapan
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="kb-card">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-semibold mb-0">Daftar Jenis Kelengkapan ({{ $items->count() }})</h2>
                <span class="small text-muted">Klik tombol pill untuk mengaktifkan / mematikan opsi</span>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle small">
                    <thead>
                        <tr>
                            <th style="width: 36%;">Nama Item</th>
                            <th>Pengaturan Kolom &amp; Status</th>
                            <th class="text-end" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td colspan="3" class="p-3">
                                    <form method="POST" action="{{ route('equipment.items.update', $item) }}" class="row g-3 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-4">
                                            <input type="text" name="name" class="form-control form-control-sm fw-semibold" value="{{ $item->name }}" required maxlength="120">
                                            <div class="text-muted mt-1" style="font-size: 0.73rem;">
                                                Kode: <span class="font-monospace">{{ $item->code }}</span> · Diterima <strong>{{ $item->issued_count }}</strong> driver
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="d-flex flex-wrap gap-2">
                                                <div>
                                                    <input type="checkbox" class="btn-check" name="has_size" value="1" id="item_{{ $item->id }}_size" autocomplete="off" @checked($item->has_size)>
                                                    <label class="kb-chip-check" for="item_{{ $item->id }}_size">
                                                        <span class="kb-chip-dot"><i class="bi bi-check"></i></span>
                                                        <span>Ukuran</span>
                                                    </label>
                                                </div>

                                                <div>
                                                    <input type="checkbox" class="btn-check" name="has_number" value="1" id="item_{{ $item->id }}_num" autocomplete="off" @checked($item->has_number)>
                                                    <label class="kb-chip-check" for="item_{{ $item->id }}_num">
                                                        <span class="kb-chip-dot"><i class="bi bi-check"></i></span>
                                                        <span>Nomor</span>
                                                    </label>
                                                </div>

                                                <div>
                                                    <input type="checkbox" class="btn-check" name="has_expiry" value="1" id="item_{{ $item->id }}_exp" autocomplete="off" @checked($item->has_expiry)>
                                                    <label class="kb-chip-check" for="item_{{ $item->id }}_exp">
                                                        <span class="kb-chip-dot"><i class="bi bi-check"></i></span>
                                                        <span>Masa Berlaku</span>
                                                    </label>
                                                </div>

                                                <div>
                                                    <input type="checkbox" class="btn-check" name="is_required" value="1" id="item_{{ $item->id }}_req" autocomplete="off" @checked($item->is_required)>
                                                    <label class="kb-chip-check" for="item_{{ $item->id }}_req">
                                                        <span class="kb-chip-dot"><i class="bi bi-check"></i></span>
                                                        <span>Wajib</span>
                                                    </label>
                                                </div>

                                                <div>
                                                    <input type="checkbox" class="btn-check" name="is_active" value="1" id="item_{{ $item->id }}_act" autocomplete="off" @checked($item->is_active)>
                                                    <label class="kb-chip-check kb-chip-success" for="item_{{ $item->id }}_act">
                                                        <span class="kb-chip-dot"><i class="bi bi-check"></i></span>
                                                        <span>Aktif</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-2 text-end">
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100 fw-medium">
                                                <i class="bi bi-check2 me-1"></i>Simpan
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
