/**
 * Client-side automatic photo optimizer for multipart upload forms.
 * - Compresses large camera photos (JPG/PNG/WebP) via HTML5 Canvas to crisp HD JPEG
 *   (max 1600px longest side, ~200-450 KB) so 6-document uploads from smartphones
 *   never trigger HTTP 413 Content Too Large and upload quickly over mobile data.
 * - Leaves PDF and non-image files untouched.
 */

const MAX_DIMENSION = 1600;
const COMPRESS_THRESHOLD_BYTES = 450 * 1024; // 450 KB
const TARGET_MAX_BYTES = 650 * 1024; // 650 KB
const SAFE_TOTAL_FORM_BYTES = 7.2 * 1024 * 1024; // Safe under default PHP 8M post_max_size

function formatBytes(bytes) {
    if (bytes >= 1024 * 1024) {
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }
    return Math.max(1, Math.round(bytes / 1024)) + ' KB';
}

function isCompressibleImage(file) {
    if (!file) return false;
    const type = (file.type || '').toLowerCase();
    if (type === 'image/svg+xml' || type === 'image/gif') return false;
    if (type.startsWith('image/')) return true;
    return /\.(jpe?g|png|webp|bmp)$/i.test(file.name || '');
}

function loadImageElement(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = (err) => {
            URL.revokeObjectURL(url);
            reject(err);
        };
        img.src = url;
    });
}

function canvasToBlob(canvas, quality) {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), 'image/jpeg', quality);
    });
}

async function compressImageFile(file) {
    if (!isCompressibleImage(file)) {
        return { file, compressed: false };
    }

    let source;
    let width;
    let height;
    let closeSource = () => {};

    try {
        if (typeof createImageBitmap === 'function') {
            try {
                const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
                source = bitmap;
                width = bitmap.width;
                height = bitmap.height;
                closeSource = () => bitmap.close?.();
            } catch {
                const img = await loadImageElement(file);
                source = img;
                width = img.naturalWidth || img.width;
                height = img.naturalHeight || img.height;
            }
        } else {
            const img = await loadImageElement(file);
            source = img;
            width = img.naturalWidth || img.width;
            height = img.naturalHeight || img.height;
        }

        const longestSide = Math.max(width, height);
        const needsResize = longestSide > MAX_DIMENSION;
        const needsReencode = file.size > COMPRESS_THRESHOLD_BYTES;

        if (!needsResize && !needsReencode) {
            closeSource();
            return { file, compressed: false };
        }

        const scale = needsResize ? MAX_DIMENSION / longestSide : 1;
        const targetW = Math.max(1, Math.round(width * scale));
        const targetH = Math.max(1, Math.round(height * scale));

        const canvas = document.createElement('canvas');
        canvas.width = targetW;
        canvas.height = targetH;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            closeSource();
            return { file, compressed: false };
        }

        // White background in case source PNG has transparency
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, targetW, targetH);
        ctx.drawImage(source, 0, 0, targetW, targetH);
        closeSource();

        let blob = await canvasToBlob(canvas, 0.82);
        if (blob && blob.size > TARGET_MAX_BYTES) {
            const secondPass = await canvasToBlob(canvas, 0.68);
            if (secondPass && secondPass.size < blob.size) {
                blob = secondPass;
            }
        }

        if (!blob || blob.size >= file.size) {
            return { file, compressed: false };
        }

        const baseName = (file.name || 'dokumen').replace(/\.[^.]+$/, '');
        const optimizedFile = new File([blob], `${baseName}.jpg`, {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });

        return {
            file: optimizedFile,
            compressed: true,
            originalSize: file.size,
            newSize: optimizedFile.size,
        };
    } catch {
        closeSource();
        return { file, compressed: false };
    }
}

function getOrCreateNote(input) {
    const existing = input.parentElement?.querySelector('.kb-upload-opt-note');
    if (existing) return existing;
    const note = document.createElement('div');
    note.className = 'kb-upload-opt-note form-text small mt-1';
    input.insertAdjacentElement('afterend', note);
    return note;
}

