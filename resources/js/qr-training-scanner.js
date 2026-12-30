import jsQR from 'jsqr';

function extractTrainingCode(rawText) {
    const text = (rawText || '').trim();
    if (!text) return null;

    // 1. Jika QR berupa URL seperti https://.../bimtek-saya?code=ABCDEF
    try {
        const parsed = new URL(text);
        const param = parsed.searchParams.get('code');
        if (param && /^[A-Za-z0-9]{4,12}$/.test(param.trim())) {
            return param.trim().toUpperCase();
        }
    } catch {
        // Bukan URL, lanjut cek pola teks
    }

    // 2. Fallback regex query ?code=...
    const queryMatch = text.match(/[?&]code=([A-Za-z0-9]{4,12})/i);
    if (queryMatch) {
        return queryMatch[1].toUpperCase();
    }

    // 3. Jika QR berisi kode 6 karakter polos
    if (/^[A-Za-z0-9]{4,12}$/.test(text)) {
        return text.toUpperCase();
    }

    return null;
}

export function initTrainingQrScanner() {
    const startBtn = document.getElementById('kbStartQrScanBtn');
    const stopBtn = document.getElementById('kbStopQrScanBtn');
    const stageWrap = document.getElementById('kbQrScannerWrap');
    const videoEl = document.getElementById('kbQrVideo');
    const statusEl = document.getElementById('kbQrScanStatus');
    const codeInput = document.getElementById('kbTrainingCodeInput');
    const form = document.getElementById('kbTrainingCheckinForm');

    if (!startBtn || !stageWrap || !videoEl || !codeInput || !form) return;

    let stream = null;
    let rafId = null;
    let scanning = false;
    let lastTick = 0;

    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let nativeDetector = null;
    if (typeof window.BarcodeDetector === 'function') {
        try {
            nativeDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
        } catch {
            nativeDetector = null;
        }
    }

    const setStatus = (msg, tone = 'muted') => {
        if (!statusEl) return;
        statusEl.className = `small mt-2 text-${tone}`;
        statusEl.textContent = msg;
    };

    const stopScanner = () => {
        scanning = false;
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        videoEl.srcObject = null;
        stageWrap.classList.add('d-none');
        startBtn.classList.remove('d-none');
    };

    const onCodeDetected = (code) => {
        stopScanner();
        codeInput.value = code;
        setStatus(`QR terbaca (${code})! Mencatat kehadiran...`, 'success');
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    const scanLoop = async (ts) => {
        if (!scanning) return;

        // Batasi pemindaian ~6 fps agar baterai HP & CPU tetap hemat
        if (ts - lastTick >= 160 && videoEl.readyState >= videoEl.HAVE_ENOUGH_DATA && videoEl.videoWidth > 0) {
            lastTick = ts;

            try {
                // 1. Coba BarcodeDetector bawaan Chrome/Android dulu (sangat cepat)
                if (nativeDetector) {
                    const barcodes = await nativeDetector.detect(videoEl);
                    for (const b of barcodes) {
                        const extracted = extractTrainingCode(b.rawValue);
                        if (extracted) {
                            onCodeDetected(extracted);
                            return;
                        }
                    }
                }

                // 2. Fallback universal jsQR (iOS Safari, Firefox, dll.)
                if (ctx) {
                    const scale = Math.min(1, 640 / Math.max(videoEl.videoWidth, videoEl.videoHeight));
                    const w = Math.max(1, Math.round(videoEl.videoWidth * scale));
                    const h = Math.max(1, Math.round(videoEl.videoHeight * scale));
                    if (canvas.width !== w || canvas.height !== h) {
                        canvas.width = w;
                        canvas.height = h;
                    }
                    ctx.drawImage(videoEl, 0, 0, w, h);
                    const imgData = ctx.getImageData(0, 0, w, h);
                    const decoded = jsQR(imgData.data, w, h, { inversionAttempts: 'dontInvert' });
                    if (decoded?.data) {
                        const extracted = extractTrainingCode(decoded.data);
                        if (extracted) {
                            onCodeDetected(extracted);
                            return;
                        }
                    }
                }
            } catch {
                // Abaikan error frame tunggal, lanjutkan frame berikutnya
            }
        }

        if (scanning) {
            rafId = requestAnimationFrame(scanLoop);
        }
    };

    startBtn.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Browser tidak mendukung akses kamera. Silakan ketik kode 6 digit secara manual.', 'danger');
            return;
        }

        stageWrap.classList.remove('d-none');
        startBtn.classList.add('d-none');
        setStatus('Membuka kamera belakang...', 'muted');

        try {
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false,
                });
            } catch {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }

            videoEl.srcObject = stream;
            await videoEl.play();
            scanning = true;
            lastTick = 0;
            setStatus('Arahkan kamera ke QR Code Bimtek pada layar Admin/Proyektor...', 'primary');
            rafId = requestAnimationFrame(scanLoop);
        } catch {
            stopScanner();
            setStatus('Izin kamera ditolak atau kamera tidak tersedia. Pastikan izin kamera aktif atau masukkan kode 6 digit secara manual.', 'danger');
        }
    });

    stopBtn?.addEventListener('click', () => {
        stopScanner();
        setStatus('', 'muted');
    });

    window.addEventListener('pagehide', stopScanner);
}
