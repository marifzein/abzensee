@extends('layouts.app')

@section('title', 'Master Gerbang — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Pengaturan Operasional</p>
            <h1 class="page-title">Master Gerbang</h1>
            <p class="page-subtitle">Kelola titik gerbang scanner. Hanya gerbang berstatus aktif yang tampil di kios scan.</p>
        </div>
    </div>

    <div class="grid-2" style="grid-template-columns:1fr 1.6fr;">
        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Tambah Gerbang Baru</h2>
            </div>

            <form method="POST" action="{{ route('gates.store') }}" style="display:flex;flex-direction:column;gap:1rem;">
                @csrf

                <div class="field">
                    <label for="new-gate-name">Nama Gerbang</label>
                    <input id="new-gate-name" type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Gerbang Timur" required maxlength="100">
                </div>

                <div class="field">
                    <label for="new-gate-code">Kode Gerbang</label>
                    <input id="new-gate-code" type="text" name="code" value="{{ old('code') }}" placeholder="Contoh: GERBANG-TIMUR" required maxlength="64" class="mono">
                </div>

                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;">
                    <input type="checkbox" name="is_active" value="1" checked>
                    Aktifkan gerbang ini
                </label>

                <button type="submit" class="btn btn-primary">Tambah Gerbang</button>
            </form>
        </section>

        <section class="panel" style="padding:0;">
            <div class="panel-header" style="padding:1rem 1rem 0.75rem;margin-bottom:0;">
                <h2 class="panel-title">Daftar Gerbang ({{ $gates->count() }})</h2>
            </div>

            <div class="table-wrap" style="border:none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama &amp; Kode Gerbang</th>
                            <th>Status</th>
                            <th style="width:180px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($gates as $gate)
                            <tr>
                                <td>
                                    <form id="edit-gate-{{ $gate->id }}" method="POST" action="{{ route('gates.update', $gate) }}" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="name" value="{{ $gate->name }}" required maxlength="100" aria-label="Nama gerbang" style="min-width:150px;">
                                        <input type="text" name="code" value="{{ $gate->code }}" required maxlength="64" aria-label="Kode gerbang" class="mono" style="min-width:140px;font-size:0.8125rem;">
                                        <input type="hidden" name="is_active" value="{{ $gate->is_active ? '1' : '0' }}">
                                    </form>
                                </td>
                                <td>
                                    <span class="status-text {{ $gate->is_active ? 'status-hadir' : 'status-muted' }}">
                                        {{ $gate->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:0.5rem;align-items:center;">
                                        <button type="submit" form="edit-gate-{{ $gate->id }}" class="btn btn-secondary" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                            Simpan
                                        </button>

                                        <form method="POST" action="{{ route('gates.toggle', $gate) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn {{ $gate->is_active ? 'btn-danger-outline' : 'btn-secondary' }}" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                                {{ $gate->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                                    Belum ada data gerbang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
