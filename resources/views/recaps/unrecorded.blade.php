@extends('layouts.app')

@section('title', 'Laporan Siswa Belum Tercatat')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Laporan Harian</p>
            <h1 class="page-title">Siswa Belum Tercatat</h1>
            <p class="page-subtitle">
                Tanggal {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }} ·
                @if($students->count() > 0)
                    <span class="status-terlambat" style="font-weight:600;">
                        {{ $students->count() }} siswa di {{ $incompleteClassroomsCount }} kelas belum tercatat presensinya.
                    </span>
                @else
                    <span class="status-hadir" style="font-weight:600;">
                        Seluruh siswa sudah tercatat lengkap.
                    </span>
                @endif
            </p>
        </div>

        <div style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap;">
            <form method="GET" action="{{ route('recaps.unrecorded') }}" style="display:flex;align-items:flex-end;gap:0.5rem;flex-wrap:wrap;">
                <div class="field">
                    <label for="classroom_id">Kelas</label>
                    <select id="classroom_id" name="classroom_id">
                        <option value="">Semua Kelas</option>
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($selectedClassroomId === $classroom->id)>
                                Kelas {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="date">Tanggal</label>
                    <input id="date" type="date" name="date" value="{{ $selectedDate }}">
                </div>
                <button type="submit" class="btn btn-secondary">Tampilkan</button>
            </form>

            <a href="{{ route('recaps.unrecorded.export', ['date' => $selectedDate, 'classroom_id' => $selectedClassroomId]) }}" class="btn btn-primary">
                Export CSV
            </a>
        </div>
    </div>

    <div class="metrics-strip">
        <div class="metric-cell">
            <span class="metric-label">Kelas Belum Lengkap</span>
            <span class="metric-value tabular-nums status-terlambat">{{ $incompleteClassroomsCount }}</span>
        </div>
        <div class="metric-cell">
            <span class="metric-label">Siswa Belum Tercatat</span>
            <span class="metric-value tabular-nums status-error">{{ $students->count() }}</span>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:56px;">No</th>
                    <th>Kelas</th>
                    <th>Wali Kelas</th>
                    <th>NISN</th>
                    <th>Nama Siswa</th>
                    <th style="width:130px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $index => $student)
                    <tr>
                        <td class="tabular-nums">{{ $index + 1 }}</td>
                        <td style="font-weight:700;">Kelas {{ $student->classroom?->name ?? '-' }}</td>
                        <td style="color:var(--muted);">{{ $student->classroom?->homeroomTeacher?->name ?? '-' }}</td>
                        <td class="mono">{{ $student->nisn ?? '-' }}</td>
                        <td style="font-weight:600;">{{ $student->name }}</td>
                        <td>
                            <a href="{{ route('failover.index', ['classroom_id' => $student->classroom_id, 'date' => $selectedDate]) }}"
                               class="btn btn-secondary"
                               style="padding:0.25rem 0.6rem;font-size:0.75rem;">
                                Catat Presensi
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--emerald);padding:1.75rem;font-weight:600;">
                            Semua siswa pada tanggal ini sudah tercatat presensinya.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection