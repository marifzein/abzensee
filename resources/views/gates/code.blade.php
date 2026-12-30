<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Akses — {{ $gate->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        * { box-sizing: border-box; }

        .panel-logo {
            display: flex;
            justify-content: center;
            margin-bottom: 0.75rem;
        }
        .panel-logo img {
            max-height: 48px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
            background: #b4c3d4;
            /* background: #222325; */
            color: #0f172a;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .shell {
            width: 100%;
            max-width: 960px;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            background: #ffffff;
            border-radius: 22px;
            padding: 0.75rem;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.35);
            overflow: hidden;
        }
        .hero {
            border-radius: 16px;
            padding: 2rem;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 440px;
            background:
                radial-gradient(circle at 82% 28%, rgba(125, 211, 252, 0.55), transparent 48%),
                linear-gradient(155deg, #0c98f0 0%, #2563eb 48%, #0284c7 100%);
        }
        .brand {
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            opacity: 0.95;
        }
        .hero-copy h2 {
            margin: 0.65rem 0 0.5rem;
            font-size: clamp(1.75rem, 3vw, 2.35rem);
            line-height: 1.12;
            letter-spacing: -0.02em;
        }
        .hero-copy p {
            margin: 0;
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.88);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            font-size: 0.8rem;
            font-weight: 600;
            backdrop-filter: blur(6px);
        }
        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.65rem;
            margin-top: 1.5rem;
        }
        .step {
            padding: 0.8rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 0.78rem;
        }
        .step strong {
            display: block;
            font-size: 0.85rem;
            margin-bottom: 0.2rem;
        }
        .panel {
            padding: 2.25rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border: none;
            background: #ffffff;
        }
        .kicker {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            text-align: center;
        }
        h1 {
            margin: 0.35rem 0 0.25rem;
            font-size: 1.65rem;
            text-align: center;
            letter-spacing: -0.02em;
        }
        .meta {
            font-size: 0.9rem;
            color: #475569;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .alert {
            padding: 0.75rem 0.9rem;
            border-radius: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.45rem;
        }
        input[type="password"] {
            width: 100%;
            padding: 0.82rem 0.95rem;
            border: 1px solid #9ac6ff;
            background: #f8fafc;
            border-radius: 10px;
            font-size: 1rem;
            margin-bottom: 1.1rem;
            color: #0f172a;
        }
        input[type="password"]:focus {
            outline: 1px solid #34b1ff;
            border-color: #34b1ff;
            background: #ffffff;
        }
        .btn-blue {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 0;
            border-radius: 10px;
            background: #0c98f0;
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-blue:hover {
            background: #0369a1;
        }
        .hint {
            margin-top: 0.9rem;
            font-size: 0.78rem;
            color: #64748b;
            text-align: center;
        }
        @media (max-width: 820px) {
            .shell { grid-template-columns: 1fr; }
            .hero { min-height: auto; }
            .steps { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <aside class="hero">
            <div class="brand">Kiosk Display</div>
            <div class="hero-copy">
                {{-- <span class="badge">Gerbang Aktif</span> --}}
                <h2>{{ $gate->name }}</h2>
                <p>Masukkan kode akses gerbang untuk membuka layar display &amp; mulai pemindaian barcode.</p>
                    <div class="steps">
                        <div class="step"><strong>1. Input Kode</strong>Validasi kode</div>
                        <div class="step"><strong>2. Scan Barcode</strong>Mencatat kehadiran</div>
                        <div class="step"><strong>3. Data</strong>Data dan Sinkronisasi</div>
                    </div>
            </div>
        </aside>

        <main class="panel">
            <div class="panel-logo">
                <img src="{{ asset('images/logo-full.png') }}" alt="Logo {{ $gate->name }}">
            </div>

            <div class="kicker">Otorisasi Gerbang</div>
            <h1>Buka Display</h1>

            

            {{-- <div class="meta">Kode Gerbang: <strong>{{ $gate->code }}</strong></div> --}}

            @if ($errors->any())
                <div class="alert">{{ $errors->first('code') }}</div>
            @endif

            <form method="POST" action="{{ route('gates.combo.kiosk', $gate->code) }}">
                @csrf
                <label for="gate-code">Kode Akses Gerbang</label>
                <input
                    id="gate-code"
                    type="password"
                    name="code"
                    autocomplete="off"
                    required
                    autofocus
                    placeholder="Ketik kode gerbang"
                >
                <button type="submit" class="btn-blue">Buka Display</button>
            </form>

            <div class="hint">Pastikan perangkat sudah terhubung wifi dan jam perangkat sudah sesuai sebelum memulai.</div>
        </main>
    </div>
</body>
</html>