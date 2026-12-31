<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gerbang {{ $gate->name }}</title>
    <style>
        :root {
            --bg: #f4f5f3;
            --surface: #ffffff;
            --ink: #0f172a;
            --muted: #475569;
            --subtle: #64748b;
            --border: #e2e8f0;
            --hadir: #15803d;
            --terlambat: #d97706;
            --error: #dc2626;
            --sudah-absen: #0284c7;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--ink);
            font-family: system-ui, -apple-system, sans-serif;
            display: flex;
            flex-direction: column;
        }
        .combo-header, .combo-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.9rem 1.75rem;
            font-size: 0.875rem;
            color: var(--muted);
        }
        .combo-main {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 0.75rem 1.75rem;
        }
        .display-photo-card {
            width: min(1160px, 100%);
            background: var(--surface);
            border-radius: 24px;
            border-left: 8px solid var(--hadir);
            padding: 2.25rem 2.5rem;
            display: grid;
            grid-template-columns: 1.25fr 0.75fr;
            gap: 2.5rem;
            align-items: center;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .display-photo-card.is-terlambat { border-left-color: var(--terlambat); }
        .display-photo-card.is-error { border-left-color: var(--error); }
        .clock { font-size: clamp(3rem, 6vw, 5.25rem); font-weight: 800; letter-spacing: -0.03em; line-height: 1; }
        .status-label { margin-top: 1.25rem; font-size: 0.95rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--hadir); }
        .display-photo-card.is-terlambat .status-label { color: var(--terlambat); }
        .display-photo-card.is-error .status-label { color: var(--error); }

        .display-photo-card.is-sudah-absen { border-left-color: var(--sudah-absen); }
        .display-photo-card.is-sudah-absen .status-label { color: var(--sudah-absen); }

        .student-name { margin: 0.35rem 0 0; font-size: clamp(2rem, 4vw, 3.25rem); font-weight: 800; }
        .student-meta { margin-top: 0.5rem; font-size: 1.125rem; color: var(--muted); }
        .display-event-photo-wrap {
            width: 100%;
            max-width: 340px;
            aspect-ratio: 3 / 4;
            max-height: 62vh;
            justify-self: end;
            border-radius: 18px;
            overflow: hidden;
            background: #eef2f6;
            display: grid;
            place-items: center;
        }
        .display-event-photo-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .photo-placeholder { font-size: 0.9rem; font-weight: 600; color: var(--subtle); text-align: center; padding: 1rem; }
        .scanner-bar {
            width: min(1160px, 100%);
            margin: 0 auto 0.75rem;
            display: flex;
            gap: 0.75rem;
            align-items: center;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 0.6rem 0.9rem;
        }
        .scanner-input {
            flex: 1;
            border: 0;
            outline: none;
            font-size: 1rem;
            background: transparent;
            color: var(--ink);
        }
        .btn {
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--ink);
            border-radius: 10px;
            padding: 0.45rem 0.85rem;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
        }
        /* .btn-primary { background: #14532d; color: #fff; border-color: #14532d; } */
        .btn-primary { background: #0369a1;; color: #fff; border-color: #0369a1;; }
        .drawer {
            position: fixed;
            top: 3.5rem;
            right: 1.75rem;
            width: 360px;
            max-height: calc(100vh - 5rem);
            overflow-y: auto;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1rem;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14);
            display: none;
            z-index: 30;
        }
        .drawer.is-open { display: block; }
        :fullscreen .hide-in-fs { display: none !important; }

        body.kiosk-lock {
            -webkit-user-select: none;
            user-select: none;
        }
        body.kiosk-lock input,
        body.kiosk-lock textarea {
            -webkit-user-select: text;
            user-select: text;
        }
    </style>
