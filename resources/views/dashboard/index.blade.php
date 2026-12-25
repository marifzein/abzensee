@extends('layouts.app')

@section('title', 'Dashboard Monitoring — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Monitoring Harian Madrasah</p>
            <h1 class="page-title">Rekap Presensi Semua Kelas</h1>
            <p class="page-subtitle">
                Tanggal {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }} ·
                @if($incompleteCount > 0)
                    <span class="status-terlambat" style="font-weight:600;">{{ $incompleteCount }} kelas masih memiliki siswa belum tercatat.</span>
                @else
                    <span class="status-hadir" style="font-weight:600;">Seluruh kelas sudah tercatat lengkap.</span>
                @endif
            </p>
        </div>

        <div style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap;">
            <form method="GET" action="{{ route('dashboard.index') }}" style="display:flex;align-items:flex-end;gap:0.5rem;">
                <div class="field">
                    <label for="date">Tanggal</label>
                    <input id="date" type="date" name="date" value="{{ $selectedDate }}">
                </div>
                <button type="submit" class="btn btn-secondary">Tampilkan</button>
            </form>

            <a href="{{ route('dashboard.export', ['date' => $selectedDate]) }}" class="btn btn-primary">
                Ekspor CSV
            </a>
        </div>
    </div>

    <div class="metrics-strip">
        <div class="metric-cell">
            <span class="metric-label">Total Siswa</span>
            <span class="metric-value tabular-nums">{{ $totals['total_siswa'] }}</span>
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
            <span class="metric-label">Belum Tercatat</span>
            <span class="metric-value tabular-nums status-muted">{{ $totals['belum_tercatat'] }}</span>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Wali Kelas</th>
                    <th style="text-align:right;">Siswa</th>
                    <th style="text-align:right;">Hadir</th>
                    <th style="text-align:right;">Terlambat</th>
                    <th style="text-align:right;">Sakit</th>
                    <th style="text-align:right;">Izin</th>
                    <th style="text-align:right;">Alfa</th>
                    <th style="text-align:right;">Belum Tercatat</th>
                    <th style="text-align:right;">% Masuk</th>
                    <th style="width:110px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td style="font-weight:700;">Kelas {{ $row['classroom']->name }}</td>
                        <td style="color:var(--muted);">{{ $row['classroom']->homeroomTeacher?->name ?? '-' }}</td>
                        <td class="tabular-nums" style="text-align:right;">{{ $row['total_siswa'] }}</td>
                        <td class="tabular-nums status-hadir" style="text-align:right;font-weight:600;">{{ $row['hadir'] }}</td>
                        <td class="tabular-nums status-terlambat" style="text-align:right;font-weight:600;">{{ $row['terlambat'] }}</td>
                        <td class="tabular-nums" style="text-align:right;">{{ $row['sakit'] }}</td>
                        <td class="tabular-nums" style="text-align:right;">{{ $row['izin'] }}</td>
                        <td class="tabular-nums status-error" style="text-align:right;">{{ $row['alfa'] }}</td>
                        <td class="tabular-nums {{ $row['belum_tercatat'] > 0 ? 'status-terlambat' : 'status-muted' }}" style="text-align:right;font-weight:600;">
                            {{ $row['belum_tercatat'] }}
                        </td>
                        <td class="tabular-nums" style="text-align:right;">{{ number_format($row['persen_hadir'], 1) }}%</td>
                        <td>
                            <a href="{{ route('failover.index', ['classroom_id' => $row['classroom']->id, 'date' => $selectedDate]) }}"
                               class="btn btn-secondary"
                               style="padding:0.25rem 0.6rem;font-size:0.75rem;">
                                Buka Kelas
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" style="text-align:center;color:var(--subtle);padding:1.5rem;">
                            Belum ada data kelas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
