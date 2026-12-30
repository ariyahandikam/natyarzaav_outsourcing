@extends('layouts.app')

@section('title', 'Catat Laporan Helpdesk')
@section('page_title', 'Catat Laporan Helpdesk Driver')
@section('page_subtitle', 'Mencatat kendala driver yang masuk melalui telepon, WhatsApp, atau laporan langsung di kantor')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <form method="POST" action="{{ route('helpdesk.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="kbHdkUserTrigger">Driver Pelapor <span class="text-danger">*</span></label>
                    @php
                        $initialUserId = (int) old('user_id', $selectedUserId);
                        $initialUser = $initialUserId ? $employees->firstWhere('id', $initialUserId) : null;
                    @endphp
                    <select name="user_id" id="kbHdkUserSelect" class="d-none" required>
                        <option value="">— Pilih Driver —</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($initialUserId === $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>

                    <div class="position-relative" id="kbHdkUserPicker">
                        <button type="button" id="kbHdkUserTrigger" class="form-select text-start d-flex align-items-center justify-content-between gap-2" aria-expanded="false">
                            <span id="kbHdkUserDisplay" class="text-truncate {{ $initialUser ? 'text-dark fw-medium' : 'text-muted' }}">
                                @if($initialUser)
                                    {{ $initialUser->name }} ({{ $initialUser->category?->name ?? '-' }}{{ $initialUser->identity_number ? ' · '.$initialUser->identity_number : '' }})
                                @else
                                    — Pilih atau cari nama, no. identitas, HP driver —
                                @endif
                            </span>
                        </button>
                        <div id="kbHdkUserMenu" class="card shadow-sm position-absolute start-0 end-0 mt-1 d-none" style="z-index: 1055; border-color: #cbd5e1;">
                            <div class="p-2 border-bottom bg-light">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input type="search" id="kbHdkUserSearch" class="form-control border-start-0" placeholder="Ketik nama, username, no. identitas, HP..." autocomplete="off">
                                </div>
                            </div>
                            <div style="max-height: 250px; overflow-y: auto;">
                                @foreach($employees as $emp)
                                    @php
                                        $searchHaystack = mb_strtolower(trim(($emp->name ?? '').' '.($emp->username ?? '').' '.($emp->identity_number ?? '').' '.($emp->phone ?? '')));
                                    @endphp
                                    <button
                                        type="button"
                                        class="w-100 text-start border-0 border-bottom bg-white px-3 py-2 d-flex align-items-center justify-content-between gap-2 kb-hdk-emp-opt {{ $initialUserId === $emp->id ? 'bg-primary bg-opacity-10' : '' }}"
                                        data-id="{{ $emp->id }}"
                                        data-label="{{ $emp->name }} ({{ $emp->category?->name ?? '-' }}{{ $emp->identity_number ? ' · '.$emp->identity_number : '' }})"
                                        data-search="{{ $searchHaystack }}"
                                    >
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="fw-semibold small text-dark text-truncate">{{ $emp->name }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                                {{ $emp->category?->name ?? '-' }}
                                                @if($emp->identity_number) · <span class="font-monospace">{{ $emp->identity_number }}</span> @endif
                                                @if($emp->phone) · {{ $emp->phone }} @endif
                                            </div>
                                        </div>
                                    </button>
                                @endforeach
                                <div id="kbHdkUserEmpty" class="p-3 text-center text-muted small d-none">Driver tidak ditemukan.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kategori Permasalahan <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\DriverTicket::CATEGORY_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('category', 'fleet') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Prioritas <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\DriverTicket::PRIORITY_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('priority', 'medium') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status Awal <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\DriverTicket::STATUS_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('status', 'in_progress') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Judul / Ringkasan Kendala <span class="text-danger">*</span></label>
                    <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" maxlength="200" required placeholder="Contoh: Ban belakang kempes di Terminal Cicaheum / AC mati">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Uraian Permasalahan <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Jelaskan detail kendala yang dilaporkan driver...">{{ old('description') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Lokasi Kejadian (Opsional)</label>
                        <input type="text" name="location" class="form-control" value="{{ old('location') }}" maxlength="255" placeholder="Contoh: Terminal Leuwi Panjang">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">No. Polisi / Kode Armada (Opsional)</label>
                        <input type="text" name="vehicle_plate" class="form-control" value="{{ old('vehicle_plate') }}" maxlength="40" placeholder="Contoh: D 1234 AB">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Tindak Lanjut Awal (Opsional)</label>
                    <textarea name="resolution_note" class="form-control" rows="2" placeholder="Tindakan sementara atau solusi yang sudah diberikan...">{{ old('resolution_note') }}</textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Foto / Lampiran Bukti (Opsional — JPG, PNG, PDF maks. 5 MB)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Laporan Helpdesk
                    </button>
                    <a href="{{ route('helpdesk.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h3 class="h6 fw-semibold mb-2"><i class="bi bi-lightbulb text-warning me-1"></i>Kapan Pakai Helpdesk vs Kasuistis?</h3>
            <ul class="small text-muted ps-3 mb-0">
                <li class="mb-2"><strong>Helpdesk Driver:</strong> Kendala operasional harian non-kecelakaan (mogok ringan, ban bocor, AC, komplain penumpang, masalah absen/BPJS/dokumen).</li>
                <li><strong>Kasuistis:</strong> Khusus insiden <strong>kecelakaan lalu lintas</strong> yang membutuhkan pendataan TKP, rincian biaya kerusakan, klaim BPJS JKK, serta skema talangan &amp; cicilan.</li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const picker = document.getElementById('kbHdkUserPicker');
    const trigger = document.getElementById('kbHdkUserTrigger');
    const display = document.getElementById('kbHdkUserDisplay');
    const menu = document.getElementById('kbHdkUserMenu');
    const search = document.getElementById('kbHdkUserSearch');
    const select = document.getElementById('kbHdkUserSelect');
    const options = Array.from(document.querySelectorAll('.kb-hdk-emp-opt'));
    const emptyEl = document.getElementById('kbHdkUserEmpty');

    const closeMenu = () => {
        menu?.classList.add('d-none');
        trigger?.setAttribute('aria-expanded', 'false');
    };

    trigger?.addEventListener('click', () => {
        const isOpen = !menu.classList.contains('d-none');
        if (isOpen) closeMenu();
        else {
            menu.classList.remove('d-none');
            trigger.setAttribute('aria-expanded', 'true');
            setTimeout(() => search?.focus(), 30);
        }
    });

    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        let visible = 0;
        options.forEach((btn) => {
            const match = !q || (btn.dataset.search || '').includes(q);
            btn.classList.toggle('d-none', !match);
            if (match) visible++;
        });
        emptyEl?.classList.toggle('d-none', visible > 0);
    });

    options.forEach((btn) => {
        btn.addEventListener('click', () => {
            select.value = btn.dataset.id;
            display.textContent = btn.dataset.label;
            display.classList.remove('text-muted');
            display.classList.add('text-dark', 'fw-medium');
            options.forEach((o) => o.classList.remove('bg-primary', 'bg-opacity-10'));
            btn.classList.add('bg-primary', 'bg-opacity-10');
            closeMenu();
        });
    });

    document.addEventListener('click', (e) => {
        if (picker && !picker.contains(e.target)) closeMenu();
    });
})();
</script>
@endpush
@endsection