</head>
<body>
    @php
        $initialScans = collect($recentScans ?? [])->map(function ($row) {
            $student = $row->student ?? null;
            $classroom = $row->classroom ?? ($student->classroom ?? null);
            $photoPath = $student->photo_path ?? null;
            $photoUrl = $student->photo_url
                ?? ($photoPath ? \Illuminate\Support\Facades\Storage::url($photoPath) : null);

            $rawStatus = $row->status ?? 'hadir';
            $status = strtolower((string) (
                $rawStatus instanceof \BackedEnum
                    ? $rawStatus->value
                    : (is_object($rawStatus) && property_exists($rawStatus, 'value') ? $rawStatus->value : $rawStatus)
            ));

            $label = match ($status) {
                'terlambat' => 'TERLAMBAT',
                'sudah_absen', 'sudah absen' => 'SUDAH ABSEN',
                'izin' => 'IZIN',
                'sakit' => 'SAKIT',
                'alpha', 'alfa' => 'ALPHA',
                default => 'HADIR',
            };

            return [
                'status' => $status,
                'label' => $label,
                'student_name' => $student->name ?? 'Siswa',
                'class_name' => $classroom->name ?? '',
                'scanned_at' => $row->scanned_at
                    ? \Illuminate\Support\Carbon::parse($row->scanned_at)->format('H:i:s') . ' WIB'
                    : '',
                'photo_url' => $photoUrl,
            ];
        })->values();
    @endphp

    <header class="combo-header">
        <div>
            <div style="font-size:0.75rem;letter-spacing:0.08em;text-transform:uppercase;">Presensi Harian</div>
            <strong style="font-size:1.15rem;color:var(--ink);">{{ $gate->name }}</strong>
        </div>
        <div style="display:flex;align-items:center;gap:1rem;">
            <div style="text-align:right;">
                <div>Batas Masuk: <strong>{{ $gate->cutoff_time ?? '06:45' }} WIB</strong></div>
                <div id="combo-date">{{ now()->translatedFormat('l, d F Y') }}</div>
            </div>
            <button type="button" class="btn hide-in-fs" id="toggle-drawer-btn">Panel</button>
        </div>
    </header>

    <main class="combo-main">
        <section id="combo-card" class="display-photo-card">
            <div>
                <div id="combo-clock" class="clock">--:--:--</div>
                <div id="combo-status" class="status-label">Siap Scan</div>
                <h1 id="combo-name" class="kiosk-sub-heading">Dekatkan Kartu QR  ke scanner</h1>
                <div id="combo-meta" class="student-meta">Scanner USB / Kamera aktif</div>
            </div>
            <div class="display-event-photo-wrap" id="combo-photo-wrap">
                <img id="combo-photo" src="" alt="Foto Siswa" style="display:none;">
                <span id="combo-photo-placeholder" class="photo-placeholder">Menunggu Scan</span>
            </div>
        </section>
    </main>

    <form id="combo-scan-form" class="scanner-bar">
        <span id="scanner-badge" style="font-size:0.8rem;font-weight:700;color:#15803d;">SCANNER ON</span>
        <input id="qr-input" class="scanner-input" type="text" autocomplete="off" placeholder="Arahkan kartu QR ke scanner..." autofocus>
        <button type="submit" class="btn btn-primary">Proses</button>
    </form>

    <footer class="combo-footer">
        <span>Kode Gerbang: <strong>{{ $gate->code }}</strong></span>
        <div style="display:flex;gap:0.75rem;align-items:center;">
            <span id="queue-info">Antrean: 0</span>
            <button type="button" class="btn" id="fs-btn">Layar Penuh</button>
        </div>
    </footer>

    <aside id="operator-drawer" class="drawer" aria-label="Panel Operator">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
            <strong>Kontrol &amp; Riwayat</strong>
            <button type="button" class="btn" id="close-drawer-btn">Tutup</button>
        </div>

        <div style="margin-bottom:0.75rem;">
            <label for="gate-switcher" style="display:block;font-size:0.78rem;color:var(--muted);margin-bottom:0.35rem;">
                Pilih Gerbang
            </label>
            <select id="gate-switcher" class="btn" style="width:100%;">
                @foreach($gates as $item)
                    <option value="{{ route('gates.combo.kiosk', $item->code) }}" @selected($item->code === $gate->code)>
                        {{ $item->name }} ({{ $item->code }})
                    </option>
                @endforeach
            </select>
        </div>

        <div style="font-size:0.85rem;color:var(--muted);margin-bottom:0.75rem;">
            Status: <strong id="net-status">Online</strong>
        </div>

        <div style="display:flex;gap:0.5rem;margin-bottom:0.75rem;">
            <button type="button" class="btn" id="sync-btn">Sinkronkan Antrean</button>
        </div>

        <div style="font-size:0.78rem;font-weight:700;color:var(--muted);margin-bottom:0.35rem;">
            Scan Terakhir Hari Ini
        </div>
        <ul id="recent-list" style="margin:0;padding-left:1.1rem;font-size:0.85rem;"></ul>
    </aside>

    <script>
        (() => {
            const scanUrl = @json(route('gates.combo.scan', $gate->code));
            const syncUrl = @json(route('gates.combo.scan.sync', $gate->code));
            const gateCode = @json($gate->code);
            const gateId = @json($gate->id);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            

            const input = document.getElementById('qr-input');
            const form = document.getElementById('combo-scan-form');
            const drawer = document.getElementById('operator-drawer');
            const card = document.getElementById('combo-card');
            const clockEl = document.getElementById('combo-clock');
            const statusEl = document.getElementById('combo-status');
            const nameEl = document.getElementById('combo-name');
            const metaEl = document.getElementById('combo-meta');
            const photoEl = document.getElementById('combo-photo');
            const photoPlaceholder = document.getElementById('combo-photo-placeholder');
            const recentList = document.getElementById('recent-list');
            const netStatus = document.getElementById('net-status');
            const fsBtn = document.getElementById('fs-btn');
            const gateSwitcher = document.getElementById('gate-switcher');
            const syncBtn = document.getElementById('sync-btn');
            const queueInfo = document.getElementById('queue-info');

            const queueKey = `gate_combo_queue_${gateId}`;
            let recentItems = @json($initialScans);

            const loadQueue = () => {
                try {
                    const parsed = JSON.parse(localStorage.getItem(queueKey) || '[]');
                    return Array.isArray(parsed) ? parsed : [];
                } catch (_) {
                    return [];
                }
            };

            const saveQueue = (items) => {
                localStorage.setItem(queueKey, JSON.stringify(items));
                if (queueInfo) queueInfo.textContent = `Antrean: ${items.length}`;
            };

            let offlineQueue = loadQueue();
            saveQueue(offlineQueue);

            const syncFullscreenBtn = () => {
                if (fsBtn) {
                    fsBtn.textContent = document.fullscreenElement ? 'Layar Standar' : 'Layar Penuh';
                }
            };
            document.addEventListener('fullscreenchange', syncFullscreenBtn);

            const updateClock = () => {
                clockEl.textContent = new Date().toTimeString().slice(0, 8);
            };
            updateClock();
            setInterval(updateClock, 1000);

            const isDrawerOpen = () => drawer.classList.contains('is-open');
            const keepFocus = () => {
                if (!isDrawerOpen() && document.activeElement !== input) {
                    input.focus({ preventScroll: true });
                }
            };
            setInterval(keepFocus, 1500);

            const setPhoto = (url) => {
                if (url) {
                    photoEl.src = url;
                    photoEl.style.display = 'block';
                    photoPlaceholder.style.display = 'none';
                } else {
                    photoEl.removeAttribute('src');
                    photoEl.style.display = 'none';
                    photoPlaceholder.style.display = 'block';
                    photoPlaceholder.textContent = 'Tanpa Foto';
                }
            };

            photoEl.addEventListener('error', () => {
                photoEl.removeAttribute('src');
                photoEl.style.display = 'none';
                photoPlaceholder.style.display = 'block';
                photoPlaceholder.textContent = 'Foto Tidak Tersedia';
            });

            const renderRecentList = () => {
                if (!recentList) return;
                if (!recentItems.length) {
                    recentList.innerHTML = '<li style="color:var(--subtle);">Belum ada scan hari ini.</li>';
                    return;
                }
                recentList.innerHTML = recentItems.slice(0, 10).map((item) => `
                    <li style="margin-bottom:0.4rem;">
                        <strong>${item.scanned_at || '-'}</strong> — ${item.student_name}
                        <span style="color:var(--muted);">(${item.class_name || '-'} · ${item.label})</span>
                    </li>
                `).join('');
            };

            const renderResult = (payload) => {
                card.classList.remove('is-terlambat', 'is-error', 'is-sudah-absen');
                if (payload.status === 'terlambat') card.classList.add('is-terlambat');
                if (payload.status === 'error') card.classList.add('is-error');
                if (payload.status === 'sudah_absen') card.classList.add('is-sudah-absen');

                statusEl.textContent = payload.label || 'HADIR';
                nameEl.textContent = payload.student_name || 'Siswa';
                metaEl.textContent = [payload.class_name, payload.scanned_at].filter(Boolean).join(' · ');
                setPhoto(payload.photo_url || '');
            };

            const normalizeScanPayload = (raw) => {
                const src = raw?.data ?? raw ?? {};
                const student = src.student ?? {};
                const classroom = src.classroom ?? student.classroom ?? {};
                const outcome = String(src.outcome ?? raw?.outcome ?? src.status ?? raw?.status ?? 'hadir').toLowerCase();

                let status = 'hadir';
                if (outcome === 'terlambat') status = 'terlambat';
                else if (outcome === 'sudah_absen') status = 'sudah_absen';
                else if (outcome === 'error' || outcome === 'tidak_dikenal') status = 'error';

                const labelMap = {
                    terlambat: 'TERLAMBAT',
                    sudah_absen: 'SUDAH ABSEN',
                    tidak_dikenal: 'TIDAK DIKENAL',
                    error: 'ERROR',
                    hadir: 'HADIR',
                };

                const className = typeof student.classroom === 'string'
                    ? student.classroom
                    : (classroom.name ?? src.class_name ?? src.classroom_name ?? raw?.class_name ?? '');

                return {
                    status,
                    label: outcome === 'sudah_absen'
                        ? 'SUDAH ABSEN'
                        : (src.status_label ?? raw?.label ?? labelMap[outcome] ?? outcome.toUpperCase()),
                    student_name: student.name ?? src.student_name ?? raw?.student_name ?? 'Siswa',
                    class_name: className && className !== '-' ? `Kelas ${className}` : '',
                    scanned_at: src.scanned_at ? `${src.scanned_at} WIB` : (new Date().toTimeString().slice(0, 8) + ' WIB'),
                    photo_url: student.photo_url ?? src.photo_url ?? raw?.photo_url ?? '',
                };
            };

            const flushQueue = async () => {
                if (!offlineQueue.length || !navigator.onLine) return;
                const batch = offlineQueue.slice(0, 50);

                try {
                    const res = await fetch(syncUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ items: batch }),
                    });

                    if (res.status === 419) {
                        renderResult({
                            status: 'error',
                            label: 'SESI KEDALUWARSA (419)',
                            student_name: 'Memuat ulang otomatis...',
                            class_name: 'Antrean tetap aman',
                            scanned_at: new Date().toTimeString().slice(0, 8) + ' WIB',
                            photo_url: '',
                        });
                        setTimeout(() => window.location.reload(), 1200);
                        return;
                    }

                    if (!res.ok) return;
                    const data = await res.json();
                    const syncedIds = new Set((data?.results ?? []).map((r) => r.client_event_id));
                    offlineQueue = offlineQueue.filter((item) => !syncedIds.has(item.client_event_id));
                    saveQueue(offlineQueue);
                } catch (_) {
                    // Biarkan tetap di antrean jika masih offline
                }
            };

            renderRecentList();
            if (recentItems.length > 0) {
                renderResult(recentItems[0]);
            }

            document.getElementById('toggle-drawer-btn').addEventListener('click', () => {
                drawer.classList.toggle('is-open');
                if (!isDrawerOpen()) keepFocus();
            });
            document.getElementById('close-drawer-btn').addEventListener('click', () => {
                drawer.classList.remove('is-open');
                keepFocus();
            });

            gateSwitcher?.addEventListener('change', (e) => {
                if (e.target.value) window.location.href = e.target.value;
            });

            fsBtn.addEventListener('click', () => {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen?.().catch(() => {});
                } else {
                    document.exitFullscreen?.().catch(() => {});
                }
            });

            syncBtn?.addEventListener('click', flushQueue);

            const syncNet = () => {
                netStatus.textContent = navigator.onLine ? 'Online' : 'Offline';
                if (navigator.onLine) flushQueue();
            };
            window.addEventListener('online', syncNet);
            window.addEventListener('offline', syncNet);
            syncNet();

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const token = input.value.trim();
                if (!token) return;
                input.value = '';

                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const scannedAt = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
                const clientEventId = crypto?.randomUUID ? crypto.randomUUID() : String(Date.now());

                const payload = {
                    client_event_id: clientEventId,
                    qr_token: token,
                    gate_id: gateId,
                    gate_code: gateCode,
                    scanned_at: scannedAt,
                };

                try {
                    const res = await fetch(scanUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    if (res.status === 419) {
                        offlineQueue.push(payload);
                        saveQueue(offlineQueue);

                        renderResult({
                            status: 'error',
                            label: 'SESI KEDALUWARSA (419)',
                            student_name: 'Memuat ulang otomatis...',
                            class_name: 'Scan tersimpan di antrean',
                            scanned_at: new Date().toTimeString().slice(0, 8) + ' WIB',
                            photo_url: '',
                        });

                        setTimeout(() => window.location.reload(), 1200);
                        return;
                    }

                    let raw = {};
                    try {
                        raw = await res.json();
                    } catch (_) {
                        raw = {};
                    }

                    const normalized = normalizeScanPayload(raw);

                    if (!res.ok) {
                        normalized.status = 'error';
                        normalized.label = raw?.message || `GAGAL SCAN (${res.status})`;
                        normalized.student_name = res.status === 401
                            ? 'Akses Gerbang Terputus'
                            : 'Gagal Memproses Scan';
                        normalized.class_name = token;
                    } else if (normalized.status !== 'sudah_absen') {
                        recentItems = [normalized, ...recentItems];
                        renderRecentList();
                    }
                    renderResult(normalized);
                } catch (_) {
                    offlineQueue.push(payload);
                    saveQueue(offlineQueue);

                    renderResult({
                        status: 'error',
                        label: 'OFFLINE',
                        student_name: 'Tersimpan di Antrean',
                        class_name: token,
                        scanned_at: new Date().toTimeString().slice(0, 8) + ' WIB',
                        photo_url: '',
                    });
                } finally {
                    keepFocus();
                }
            });

            //tambahan biar anam
            document.body.classList.add('kiosk-lock');

            document.addEventListener('contextmenu', (e) => {
                e.preventDefault();
            }, { capture: true });

            ['dragstart', 'selectstart'].forEach((evt) => {
                document.addEventListener(evt, (e) => {
                    if (e.target === input) return;
                    e.preventDefault();
                }, { capture: true });
            });

            document.addEventListener('keydown', (e) => {
                const key = (e.key || '').toLowerCase();
                const ctrlOrMeta = e.ctrlKey || e.metaKey;

                const blocked =
                    e.key === 'F12' ||
                    (ctrlOrMeta && e.shiftKey && ['i', 'j', 'c', 'k'].includes(key)) ||
                    (ctrlOrMeta && ['u', 's', 'p', 'g', 'h', 'a'].includes(key));

                if (blocked) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, { capture: true });

        })();
    </script>
</body>
</html>