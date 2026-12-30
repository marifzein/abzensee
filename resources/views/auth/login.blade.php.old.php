<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Presensi Harian MIN</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="login-shell">
        <section class="login-box">
            <p class="page-kicker">Madrasah Ibtidaiyah Negeri</p>
            <h1 class="page-title" style="margin-bottom:0.35rem;">Presensi Harian Siswa</h1>
            <p class="page-subtitle" style="margin-bottom:1.5rem;">Masuk menggunakan akun petugas, wali kelas, atau pimpinan.</p>

            @if($errors->any())
                <div class="notice notice-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" style="display:flex;flex-direction:column;gap:1rem;">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>

                <div class="field">
                    <label for="password">Kata Sandi</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>

                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.8125rem;color:var(--muted);">
                    <input type="checkbox" name="remember" value="1">
                    Ingat sesi di perangkat ini
                </label>

                <button type="submit" class="btn btn-primary" style="width:100%;margin-top:0.25rem;">
                    Masuk
                </button>
            </form>
        </section>
    </main>
</body>
</html>
