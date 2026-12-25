@extends('layouts.app')

@section('title', 'Master Siswa & Import — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Master Kesiswaan</p>
            <h1 class="page-title">Master Siswa &amp; Import</h1>
            <p class="page-subtitle">Tambah/edit siswa, atur status (aktif/lulus/nonaktif), atau impor massal via CSV/Excel (.xlsx).</p>
        </div>

        <form method="GET" action="{{ route('students.index') }}" style="display:flex;align-items:flex-end;gap:0.5rem;flex-wrap:wrap;">
            <div class="field">
                <label for="filter-class">Kelas</label>
                <select id="filter-class" name="classroom_id">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected($classroomId === $classroom->id)>
                            Kelas {{ $classroom->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="filter-status">Status</label>
                <select id="filter-status" name="status">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="filter-q">Cari NISN/Nama</label>
                <input id="filter-q" type="text" name="q" value="{{ $search }}" placeholder="Ketik NISN atau nama...">
            </div>
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
        </form>
    </div>

    <div class="grid-2" style="margin-bottom:1.5rem;">
        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Tambah Siswa Baru</h2>
                <span style="font-size:0.75rem;color:var(--subtle);">Token QR dibuat otomatis</span>
            </div>

            <form method="POST" action="{{ route('students.store') }}" style="display:grid;grid-template-columns:1fr 1fr;gap:0.85rem;">
                @csrf

                <div class="field">
                    <label for="new-nisn">NISN</label>
                    <input id="new-nisn" type="text" name="nisn" value="{{ old('nisn') }}" required maxlength="32" class="mono">
                </div>

                <div class="field">
                    <label for="new-student-name">Nama Lengkap</label>
                    <input id="new-student-name" type="text" name="name" value="{{ old('name') }}" required maxlength="150">
                </div>

                <div class="field">
                    <label for="new-student-class">Kelas</label>
                    <select id="new-student-class" name="classroom_id" required>
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected((int) old('classroom_id', $classroomId) === $classroom->id)>
                                Kelas {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="new-student-status">Status</label>
                    <select id="new-student-status" name="status" required>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="grid-column:1 / -1;">
                    <button type="submit" class="btn btn-primary">Simpan Siswa Baru</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Import Massal (CSV / XLSX)</h2>
                <a href="{{ route('students.import.template') }}" class="btn btn-secondary" style="padding:0.3rem 0.65rem;font-size:0.75rem;">
                    Download Template CSV
                </a>
            </div>

            <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:0.85rem;">
                @csrf

                <div class="field">
                    <label for="import-file">Pilih File (.csv atau .xlsx)</label>
                    <input id="import-file" type="file" name="file" accept=".csv,.xlsx" required>
                </div>

                <p style="margin:0;font-size:0.8125rem;color:var(--muted);">
                    Kolom wajib: <span class="mono">nisn, nama, kelas</span>. Kolom opsional: <span class="mono">jurusan</span>, <span class="mono">status</span> (default <span class="mono">active</span>).
                    Pastikan kolom NISN di Excel berformat Teks agar angka nol di depan tidak hilang.
                </p>

                <div>
                    <button type="submit" class="btn btn-primary">Mulai Import</button>
                </div>
            </form>
        </section>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>NISN, Nama &amp; Kelas</th>
                    <th>Status</th>
                    <th>Token QR</th>
                    <th style="width:220px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                    <tr>
                        <td>
                            <form id="edit-student-{{ $student->id }}" method="POST" action="{{ route('students.update', $student) }}" style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                                @csrf
                                @method('PUT')
                                <input type="text" name="nisn" value="{{ $student->nisn }}" required maxlength="32" aria-label="NISN" class="mono tabular-nums" style="width:125px;font-size:0.8125rem;">
                                <input type="text" name="name" value="{{ $student->name }}" required maxlength="150" aria-label="Nama siswa" style="min-width:170px;flex:1;">
                                <select name="classroom_id" aria-label="Kelas">
                                    @foreach($classrooms as $classroom)
                                        <option value="{{ $classroom->id }}" @selected($student->classroom_id === $classroom->id)>
                                            Kelas {{ $classroom->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="status" value="{{ $student->status->value }}">
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('students.status', $student) }}" style="display:flex;gap:0.35rem;align-items:center;">
                                @csrf
                                @method('PATCH')
                                <select name="status" aria-label="Status siswa" onchange="this.form.submit()">
                                    @foreach($statuses as $st)
                                        <option value="{{ $st->value }}" @selected($student->status === $st)>{{ $st->label() }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="mono" style="font-size:0.75rem;color:var(--subtle);">
                            {{ substr($student->qr_token, 0, 10) }}...
                        </td>
                        <td>
                            <div style="display:flex;gap:0.4rem;align-items:center;">
                                <button type="submit" form="edit-student-{{ $student->id }}" class="btn btn-secondary" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                    Simpan
                                </button>
                                <a href="{{ route('qr-cards.print', ['student_id' => $student->id, 'per_page' => 8]) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-secondary"
                                   style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                    Cetak QR
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                            Tidak ada data siswa yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($students->hasPages())
        <div style="margin-top:1rem;display:flex;justify-content:space-between;align-items:center;font-size:0.8125rem;color:var(--muted);">
            <span class="tabular-nums">Menampilkan {{ $students->firstItem() }}–{{ $students->lastItem() }} dari {{ $students->total() }} siswa</span>
            <div style="display:flex;gap:0.5rem;">
                @if($students->onFirstPage())
                    <span class="btn btn-secondary" style="opacity:0.5;">Sebelumnya</span>
                @else
                    <a href="{{ $students->previousPageUrl() }}" class="btn btn-secondary">Sebelumnya</a>
                @endif

                @if($students->hasMorePages())
                    <a href="{{ $students->nextPageUrl() }}" class="btn btn-secondary">Berikutnya</a>
                @else
                    <span class="btn btn-secondary" style="opacity:0.5;">Berikutnya</span>
                @endif
            </div>
        </div>
    @endif
@endsection
