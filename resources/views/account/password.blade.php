@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')
    <div class="password-shell">
        <div class="page-header" style="border-bottom:none;margin-bottom:1rem;padding-bottom:0;">
            <div>
                <h1 class="page-title">Ganti Password</h1>
                <p class="page-subtitle">Demi keamanan, perbarui password akun Anda secara berkala</p>
            </div>
        </div>

        <div class="password-card">
            <form method="POST" action="{{ route('password.update') }}" class="password-form">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="current_password">PASSWORD LAMA <span class="req-star">*</span></label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        placeholder="Masukkan password saat ini"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password">PASSWORD BARU <span class="req-star">*</span></label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Min. 6 karakter"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password_confirmation">KONFIRMASI PASSWORD BARU <span class="req-star">*</span></label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        placeholder="Ulangi password baru"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="password-actions">
                    <a href="{{ route('home') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-emerald">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
@endsection