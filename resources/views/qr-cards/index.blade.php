@extends('layouts.app')

@section('title', 'Kartu QR Siswa — Presensi MIN')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Master Siswa &amp; Keamanan Token</p>
            <h1 class="page-title">Cetak &amp; Kelola Kartu QR</h1>
            <p class="page-subtitle">
                Cetak kartu QR per kelas atau satuan. Regenerate token otomatis menonaktifkan kartu lama.
            </p>
        </div>

        <form method="GET" action="{{ route('qr-cards.index') }}" style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap;">
            @if($classrooms->isNotEmpty())
                <div class="field">
                    <label for="classroom_id">Pilih Kelas</label>
                    <select id="classroom_id" name="classroom_id">
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($selectedClassroom && $selectedClassroom->id === $classroom->id)>
                                Kelas {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary">Tampilkan</button>
            @endif
        </form>
    </div>

    @if($selectedClassroom)
        <div class="panel" style="margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
            <div>
                <strong>Kelas {{ $selectedClassroom->name }}</strong>
                <span class="tabular-nums" style="color:var(--muted);margin-left:0.5rem;">
                    ({{ $students->count() }} siswa aktif)
                </span>
            </div>

            @if($students->isNotEmpty())
                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                    <a href="{{ route('qr-cards.print', ['classroom_id' => $selectedClassroom->id, 'per_page' => 8]) }}"
                       target="_blank"
                       rel="noopener"
                       class="btn btn-primary">
                        Cetak A4 (8 Kartu/Hal)
                    </a>
                    <a href="{{ route('qr-cards.print', ['classroom_id' => $selectedClassroom->id, 'per_page' => 10]) }}"
                       target="_blank"
                       rel="noopener"
                       class="btn btn-secondary">
                        Cetak A4 (10 Kartu/Hal)
                    </a>
                </div>
            @endif
        </div>

        <div class="qr-preview-grid">
            @forelse($students as $student)
                <article class="qr-card-item">
                    <div class="qr-card-body">
                        <div class="qr-card-svg">
                            {!! $qrSvgs[$student->id] !!}
                        </div>
                        <div style="min-width:0;">
                            <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--accent);font-weight:700;">
                                Kelas {{ $selectedClassroom->name }}
                            </div>
                            <div style="font-weight:700;font-size:1rem;margin-top:0.15rem;word-break:break-word;">
                                {{ $student->name }}
                            </div>
                            <div class="tabular-nums mono" style="font-size:0.8125rem;color:var(--muted);margin-top:0.2rem;">
                                NISN: {{ $student->nisn }}
                            </div>
                            <div class="mono" style="font-size:0.6875rem;color:var(--subtle);margin-top:0.25rem;">
                                Token: {{ substr($student->qr_token, 0, 8) }}...
                            </div>
                        </div>
                    </div>

                    <div class="qr-card-actions">
                        <a href="{{ route('qr-cards.print', ['student_id' => $student->id, 'per_page' => 8]) }}"
                           target="_blank"
                           rel="noopener"
                           class="btn btn-secondary"
                           style="padding:0.35rem 0.65rem;font-size:0.75rem;">
                            Cetak Satuan
                        </a>

                        <form method="POST"
                              action="{{ route('qr-cards.regenerate', $student) }}"
                              onsubmit="return confirm('Regenerate QR untuk {{ $student->name }}? Kartu QR lama tidak akan bisa dipakai scan lagi.');">
                            @csrf
                            <button type="submit" class="btn btn-danger-outline">
                                Regenerate QR
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="panel" style="grid-column:1 / -1;text-align:center;color:var(--subtle);">
                    Tidak ada siswa aktif di kelas ini.
                </div>
            @endforelse
        </div>
    @endif
@endsection
