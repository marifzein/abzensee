<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Akses — {{ $gate->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.25rem;
            background: #f4f5f3;
            color: #0f172a;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 1.75rem;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .kicker {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
        }
        h1 {
            margin: 0.35rem 0 0.25rem;
            font-size: 1.35rem;
        }
        .meta {
            font-size: 0.9rem;
            color: #475569;
            margin-bottom: 1.25rem;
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
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.4rem;
        }
        input[type="password"] {
            width: 100%;
            padding: 0.7rem 0.85rem;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 1rem;
            margin-bottom: 1rem;
        }
        input[type="password"]:focus {
            outline: 2px solid #14532d;
            border-color: #14532d;
        }
        button {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 0;
            border-radius: 10px;
            background: #14532d;
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover {
            background: #166534;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="kicker">Kiosk Combo Display</div>
        <h1>{{ $gate->name }}</h1>
        <div class="meta">Kode Gerbang: <strong>{{ $gate->code }}</strong></div>

        @if ($errors->any())
            <div class="alert">{{ $errors->first('code') }}</div>
        @endif

        <form method="POST" action="{{ route('gates.combo.kiosk', $gate->code) }}">
            @csrf
            <label for="gate-code">Masukkan Kode Akses Gerbang</label>
            <input
                id="gate-code"
                type="password"
                name="code"
                autocomplete="off"
                required
                autofocus
                placeholder="Tempel atau ketik kode gerbang"
            >
            <button type="submit">Buka Display</button>
        </form>
    </main>
</body>
</html>