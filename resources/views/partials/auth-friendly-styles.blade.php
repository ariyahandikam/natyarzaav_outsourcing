{{-- Gaya tampilan ramah pengguna (huruf besar, kontras tinggi, tombol lebar) untuk halaman Login & Rekrutmen --}}
@once
@push('styles')
<style>
    .kb-friendly {
        font-size: 1.0625rem;
        color: #1e293b;
        line-height: 1.55;
    }
    .kb-auth-card.kb-auth-friendly {
        padding: 2rem 2rem 1.75rem;
        border-radius: 20px;
    }
    @media (max-width: 575.98px) {
        .kb-auth-wrapper.kb-auth-friendly-wrap {
            padding: 0.75rem;
            align-items: flex-start;
        }
        .kb-auth-card.kb-auth-friendly {
            padding: 1.35rem 1.1rem 1.25rem;
            border-radius: 16px;
        }
    }
    .kb-auth-card.kb-auth-friendly > .alert {
        font-size: 1rem;
        border-radius: 12px;
        padding: 0.85rem 1rem;
    }

    /* Judul */
    .kb-friendly .kb-f-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.35rem;
        line-height: 1.3;
    }
    .kb-friendly .kb-f-subtitle {
        font-size: 1rem;
        color: #475569;
        margin-bottom: 1.5rem;
    }

    /* Label & Input */
    .kb-friendly .form-label {
        font-size: 1rem;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 0.4rem;
    }
    .kb-friendly .form-label .kb-req {
        color: #dc2626;
        font-weight: 700;
    }
    .kb-friendly .form-label .kb-opt {
        font-weight: 500;
        color: #64748b;
        font-size: 0.875rem;
    }
    .kb-friendly .form-control,
    .kb-friendly .form-select {
        font-size: 1.0625rem;
        min-height: 52px;
        padding: 0.7rem 0.95rem;
        border: 1.5px solid #94a3b8;
        border-radius: 12px;
        color: #0f172a;
        background-color: #ffffff;
    }
    .kb-friendly .form-select {
        padding-right: 2.5rem;
        background-position: right 0.9rem center;
    }
    .kb-friendly textarea.form-control {
        min-height: 96px;
    }
    .kb-friendly .form-control::placeholder {
        color: #94a3b8;
    }
    .kb-friendly .form-control:focus,
    .kb-friendly .form-select:focus {
        border-color: #134e4a;
        box-shadow: 0 0 0 4px rgba(19, 78, 74, 0.18);
    }
    .kb-friendly .form-control.is-invalid,
    .kb-friendly .form-select.is-invalid {
        border-color: #dc2626;
    }
    .kb-friendly .form-control.is-valid {
        border-color: #16a34a;
    }
    .kb-friendly .form-text,
    .kb-friendly .invalid-feedback {
        font-size: 0.9rem !important;
        margin-top: 0.35rem;
    }
    .kb-friendly .invalid-feedback {
        font-weight: 500;
    }

    /* Input dengan ikon */
    .kb-friendly .kb-f-icon-input {
        position: relative;
    }
    .kb-friendly .kb-f-icon-input > .bi {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.2rem;
        color: #64748b;
        pointer-events: none;
        z-index: 5;
    }
    .kb-friendly .kb-f-icon-input > .form-control {
        padding-left: 2.85rem;
    }
    .kb-friendly .kb-f-icon-input .kb-f-eye {
        position: absolute;
        right: 0.4rem;
        top: 50%;
        transform: translateY(-50%);
        z-index: 5;
        border: 0;
        background: #f1f5f9;
        color: #334155;
        border-radius: 9px;
        padding: 0.45rem 0.75rem;
        font-size: 0.95rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .kb-friendly .kb-f-icon-input .kb-f-eye:hover {
        background: #e2e8f0;
    }
    .kb-friendly .kb-f-icon-input.has-eye > .form-control {
        padding-right: 6.6rem;
    }

    /* Checkbox */
    .kb-friendly .kb-f-check {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        font-size: 1rem;
        cursor: pointer;
        user-select: none;
    }
    .kb-friendly .kb-f-check input {
        width: 1.35rem;
        height: 1.35rem;
        margin: 0;
        accent-color: #134e4a;
        cursor: pointer;
        flex-shrink: 0;
    }

    /* Tombol */
    .kb-friendly .kb-f-btn {
        min-height: 56px;
        font-size: 1.125rem;
        font-weight: 700;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        letter-spacing: 0.01em;
    }
    .kb-friendly .kb-f-btn .bi {
        font-size: 1.3rem;
    }
    .kb-friendly .kb-f-btn-secondary {
        min-height: 52px;
        font-size: 1.0625rem;
        font-weight: 600;
        border-radius: 14px;
        border-width: 1.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    .kb-friendly a.kb-f-link {
        font-size: 1rem;
        font-weight: 600;
        color: #0f766e;
        text-decoration: none;
    }
    .kb-friendly a.kb-f-link:hover {
        text-decoration: underline;
    }

    /* Kotak ajakan */
    .kb-friendly .kb-f-cta {
        background: #f0fdfa;
        border: 1.5px solid #99f6e4;
        border-radius: 16px;
        padding: 1.1rem;
    }
    .kb-friendly .kb-f-cta-title {
        font-size: 1.0625rem;
        font-weight: 700;
        color: #134e4a;
        margin-bottom: 0.2rem;
    }
    .kb-friendly .kb-f-cta-text {
        font-size: 0.95rem;
        color: #475569;
        margin-bottom: 0.85rem;
    }

    /* Bagian bernomor (langkah) */
    .kb-friendly .kb-f-section {
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem;
        margin-bottom: 1.1rem;
        background: #ffffff;
    }
    @media (max-width: 575.98px) {
        .kb-friendly .kb-f-section {
            padding: 1rem 0.9rem;
        }
    }
    .kb-friendly .kb-f-section-head {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        margin-bottom: 1.1rem;
        padding-bottom: 0.85rem;
        border-bottom: 1.5px dashed #e2e8f0;
    }
    .kb-friendly .kb-f-step {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #134e4a;
        color: #ffffff;
        font-size: 1.2rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .kb-friendly .kb-f-section-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.25;
    }
    .kb-friendly .kb-f-section-desc {
        font-size: 0.92rem;
        color: #64748b;
        margin: 0.15rem 0 0;
    }

    /* Langkah ringkas di atas */
    .kb-friendly .kb-f-steps-info {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.5rem;
        margin-bottom: 1.25rem;
    }
    .kb-friendly .kb-f-steps-info span {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.5rem 0.65rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: #334155;
        text-align: center;
        line-height: 1.25;
    }
    .kb-friendly .kb-f-steps-info b {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #134e4a;
        color: #fff;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    @media (max-width: 575.98px) {
        .kb-friendly .kb-f-steps-info {
            gap: 0.4rem;
        }
        .kb-friendly .kb-f-steps-info span {
            flex-direction: column;
            gap: 0.3rem;
            padding: 0.55rem 0.35rem;
            font-size: 0.82rem;
        }
    }

    /* Kotak unggah berkas */
    .kb-friendly .kb-f-upload {
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        border: 2px dashed #94a3b8;
        border-radius: 14px;
        padding: 0.9rem 1rem;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.15s ease;
        min-height: 76px;
        margin: 0;
    }
    .kb-friendly .kb-f-upload:hover {
        border-color: #134e4a;
        background: #f0fdfa;
    }
    .kb-friendly .kb-f-upload input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
        height: 100%;
    }
    .kb-friendly .kb-f-upload-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: #e2e8f0;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .kb-friendly .kb-f-upload-text {
        min-width: 0;
        flex: 1 1 0%;
    }
    .kb-friendly .kb-f-upload-title {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        display: block;
    }
    .kb-friendly .kb-f-upload-hint {
        font-size: 0.88rem;
        color: #64748b;
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .kb-friendly .kb-f-upload.is-filled {
        border-style: solid;
        border-color: #16a34a;
        background: #f0fdf4;
    }
    .kb-friendly .kb-f-upload.is-filled .kb-f-upload-icon {
        background: #16a34a;
        color: #ffffff;
    }
    .kb-friendly .kb-f-upload.is-filled .kb-f-upload-hint {
        color: #15803d;
        font-weight: 600;
    }
    .kb-friendly .kb-f-upload.is-error {
        border-color: #dc2626;
        background: #fef2f2;
    }

    /* Chip trayek lebih besar */
    .kb-friendly .kb-route-chip {
        font-size: 1rem;
        padding: 0.6rem 1.1rem;
        border-width: 1.5px;
        min-height: 48px;
    }
    .kb-friendly .kb-route-chip input[type="checkbox"] {
        width: 20px;
        height: 20px;
    }
</style>
@endpush
@endonce
