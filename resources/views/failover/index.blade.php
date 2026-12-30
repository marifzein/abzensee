@extends('layouts.app')

@section('title', 'Presensi Kelas — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">
                @if($canEdit)
                    Presensi &amp; Koreksi Kelas
                @else
                    Monitoring Read-Only
                @endif
            </p>
            <h1 class="page-title">Presensi Harian Kelas</h1>
            <p class="page-subtitle">
                @if($selectedClassroom)
                    Kelas {{ $selectedClassroom->name }}
                    @if($selectedClassroom->homeroomTeacher)
                        · Wali Kelas: {{ $selectedClassroom->homeroomTeacher->name }}
                    @endif
                @else
                    Belum ada kelas yang ditetapkan untuk akun Anda.
                @endif
                @if(!empty($activeSemester))
                    · Periode Aktif: {{ $activeSemester->label }} ({{ $activeSemester->academicYear?->name }})
                @endif
            </p>
        </div>

        <form method="GET" action="{{ route('failover.index') }}" style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap;">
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

            <div class="field">
                <label for="date">Tanggal</label>
                <input id="date" type="date" name="date" value="{{ $selectedDate }}">
            </div>

            <button type="submit" class="btn btn-secondary">Tampilkan</button>
        </form>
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

    @if($selectedClassroom)
        <div class="metrics-strip">
            <div class="metric-cell">
                <span class="metric-label">Total Siswa</span>
                <span class="metric-value tabular-nums">{{ $summary['total'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Hadir</span>
                <span class="metric-value tabular-nums status-hadir">{{ $summary['hadir'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Terlambat</span>
                <span class="metric-value tabular-nums status-terlambat">{{ $summary['terlambat'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Sakit</span>
                <span class="metric-value tabular-nums">{{ $summary['sakit'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Izin</span>
                <span class="metric-value tabular-nums">{{ $summary['izin'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Alfa</span>
                <span class="metric-value tabular-nums status-error">{{ $summary['alfa'] }}</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Belum Tercatat</span>
                <span class="metric-value tabular-nums status-muted">{{ $summary['belum_tercatat'] }}</span>
            </div>
        </div>

        @if(!empty($periodLockReason))
            <div class="alert alert-warning" style="margin:1rem 0;padding:0.85rem 1rem;border-left:4px solid #d97706;background:#fffbeb;color:#92400e;border-radius:6px;">
                <strong>Mode Read-Only:</strong> {{ $periodLockReason }}
            </div>
        @endif

        @if($canEdit)
            <form method="POST" action="{{ route('presensi-kelas.store') }}">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
                <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
        @endif

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:48px;">No</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th>Jam Scan</th>
                        <th>Status Kehadiran</th>
                        <th>Sumber</th>
                        <th>Catatan</th>
                        @if($canDelete)
                            <th style="width:90px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $index => $student)
                        @php
                            $record = $attendancesByStudent->get($student->id);
                            $currentStatus = $record?->status?->value ?? '';
                        @endphp
                        <tr>
                            <td class="tabular-nums">{{ $index + 1 }}</td>
                            <td class="tabular-nums mono" style="font-size:0.8125rem;">{{ $student->nisn }}</td>
                            <td style="font-weight:500;">{{ $student->name }}</td>
                            <td class="tabular-nums">{{ $record?->scanned_at?->format('H:i:s') ?? '-' }}</td>
                            <td>
                                @if($canEdit)
                                    <select name="records[{{ $student->id }}][status]" aria-label="Status {{ $student->name }}">
                                        <option value="">-- Belum Diisi --</option>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status->value }}" @selected($currentStatus === $status->value)>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    @if($record)
                                        <span class="status-text {{ $record->status->value === 'hadir' ? 'status-hadir' : ($record->status->value === 'terlambat' ? 'status-terlambat' : 'status-error') }}">
                                            {{ $record->status->label() }}
                                        </span>
                                    @else
                                        <span class="status-muted">Belum Tercatat</span>
                                    @endif
                                @endif
                            </td>
                            <td style="font-size:0.8125rem;color:var(--muted);">
                                {{ $record?->source?->label() ?? '-' }}
                            </td>
                            <td>
                                @if($canEdit)
                                    <input type="text"
                                           name="records[{{ $student->id }}][notes]"
                                           value="{{ $record?->notes ?? '' }}"
                                           placeholder="Opsional..."
                                           maxlength="255"
                                           style="width:100%;min-width:140px;">
                                @else
                                    {{ $record?->notes ?? '-' }}
                                @endif
                            </td>
                            @if($canDelete)
                                <td>
                                    @if($record)
                                        <button type="submit"
                                                form="delete-attendance-{{ $record->id }}"
                                                class="btn btn-danger-outline"
                                                onclick="return confirm('Hapus entri presensi {{ $student->name }}?')">
                                            Hapus
                                        </button>
                                    @else
                                        <span class="status-muted">-</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canDelete ? 8 : 7 }}" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                                Tidak ada siswa aktif di kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit && $students->isNotEmpty())
                <div style="margin-top:1.25rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
                    <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;cursor:pointer;">
                        <input type="checkbox" name="fill_remaining_hadir" value="1" checked>
                        Tandai siswa yang masih kosong sebagai Hadir
                    </label>
                    <button type="submit" class="btn btn-primary">Simpan Presensi Kelas</button>
                </div>
            </form>
        @endif

        @if($canDelete)
            @foreach($attendancesByStudent as $record)
                <form id="delete-attendance-{{ $record->id }}"
                      method="POST"
                      action="{{ route('presensi-kelas.destroy', $record) }}"
                      style="display:none;">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        @endif
    @endif
@endsection