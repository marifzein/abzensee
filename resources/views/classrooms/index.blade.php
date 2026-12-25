@extends('layouts.app')

@section('title', 'Master Kelas — Presensi')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Master Akademik · {{ $setting->level->label() }}</p>
            <h1 class="page-title">Master Kelas</h1>
            <p class="page-subtitle">Kelola daftar kelas, tingkat, wali kelas pengampu, dan status aktif.</p>
        </div>
    </div>

    <div class="grid-2" style="grid-template-columns:1fr 1.8fr;">
        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Tambah Kelas Baru</h2>
            </div>

            <form method="POST" action="{{ route('classrooms.store') }}" style="display:flex;flex-direction:column;gap:0.9rem;">
                @csrf

                <div class="field">
                    <label for="new-class-name">Nama Kelas</label>
                    <input id="new-class-name" type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: 4B / 10 MIPA 1" required maxlength="32">
                </div>

                <div class="field">
                    <label for="new-grade">Tingkat</label>
                    <select id="new-grade" name="grade_level" required>
                        @foreach($grades as $g)
                            <option value="{{ $g }}" @selected((int) old('grade_level') === $g)>Tingkat {{ $g }}</option>
                        @endforeach
                    </select>
                </div>

                @if($setting->use_track)
                    <div class="field">
                        <label for="new-track">Jurusan / Peminatan (Opsional)</label>
                        <input id="new-track" type="text" name="track" value="{{ old('track') }}" placeholder="Contoh: MIPA / IPS / Bahasa" maxlength="40">
                    </div>
                @endif

                <div class="field">
                    <label for="new-teacher">Wali Kelas (Opsional)</label>
                    <select id="new-teacher" name="homeroom_teacher_id">
                        <option value="">-- Belum Ditentukan --</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((int) old('homeroom_teacher_id') === $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;">
                    <input type="checkbox" name="is_active" value="1" checked>
                    Aktifkan kelas ini
                </label>

                <button type="submit" class="btn btn-primary">Tambah Kelas</button>
            </form>
        </section>

        <section class="panel" style="padding:0;">
            <div class="panel-header" style="padding:1rem 1rem 0.75rem;margin-bottom:0;">
                <h2 class="panel-title">Daftar Kelas ({{ $classrooms->count() }})</h2>
            </div>

            <div class="table-wrap" style="border:none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kelas, Tingkat{{ $setting->use_track ? ', Jurusan' : '' }} &amp; Wali Kelas</th>
                            <th style="text-align:right;">Siswa Aktif</th>
                            <th>Status</th>
                            <th style="width:170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classrooms as $classroom)
                            <tr>
                                <td>
                                    <form id="edit-class-{{ $classroom->id }}" method="POST" action="{{ route('classrooms.update', $classroom) }}" style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="name" value="{{ $classroom->name }}" required maxlength="32" aria-label="Nama kelas" style="width:92px;font-weight:700;">
                                        <select name="grade_level" aria-label="Tingkat">
                                            @foreach($grades as $g)
                                                <option value="{{ $g }}" @selected($classroom->grade_level === $g)>Tk {{ $g }}</option>
                                            @endforeach
                                        </select>
                                        @if($setting->use_track)
                                            <input type="text" name="track" value="{{ $classroom->track }}" placeholder="Jurusan" maxlength="40" aria-label="Jurusan" style="width:95px;">
                                        @endif
                                        <select name="homeroom_teacher_id" aria-label="Wali kelas" style="min-width:150px;flex:1;">
                                            <option value="">-- Belum Ada --</option>
                                            @foreach($teachers as $teacher)
                                                <option value="{{ $teacher->id }}" @selected($classroom->homeroom_teacher_id === $teacher->id)>
                                                    {{ $teacher->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="tabular-nums" style="text-align:right;">{{ $classroom->active_students_count }}</td>
                                <td>
                                    <span class="status-text {{ $classroom->is_active ? 'status-hadir' : 'status-muted' }}">
                                        {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:0.4rem;align-items:center;">
                                        <button type="submit" form="edit-class-{{ $classroom->id }}" class="btn btn-secondary" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                            Simpan
                                        </button>

                                        <form method="POST" action="{{ route('classrooms.toggle', $classroom) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn {{ $classroom->is_active ? 'btn-danger-outline' : 'btn-secondary' }}" style="padding:0.3rem 0.6rem;font-size:0.75rem;">
                                                {{ $classroom->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                                    Belum ada data kelas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