function getOrCreateFormAlert(form) {
    const existing = form.querySelector('.kb-upload-size-alert');
    if (existing) return existing;
    const alert = document.createElement('div');
    alert.className = 'kb-upload-size-alert alert alert-danger small mt-2 mb-2 py-2';
    alert.hidden = true;
    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitBtn) {
        submitBtn.insertAdjacentElement('beforebegin', alert);
    } else {
        form.appendChild(alert);
    }
    return alert;
}

export function initImageUploadOptimizer() {
    if (typeof DataTransfer === 'undefined') return;

    const multipartForms = document.querySelectorAll('form[enctype="multipart/form-data"]');
    multipartForms.forEach((form) => {
        if (form.dataset.kbOptimizerBound === '1') return;
        form.dataset.kbOptimizerBound = '1';

        const pendingMap = new Map();
        const fileInputs = form.querySelectorAll('input[type="file"]');

        fileInputs.forEach((input) => {
            if (input.dataset.noOptimize === '1') return;

            input.addEventListener('change', () => {
                const rawFiles = Array.from(input.files || []);
                const note = getOrCreateNote(input);

                if (rawFiles.length === 0) {
                    note.textContent = '';
                    pendingMap.delete(input);
                    return;
                }

                const hasCompressible = rawFiles.some((f) => isCompressibleImage(f) && f.size > COMPRESS_THRESHOLD_BYTES);
                if (hasCompressible) {
                    note.className = 'kb-upload-opt-note form-text small mt-1 text-muted';
                    note.textContent = 'Mengoptimalkan ukuran foto...';
                } else {
                    note.textContent = '';
                }

                const task = (async () => {
                    const dt = new DataTransfer();
                    let savedCount = 0;
                    let totalBefore = 0;
                    let totalAfter = 0;

                    for (const file of rawFiles) {
                        const result = await compressImageFile(file);
                        dt.items.add(result.file);
                        if (result.compressed) {
                            savedCount += 1;
                            totalBefore += result.originalSize;
                            totalAfter += result.newSize;
                        }
                    }

                    if (savedCount > 0) {
                        input.files = dt.files;
                        note.className = 'kb-upload-opt-note form-text small mt-1 text-success';
                        note.textContent = `Foto dioptimalkan: ${formatBytes(totalBefore)} → ${formatBytes(totalAfter)}`;
                    } else if (hasCompressible) {
                        note.textContent = '';
                    }
                })().finally(() => {
                    if (pendingMap.get(input) === task) {
                        pendingMap.delete(input);
                    }
                });

                pendingMap.set(input, task);
            });
        });

        form.addEventListener('submit', async (event) => {
            if (form.dataset.kbSubmitting === '1') return;

            const alertEl = getOrCreateFormAlert(form);
            alertEl.hidden = true;

            if (pendingMap.size > 0) {
                event.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                const prevHtml = submitBtn ? submitBtn.innerHTML : null;
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Mengoptimalkan foto...';
                }

                try {
                    await Promise.all(Array.from(pendingMap.values()));
                } finally {
                    if (submitBtn && prevHtml !== null) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = prevHtml;
                    }
                }

                form.requestSubmit ? form.requestSubmit() : form.submit();
                return;
            }

            let totalBytes = 0;
            fileInputs.forEach((input) => {
                Array.from(input.files || []).forEach((f) => {
                    totalBytes += f.size || 0;
                });
            });

            if (totalBytes > SAFE_TOTAL_FORM_BYTES) {
                event.preventDefault();
                alertEl.textContent =
                    `Total ukuran seluruh berkas (${formatBytes(totalBytes)}) melebihi batas pengiriman sekali kirim (7 MB). ` +
                    'Jika ada berkas PDF yang besar, mohon perkecil ukurannya atau unggah dalam bentuk foto JPG/PNG.';
                alertEl.hidden = false;
                alertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            form.dataset.kbSubmitting = '1';
        });
    });
}
