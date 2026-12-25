@extends('layouts.app')

@section('title', 'Master Guru & Petugas — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Master Pengguna</p>
            <h1 class="page-title">Guru &amp; Petugas</h1>
            <p class="page-subtitle">Kelola akun wali kelas, operator gerbang, kepala madrasah, dan admin.</p>
        </div>

        <form method="GET" action="{{ route('users.index') }}" style="display:flex;align-items:flex-end;gap:0.5rem;flex-wrap:wrap;">
            <div class="field">
                <label for="filter-role">Role</label>
                <select id="filter-role" name="role">
                    <option value="">Semua Role</option>
                    @foreach($assignableRoles as $role)
                        <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="filter-q">Cari</label>
                <input id="filter-q" type="text" name="q" value="{{ $search }}" placeholder="Nama atau email...">
            </div>
            <button type="submit" class="btn btn-secondary">Filter</button>
        </form>
    </div>

    <div class="grid-2" style="grid-template-columns:1fr 2fr;">
        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Tambah Akun Baru</h2>
            </div>

            <form method="POST" action="{{ route('users.store') }}" style="display:flex;flex-direction:column;gap:0.9rem;">
                @csrf

                <div class="field">
                    <label for="new-name">Nama Lengkap</label>
                    <input id="new-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120">
                </div>

                <div class="field">
                    <label for="new-email">Email</label>
                    <input id="new-email" type="email" name="email" value="{{ old('email') }}" required maxlength="150">
                </div>

                <div class="field">
                    <label for="new-role">Role</label>
                    <select id="new-role" name="role" required>
                        @foreach($assignableRoles as $role)
                            <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="new-password">Kata Sandi Awal (Min 8 karakter)</label>
                    <input id="new-password" type="password" name="password" required minlength="8" maxlength="100">
                </div>

                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;">
                    <input type="checkbox" name="is_active" value="1" checked>
                    Akun aktif
                </label>

                <button type="submit" class="btn btn-primary">Tambah Pengguna</button>
            </form>
        </section>

        <section class="panel" style="padding:0;">
            <div class="panel-header" style="padding:1rem 1rem 0.75rem;margin-bottom:0;">
                <h2 class="panel-title">Daftar Pengguna ({{ $users->count() }})</h2>
            </div>

            <div class="table-wrap" style="border:none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama, Email &amp; Role</th>
                            <th>Status</th>
                            <th>Reset Password</th>
                            <th style="width:160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>
                                    <form id="edit-user-{{ $user->id }}" method="POST" action="{{ route('users.update', $user) }}" style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="name" value="{{ $user->name }}" required maxlength="120" aria-label="Nama" style="min-width:140px;flex:1;">
                                        <input type="email" name="email" value="{{ $user->email }}" required maxlength="150" aria-label="Email" style="min-width:160px;flex:1;">
                                        <select name="role" aria-label="Role">
                                            @foreach($assignableRoles as $role)
                                                <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <span class="status-text {{ $user->is_active ? 'status-hadir' : 'status-error' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('users.reset-password', $user) }}" style="display:flex;gap:0.35rem;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="password" name="password" placeholder="Sandi baru..." minlength="8" required style="width:115px;font-size:0.75rem;">
                                        <button type="submit" class="btn btn-secondary" style="padding:0.3rem 0.55rem;font-size:0.75rem;">Reset</button>
                                    </form>
                                </td>
                                <td>
                                    <div style="display:flex;gap:0.4rem;align-items:center;">
                                        <button type="submit" form="edit-user-{{ $user->id }}" class="btn btn-secondary" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                            Simpan
                                        </button>

                                        @if(auth()->id() !== $user->id)
                                            <form method="POST" action="{{ route('users.toggle', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn {{ $user->is_active ? 'btn-danger-outline' : 'btn-secondary' }}" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                                    Tidak ada data pengguna.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
