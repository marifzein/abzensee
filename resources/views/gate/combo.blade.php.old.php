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
        .status-label { margin-top: 1.25rem; font-size: 0.95rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--terlambat); }
        .student-name { margin: 0.35rem 0 0; font-size: clamp(2rem, 4vw, 3.25rem); font-weight: 800; }
        .student-meta { margin-top: 0.5rem; font-size: 1.125rem; color: var(--muted); }
        .display-event-photo-wrap {
            aspect-ratio: 3 / 4;
            max-height: 62vh;
            justify-self: end;
            border-radius: 18px;
            overflow: hidden;
            background: #eef2f6;
        }
        .display-event-photo-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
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
        .btn-primary { background: #14532d; color: #fff; border-color: #14532d; }
        .drawer {
            position: fixed;
            top: 3.5rem;
            right: 1.75rem;
            width: 340px;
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
    </style>
</head>
<body>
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
        <section id="combo-card" class="display-photo-card is-terlambat">
            <div>
                <div id="combo-clock" class="clock">--:--:--</div>
                <div id="combo-status" class="status-label">Siap Scan</div>
                <h1 id="combo-name" class="student-name">Tempelkan Kartu QR</h1>
                <div id="combo-meta" class="student-meta">Kamera / Scanner USB aktif otomatis</div>
            </div>
            <div class="display-event-photo-wrap">
                <img id="combo-photo" src="{{ asset('images/avatar-placeholder.png') }}" alt="Foto Siswa">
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
            <button type="button" class="btn hide-in-fs" id="fs-btn">Layar Penuh</button>
        </div>
    </footer>

    <aside id="operator-drawer" class="drawer" aria-label="Panel Operator">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
            <strong>Kontrol & Riwayat</strong>
            <button type="button" class="btn" id="close-drawer-btn">Tutup</button>
        </div>
        <div style="font-size:0.85rem;color:var(--muted);margin-bottom:0.75rem;">
            Status: <strong id="net-status">Online</strong>
        </div>
        <div style="display:flex;gap:0.5rem;margin-bottom:0.75rem;">
            <button type="button" class="btn" id="sync-btn">Sinkronkan Antrean</button>
        </div>
        <ul id="recent-list" style="margin:0;padding-left:1rem;font-size:0.85rem;"></ul>
    </aside>

    <script>
        (() => {
            const input = document.getElementById('qr-input');
            const form = document.getElementById('combo-scan-form');
            const drawer = document.getElementById('operator-drawer');
            const card = document.getElementById('combo-card');
            const clockEl = document.getElementById('combo-clock');
            const fsBtn = document.getElementById('fs-btn');
            let resetTimer = null;

            const updateClock = () => {
                const now = new Date();
                clockEl.textContent = now.toTimeString().slice(0, 8);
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

            document.getElementById('toggle-drawer-btn').addEventListener('click', () => {
                drawer.classList.toggle('is-open');
                if (!isDrawerOpen()) keepFocus();
            });
            document.getElementById('close-drawer-btn').addEventListener('click', () => {
                drawer.classList.remove('is-open');
                keepFocus();
            });

            fsBtn.addEventListener('click', () => {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen?.().catch(() => {});
                } else {
                    document.exitFullscreen?.().catch(() => {});
                }
            });

            const renderResult = (payload) => {
                card.classList.remove('is-terlambat', 'is-error');
                if (payload.status === 'terlambat') card.classList.add('is-terlambat');
                if (payload.status === 'error') card.classList.add('is-error');

                document.getElementById('combo-status').textContent = payload.label || 'Tercatat';
                document.getElementById('combo-name').textContent = payload.student_name || 'Siswa';
                document.getElementById('combo-meta').textContent = `${payload.class_name || ''} · ${payload.scanned_at || ''}`;
                if (payload.photo_url) {
                    document.getElementById('combo-photo').src = payload.photo_url;
                }

                clearTimeout(resetTimer);
                resetTimer = setTimeout(() => {
                    card.classList.remove('is-terlambat', 'is-error');
                    document.getElementById('combo-status').textContent = 'Siap Scan';
                    document.getElementById('combo-name').textContent = 'Tempelkan Kartu QR';
                    document.getElementById('combo-meta').textContent = 'Kamera / Scanner USB aktif otomatis';
                }, 5000);
            };

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const token = input.value.trim();
                if (!token) return;
                input.value = '';

                // Sambungkan ke endpoint scan gerbang yang sudah ada (GateScanController)
                // dan sertakan logika IndexedDB offline queue milikmu bila gagal jaringan.
                try {
                    const res = await fetch(@json(route('api.scan')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            qr_token: token,
                            gate_code: @json($gate->code),
                        }),
                    });
                    const data = await res.json();
                    renderResult(data);
                } catch (_) {
                    renderResult({
                        status: 'error',
                        label: 'Offline',
                        student_name: 'Tersimpan di Antrean',
                        class_name: token,
                    });
                } finally {
                    keepFocus();
                }
            });
        })();
    </script>
</body>
</html>