@extends('layouts.app')

@section('title', 'Rekap Presensi per Semester — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Laporan Akademik</p>
            <h1 class="page-title">Rekap Presensi per Semester</h1>
            <p class="page-subtitle">
                @if($selectedClassroom && $selectedSemester)
                    Kelas {{ $selectedClassroom->name }}
                    · {{ $selectedSemester->label }} ({{ $selectedSemester->academicYear?->name }})
                    · {{ $selectedSemester->start_date->format('d/m/Y') }} – {{ $selectedSemester->end_date->format('d/m/Y') }}
                    @if($selectedSemester->is_locked)
                        · <span class="status-text status-error">Terkunci</span>
                    @endif
                @else
                    Pilih kelas dan semester untuk melihat rekap.
                @endif
            </p>
        </div>

        <form method="GET" action="{{ route('recaps.semester') }}" style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap;">
            @if($classrooms->isNotEmpty())
                <div class="field">
                    <label for="classroom_id">Kelas</label>
                    <select id="classroom_id" name="classroom_id">
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($selectedClassroom && $selectedClassroom->id === $classroom->id)>
                                Kelas {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($semesters->isNotEmpty())
                <div class="field">
                    <label for="semester_id">Semester</label>
                    <select id="semester_id" name="semester_id">
                        @foreach($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected($selectedSemester && $selectedSemester->id === $semester->id)>
                                {{ $semester->label }} ({{ $semester->academicYear?->name }})
                                @if($semester->is_locked) [Terkunci] @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <button type="submit" class="btn btn-secondary">Tampilkan</button>

            @if($selectedClassroom && $selectedSemester)
                <a href="{{ route('recaps.semester.export', ['classroom_id' => $selectedClassroom->id, 'semester_id' => $selectedSemester->id]) }}"
                   class="btn btn-primary">
                    Export CSV
                </a>
            @endif
        </form>
    </div>

    @if($selectedClassroom && $selectedSemester)
        <div class="metrics-strip" style="margin-bottom:1.25rem;">
            <div class="metric-cell">
                <span class="metric-label">Total Siswa</span>
                <span class="metric-value tabular-nums">{{ $rows->count() }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Hadir</span>
                <span class="metric-value tabular-nums status-hadir">{{ $totals['hadir'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Terlambat</span>
                <span class="metric-value tabular-nums status-terlambat">{{ $totals['terlambat'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Sakit</span>
                <span class="metric-value tabular-nums">{{ $totals['sakit'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Izin</span>
                <span class="metric-value tabular-nums">{{ $totals['izin'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Alfa</span>
                <span class="metric-value tabular-nums status-error">{{ $totals['alfa'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Total Tercatat</span>
                <span class="metric-value tabular-nums">{{ $totals['total_tercatat'] }}</span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:48px;">No</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th style="text-align:right;">Hadir</th>
                        <th style="text-align:right;">Terlambat</th>
                        <th style="text-align:right;">Sakit</th>
                        <th style="text-align:right;">Izin</th>
                        <th style="text-align:right;">Alfa</th>
                        <th style="text-align:right;">Total</th>
                        <th style="text-align:right;">% Hadir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $index => $row)
                        <tr>
                            <td class="tabular-nums">{{ $index + 1 }}</td>
                            <td class="tabular-nums mono" style="font-size:0.8125rem;">{{ $row['student']->nisn }}</td>
                            <td style="font-weight:500;">{{ $row['student']->name }}</td>
                            <td class="tabular-nums" style="text-align:right;">{{ $row['hadir'] }}</td>
                            <td class="tabular-nums" style="text-align:right;">{{ $row['terlambat'] }}</td>
                            <td class="tabular-nums" style="text-align:right;">{{ $row['sakit'] }}</td>
                            <td class="tabular-nums" style="text-align:right;">{{ $row['izin'] }}</td>
                            <td class="tabular-nums" style="text-align:right;">{{ $row['alfa'] }}</td>
                            <td class="tabular-nums" style="text-align:right;font-weight:600;">{{ $row['total_tercatat'] }}</td>
                            <td class="tabular-nums" style="text-align:right;">{{ number_format($row['persentase_hadir'], 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                                Tidak ada data siswa aktif pada kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection