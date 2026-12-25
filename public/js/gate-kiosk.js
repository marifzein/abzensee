(() => {
    const root = document.getElementById('kiosk-root');
    if (!root) return;

    const scanUrl = root.dataset.scanUrl;
    const syncUrl = root.dataset.syncUrl;
    const gateSelect = document.getElementById('gate-select');
    const qrInput = document.getElementById('qr-input');
    const scanForm = document.getElementById('scan-form');
    const feedbackBox = document.getElementById('kiosk-feedback');
    const feedbackStatus = document.getElementById('feedback-status');
    const feedbackName = document.getElementById('feedback-name');
    const feedbackMeta = document.getElementById('feedback-meta');
    const networkStatus = document.getElementById('network-status');
    const queueCountEl = document.getElementById('queue-count');
    const syncBtn = document.getElementById('sync-now-btn');
    const recentBody = document.getElementById('recent-scans-body');
    const displayLink = document.getElementById('open-display-link');
    const cameraToggleBtn = document.getElementById('camera-toggle-btn');
    const cameraPanel = document.getElementById('camera-panel');
    const cameraSelect = document.getElementById('camera-select');
    const cameraStatus = document.getElementById('camera-status');
    const cameraError = document.getElementById('camera-error');
    const cameraPreview = document.getElementById('camera-preview');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const debounceMs = Number(root.dataset.debounceSeconds || 5) * 1000;
    const channel = typeof BroadcastChannel !== 'undefined'
        ? new BroadcastChannel('min_attendance_display')
        : null;

    const recentDebounce = new Map();
    const DB_NAME = 'min_attendance_db';
    const STORE_NAME = 'scan_queue';
    let isSyncing = false;

    function openQueueDb() {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'client_event_id' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function enqueueOfflineScan(item) {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).put(item);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function getQueuedScans(limit = 50) {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).getAll(null, limit);
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function countQueuedScans() {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).count();
            req.onsuccess = () => resolve(req.result || 0);
            req.onerror = () => reject(req.error);
        });
    }

    async function removeQueuedScans(ids) {
        if (!ids.length) return;
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);
            ids.forEach((id) => store.delete(id));
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function refreshQueueIndicator() {
        try {
            const count = await countQueuedScans();
            queueCountEl.textContent = String(count);
            syncBtn.disabled = count === 0 || !navigator.onLine || isSyncing;
        } catch {
            queueCountEl.textContent = '0';
        }
    }

    function updateNetworkIndicator() {
        if (navigator.onLine) {
            networkStatus.textContent = 'Online';
            networkStatus.className = 'status-text status-hadir';
        } else {
            networkStatus.textContent = 'Offline (Antrean IndexedDB aktif)';
            networkStatus.className = 'status-text status-terlambat';
        }
        refreshQueueIndicator();
    }

    function currentGateId() {
        return Number(gateSelect?.value || root.dataset.gateId || 0);
    }

    function currentGateCode() {
        const selected = gateSelect?.selectedOptions?.[0];
        return selected?.dataset?.code || root.dataset.gateCode || '';
    }

    function currentGateName() {
        const selected = gateSelect?.selectedOptions?.[0];
        return selected?.textContent?.trim() || root.dataset.gateName || '';
    }

    function generateUuid() {
        if (crypto?.randomUUID) return crypto.randomUUID();
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            const v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function localIsoTimestamp() {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    }

    function renderFeedback({ outcome, title, meta, statusLabel }) {
        feedbackBox.classList.remove('is-hadir', 'is-terlambat', 'is-error');
        feedbackStatus.className = 'kiosk-status-label';

        if (outcome === 'hadir') {
            feedbackBox.classList.add('is-hadir');
            feedbackStatus.classList.add('status-hadir');
        } else if (outcome === 'terlambat' || outcome === 'sudah_absen' || outcome === 'offline') {
            feedbackBox.classList.add('is-terlambat');
            feedbackStatus.classList.add('status-terlambat');
        } else {
            feedbackBox.classList.add('is-error');
            feedbackStatus.classList.add('status-error');
        }

        feedbackStatus.textContent = statusLabel;
        feedbackName.textContent = title;
        feedbackMeta.textContent = meta;
    }

    function prependRecentRow(data) {
        if (!recentBody || !data.student) return;
        const emptyRow = recentBody.querySelector('[data-empty-row]');
        if (emptyRow) emptyRow.remove();

        const tr = document.createElement('tr');
        const statusClass = data.outcome === 'hadir' ? 'status-hadir' : 'status-terlambat';
        const outcomeText = data.outcome === 'sudah_absen'
            ? `Sudah Absen (${data.status_label})`
            : (data.status_label || data.outcome);

        tr.innerHTML = `
            <td class="tabular-nums">${escapeHtml(data.scanned_at || '-')}</td>
            <td>${escapeHtml(data.student.name)}</td>
            <td class="tabular-nums">${escapeHtml(data.student.classroom)}</td>
            <td><span class="status-text ${statusClass}">${escapeHtml(outcomeText)}</span></td>
        `;
        recentBody.prepend(tr);

        while (recentBody.children.length > 10) {
            recentBody.lastElementChild.remove();
        }
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function broadcastToDisplay(payload) {
        if (!channel) return;
        channel.postMessage({
            gate_code: currentGateCode(),
            gate_name: currentGateName(),
            ...payload,
        });
    }

    async function submitScan(qrToken) {
        const token = qrToken.trim();
        const gateId = currentGateId();
        if (!token || !gateId) return;

        const debounceKey = `${gateId}:${token}`;
        const nowMs = Date.now();
        if (recentDebounce.has(debounceKey) && nowMs - recentDebounce.get(debounceKey) < debounceMs) {
            return;
        }
        recentDebounce.set(debounceKey, nowMs);

        const payload = {
            client_event_id: generateUuid(),
            qr_token: token,
            gate_id: gateId,
            scanned_at: localIsoTimestamp(),
        };

        if (!navigator.onLine) {
            await handleOfflineFallback(payload);
            return;
        }

        try {
            const response = await fetch(scanUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            if (response.ok) {
                const labelMap = {
                    hadir: 'HADIR',
                    terlambat: 'TERLAMBAT',
                    sudah_absen: 'SUDAH ABSEN',
                };
                renderFeedback({
                    outcome: data.outcome,
                    statusLabel: labelMap[data.outcome] || 'TERCATAT',
                    title: data.student.name,
                    meta: `Kelas ${data.student.classroom} · ${data.scanned_at} WIB · ${data.message}`,
                });
                prependRecentRow(data);
                broadcastToDisplay(data);
            } else if (response.status === 404) {
                const unknownPayload = {
                    outcome: 'tidak_dikenal',
                    student: { name: 'Kartu Tidak Dikenal', classroom: '-' },
                    scanned_at: data.scanned_at || payload.scanned_at.slice(11),
                    message: data.message || 'Kartu QR tidak terdaftar.',
                };
                renderFeedback({
                    outcome: 'tidak_dikenal',
                    statusLabel: 'TIDAK DIKENAL',
                    title: 'Kartu Tidak Dikenal',
                    meta: unknownPayload.message,
                });
                broadcastToDisplay(unknownPayload);
            } else {
                renderFeedback({
                    outcome: 'error',
                    statusLabel: 'GAGAL',
                    title: 'Gagal Memproses Scan',
                    meta: data.message || `HTTP ${response.status}`,
                });
            }
        } catch {
            await handleOfflineFallback(payload);
        }
    }

    async function handleOfflineFallback(payload) {
        await enqueueOfflineScan(payload);
        await refreshQueueIndicator();
        const timeOnly = payload.scanned_at.slice(11);
        renderFeedback({
            outcome: 'offline',
            statusLabel: 'TERSIMPAN OFFLINE',
            title: 'Antrean Lokal IndexedDB',
            meta: `Scan pukul ${timeOnly} WIB disimpan dan akan disinkronkan otomatis saat online.`,
        });
        broadcastToDisplay({
            outcome: 'hadir',
            student: { name: 'Tersimpan Offline', classroom: 'Menunggu Sinkronisasi' },
            scanned_at: timeOnly,
            message: 'Data disimpan di antrean gerbang.',
        });
    }

    async function syncOfflineQueue() {
        if (isSyncing || !navigator.onLine) return;
        isSyncing = true;
        await refreshQueueIndicator();

        try {
            while (navigator.onLine) {
                const batch = await getQueuedScans(50);
                if (!batch.length) break;

                const response = await fetch(syncUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ items: batch }),
                });

                if (!response.ok) break;

                const data = await response.json();
                const processedIds = (data.results || []).map((r) => r.client_event_id).filter(Boolean);
                if (!processedIds.length) break;

                await removeQueuedScans(processedIds);
            }
        } finally {
            isSyncing = false;
            await refreshQueueIndicator();
        }
    }

    scanForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        const value = qrInput.value;
        qrInput.value = '';
        submitScan(value);
        qrInput.focus();
    });

    gateSelect?.addEventListener('change', () => {
        const code = currentGateCode();
        if (displayLink && code) {
            displayLink.href = `/display/${encodeURIComponent(code)}`;
        }
        qrInput?.focus();
    });

    syncBtn?.addEventListener('click', () => {
        syncOfflineQueue();
        qrInput?.focus();
    });

    document.addEventListener('click', (event) => {
        const tag = event.target?.tagName;
        if (tag !== 'SELECT' && tag !== 'OPTION' && tag !== 'BUTTON' && tag !== 'A') {
            qrInput?.focus();
        }
    });

    window.addEventListener('online', () => {
        updateNetworkIndicator();
        syncOfflineQueue();
    });
    window.addEventListener('offline', updateNetworkIndicator);

    // --- Optional Trial Mode: Kamera QR (Zero-CDN BarcodeDetector) ---
    let cameraStream = null;
    let cameraActive = false;
    let cameraRafId = null;
    let barcodeDetector = null;
    let lastDetectAt = 0;

    function showCameraError(message) {
        if (!cameraError) return;
        cameraError.textContent = message;
        cameraError.hidden = false;
        if (cameraStatus) {
            cameraStatus.textContent = 'Fallback ke input manual / USB HID';
        }
    }

    function clearCameraError() {
        if (!cameraError) return;
        cameraError.textContent = '';
        cameraError.hidden = true;
    }

    function stopCameraStreamOnly() {
        if (cameraRafId) {
            cancelAnimationFrame(cameraRafId);
            cameraRafId = null;
        }
        if (cameraStream) {
            cameraStream.getTracks().forEach((track) => track.stop());
            cameraStream = null;
        }
        if (cameraPreview) {
            cameraPreview.srcObject = null;
        }
    }

    function stopCamera() {
        cameraActive = false;
        stopCameraStreamOnly();
        if (cameraPanel) cameraPanel.hidden = true;
        if (cameraToggleBtn) cameraToggleBtn.textContent = 'Kamera QR: Mulai';
        if (cameraStatus) cameraStatus.textContent = 'Kamera nonaktif';
        qrInput?.focus();
    }

    async function populateCameraDevices(activeDeviceId = null) {
        if (!cameraSelect || !navigator.mediaDevices?.enumerateDevices) return;
        const devices = await navigator.mediaDevices.enumerateDevices();
        const videoDevices = devices.filter((d) => d.kind === 'videoinput');

        cameraSelect.innerHTML = '';
        if (!videoDevices.length) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Kamera tidak ditemukan';
            cameraSelect.appendChild(opt);
            cameraSelect.disabled = true;
            return;
        }

        videoDevices.forEach((device, idx) => {
            const opt = document.createElement('option');
            opt.value = device.deviceId;
            opt.textContent = device.label || `Kamera ${idx + 1}`;
            if (activeDeviceId && device.deviceId === activeDeviceId) {
                opt.selected = true;
            }
            cameraSelect.appendChild(opt);
        });
        cameraSelect.disabled = false;
    }

    async function detectFrame(timestamp) {
        if (!cameraActive || !barcodeDetector || !cameraPreview) return;

        if (timestamp - lastDetectAt >= 150 && cameraPreview.readyState >= 2) {
            lastDetectAt = timestamp;
            try {
                const barcodes = await barcodeDetector.detect(cameraPreview);
                const rawValue = barcodes?.[0]?.rawValue?.trim();
                if (rawValue && qrInput && scanForm) {
                    qrInput.value = rawValue;
                    scanForm.dispatchEvent(new Event('submit', { cancelable: true }));
                }
            } catch {
                // Abaikan error decode per frame dan lanjutkan pemindaian.
            }
        }

        cameraRafId = requestAnimationFrame(detectFrame);
    }

    async function startCamera(deviceId = null) {
        if (!cameraPanel || !cameraToggleBtn) return;

        cameraPanel.hidden = false;
        clearCameraError();

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showCameraError('Kamera tidak tersedia (memerlukan HTTPS atau localhost yang diizinkan). Silakan gunakan input manual / USB HID.');
            qrInput?.focus();
            return;
        }

        if (typeof BarcodeDetector === 'undefined') {
            showCameraError('Browser ini tidak mendukung BarcodeDetector API untuk decode QR lokal tanpa CDN. Gunakan Chrome/Edge terbaru atau kembali ke mode USB HID.');
            qrInput?.focus();
            return;
        }

        try {
            const formats = await BarcodeDetector.getSupportedFormats();
            if (!formats.includes('qr_code')) {
                showCameraError('Format qr_code tidak didukung oleh BarcodeDetector pada browser ini. Gunakan input manual / USB HID.');
                qrInput?.focus();
                return;
            }

            barcodeDetector = new BarcodeDetector({ formats: ['qr_code'] });
            stopCameraStreamOnly();

            const constraints = {
                video: deviceId ? { deviceId: { exact: deviceId } } : { facingMode: 'environment' },
                audio: false,
            };

            cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
            if (cameraPreview) {
                cameraPreview.srcObject = cameraStream;
            }

            const currentTrack = cameraStream.getVideoTracks()[0];
            const currentSettings = currentTrack?.getSettings?.() || {};
            await populateCameraDevices(deviceId || currentSettings.deviceId || null);

            cameraActive = true;
            cameraToggleBtn.textContent = 'Kamera QR: Stop';
            if (cameraStatus) {
                cameraStatus.textContent = 'Memindai QR dari kamera...';
            }
            cameraRafId = requestAnimationFrame(detectFrame);
        } catch (err) {
            stopCameraStreamOnly();
            cameraActive = false;
            cameraToggleBtn.textContent = 'Kamera QR: Mulai';

            if (err?.name === 'NotAllowedError' || err?.name === 'PermissionDeniedError') {
                showCameraError('Izin kamera ditolak oleh browser. Aktifkan izin kamera atau lanjutkan dengan input manual / USB HID.');
            } else if (err?.name === 'NotFoundError' || err?.name === 'DevicesNotFoundError') {
                showCameraError('Perangkat kamera tidak ditemukan. Pastikan Iriun Webcam / OBS Virtual Camera aktif atau gunakan USB HID.');
            } else {
                showCameraError(`Gagal membuka kamera (${err?.message || 'error tidak diketahui'}). Gunakan input manual / USB HID.`);
            }
            qrInput?.focus();
        }
    }

    cameraToggleBtn?.addEventListener('click', () => {
        if (cameraActive || (cameraPanel && !cameraPanel.hidden)) {
            stopCamera();
        } else {
            startCamera(cameraSelect?.value || null);
        }
    });

    cameraSelect?.addEventListener('change', () => {
        if (cameraSelect.value) {
            startCamera(cameraSelect.value);
        }
    });

    window.addEventListener('beforeunload', stopCameraStreamOnly);

    updateNetworkIndicator();
    if (navigator.onLine) {
        syncOfflineQueue();
    }
    qrInput?.focus();
})();
