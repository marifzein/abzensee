@extends('layouts.app')

@section('title', 'Tahun Ajaran & Semester — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Master Akademik</p>
            <h1 class="page-title">Tahun Ajaran &amp; Semester</h1>
            <p class="page-subtitle">
                Atur periode aktif (maksimal 1 tahun ajaran &amp; 1 semester aktif) serta kunci semester setelah rapor terbit.
            </p>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" style="margin-bottom:1rem;">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:1rem;">
            <ul style="margin:0;padding-left:1.25rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="metrics-strip" style="margin-bottom:1.5rem;">
        <div class="metric-cell">
            <span class="metric-label">Tahun Ajaran Aktif</span>
            <span class="metric-value">{{ $activeYear?->name ?? 'Belum Diatur' }}</span>
        </div>
        <div class="metric-cell">
            <span class="metric-label">Semester Aktif</span>
            <span class="metric-value">
                @if($activeSemester)
                    {{ $activeSemester->label }} ({{ $activeSemester->academicYear?->name }})
                @else
                    Belum Diatur
                @endif
            </span>
        </div>
        <div class="metric-cell">
            <span class="metric-label">Status Edit Presensi</span>
            <span class="metric-value">
                @if($activeSemester && !$activeSemester->is_locked)
                    <span class="status-hadir">Terbuka</span>
                @else
                    <span class="status-error">Terkunci / Nonaktif</span>
                @endif
            </span>
        </div>
    </div>

    {{-- SECTION 1: TAHUN AJARAN --}}
    <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:1.05rem;margin-bottom:0.85rem;">Tambah Tahun Ajaran</h2>

        <form method="POST" action="{{ route('academic-periods.years.store') }}" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:flex-end;">
            @csrf

            <div class="field">
                <label for="start_year">Tahun Awal</label>
                <select id="start_year" name="start_year" required>
                    @foreach($yearsRange as $yr)
                        <option value="{{ $yr }}" @selected((int) old('start_year', 2026) === $yr)>
                            {{ $yr }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="year_preview">Tahun Ajaran</label>
                <input id="year_preview" type="text" value="2026 / 2027" readonly style="width:130px;background:var(--surface-muted, #f3f4f6);">
            </div>

            <div class="field">
                <label for="year_start_date">Tanggal Mulai</label>
                <input id="year_start_date" type="date" name="start_date" value="{{ old('start_date') }}" required>
            </div>

            <div class="field">
                <label for="year_end_date">Tanggal Selesai</label>
                <input id="year_end_date" type="date" name="end_date" value="{{ old('end_date') }}" required>
            </div>

            <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.875rem;padding-bottom:0.4rem;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active'))>
                Aktifkan
            </label>

            <button type="submit" class="btn btn-primary">Simpan Tahun Ajaran</button>
        </form>
    </div>

    <div class="table-wrap" style="margin-bottom:2rem;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">No</th>
                    <th>Tahun Ajaran</th>
                    <th>Rentang Tanggal</th>
                    <th>Status</th>
                    <th style="width:150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($academicYears as $idx => $year)
                    <tr>
                        <td class="tabular-nums">{{ $idx + 1 }}</td>
                        <td style="font-weight:600;">{{ $year->name }}</td>
                        <td class="tabular-nums">
                            {{ $year->start_date->format('d/m/Y') }} – {{ $year->end_date->format('d/m/Y') }}
                        </td>
                        <td>
                            @if($year->is_active)
                                <span class="status-text status-hadir">Aktif</span>
                            @else
                                <span class="status-muted">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            @if(! $year->is_active)
                                <form method="POST" action="{{ route('academic-periods.years.activate', $year) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-secondary">Aktifkan</button>
                                </form>
                            @else
                                <span class="status-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--subtle);padding:1.25rem;">
                            Belum ada data tahun ajaran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- SECTION 2: SEMESTER --}}
    <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:1.05rem;margin-bottom:0.85rem;">Tambah Semester</h2>

        <form method="POST" action="{{ route('academic-periods.semesters.store') }}" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:flex-end;">
            @csrf

            <div class="field">
                <label for="academic_year_id">Tahun Ajaran</label>
                <select id="academic_year_id" name="academic_year_id" required>
                    <option value="">-- Pilih --</option>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((int) old('academic_year_id', $activeYear?->id) === $year->id)>
                            {{ $year->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="term">Semester</label>
                <select id="term" name="term" required>
                    <option value="1" @selected((int) old('term', 1) === 1)>1 — Ganjil</option>
                    <option value="2" @selected((int) old('term') === 2)>2 — Genap</option>
                </select>
            </div>

            <div class="field">
                <label for="sem_start_date">Tanggal Mulai</label>
                <input id="sem_start_date" type="date" name="start_date" value="{{ old('start_date') }}" required>
            </div>

            <div class="field">
                <label for="sem_end_date">Tanggal Selesai</label>
                <input id="sem_end_date" type="date" name="end_date" value="{{ old('end_date') }}" required>
            </div>

            <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.875rem;padding-bottom:0.4rem;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active'))>
                Aktifkan
            </label>

            <button type="submit" class="btn btn-primary">Simpan Semester</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">No</th>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Rentang Tanggal</th>
                    <th>Status</th>
                    <th style="width:230px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php $rowNo = 0; @endphp
                @forelse($academicYears as $year)
                    @foreach($year->semesters as $semester)
                        @php $rowNo++; @endphp
                        <tr>
                            <td class="tabular-nums">{{ $rowNo }}</td>
                            <td>{{ $year->name }}</td>
                            <td style="font-weight:500;">{{ $semester->label }}</td>
                            <td class="tabular-nums">
                                {{ $semester->start_date->format('d/m/Y') }} – {{ $semester->end_date->format('d/m/Y') }}
                            </td>
                            <td>
                                @if($semester->is_locked)
                                    <span class="status-text status-error">Terkunci</span>
                                    @if($semester->locked_at)
                                        <small class="status-muted">({{ $semester->locked_at->format('d/m/Y') }})</small>
                                    @endif
                                @elseif($semester->is_active)
                                    <span class="status-text status-hadir">Aktif</span>
                                @else
                                    <span class="status-muted">Nonaktif</span>
                                @endif
                            </td>
                            <td style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                                @if(! $semester->is_active)
                                    <form method="POST" action="{{ route('academic-periods.semesters.activate', $semester) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary">Aktifkan</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('academic-periods.semesters.toggle-lock', $semester) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn {{ $semester->is_locked ? 'btn-secondary' : 'btn-danger-outline' }}">
                                        {{ $semester->is_locked ? 'Buka Kunci' : 'Kunci Semester' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--subtle);padding:1.25rem;">
                            Belum ada data semester.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        (function () {
            const select = document.getElementById('start_year');
            const preview = document.getElementById('year_preview');
            if (!select || !preview) return;

            const syncPreview = () => {
                const startYear = parseInt(select.value, 10);
                if (!Number.isNaN(startYear)) {
                    preview.value = `${startYear} / ${startYear + 1}`;
                }
            };

            select.addEventListener('change', syncPreview);
            syncPreview();
        })();
    </script>
@endsection