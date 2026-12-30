@extends('layouts.app')

@section('title', 'Kenaikan Kelas 3 Mode — Presensi')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Operasional Kenaikan Kelas · {{ $setting->level->label() }}</p>
            <h1 class="page-title">Kenaikan Kelas &amp; Kelulusan</h1>
            <p class="page-subtitle">Semua perubahan disimpan sebagai Draft, lalu dikunci saat Finalisasi (histori presensi tetap utuh).</p>
        </div>

        @if($isAdmin)
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <a href="{{ route('promotions.index', ['mode' => 'auto_grade']) }}"
                   class="btn {{ $mode === 'auto_grade' ? 'btn-primary' : 'btn-secondary' }}">
                    Mode 1: Naik Otomatis
                </a>
                <a href="{{ route('promotions.index', ['mode' => 'random_cohort']) }}"
                   class="btn {{ $mode === 'random_cohort' ? 'btn-primary' : 'btn-secondary' }}">
                    Mode 2: Acak Angkatan
                </a>
                <a href="{{ route('promotions.index', ['mode' => 'manual_pull']) }}"
                   class="btn {{ $mode === 'manual_pull' ? 'btn-primary' : 'btn-secondary' }}">
                    Mode 3: Tarik Manual
                </a>
            </div>
        @endif
    </div>

    {{-- MODE 1: NAIK TINGKAT OTOMATIS --}}
    @if($isAdmin && $mode === 'auto_grade')
        <section class="panel" style="margin-bottom:1.5rem;">
            <div class="panel-header">
                <h2 class="panel-title">Mode 1: Naik Tingkat Otomatis</h2>
            </div>
            <p style="margin:0 0 1rem;font-size:0.875rem;color:var(--muted);">
                Memproses seluruh kelas aktif dari tingkat tertinggi ke terendah dalam satu transaksi:
                Tingkat {{ max($grades) }} otomatis ditandai <strong>Lulus</strong>, sedangkan tingkat di bawahnya dipetakan ke kelas paralel tingkat berikutnya.
            </p>
            <form method="POST" action="{{ route('promotions.auto.store') }}">
                @csrf
                <button type="submit" class="btn btn-primary" onclick="return confirm('Buat draft kenaikan tingkat otomatis untuk seluruh siswa aktif?')">
                    Buat Draft Naik Otomatis
                </button>
            </form>
        </section>
    @endif

    {{-- MODE 2: ACAK PER ANGKATAN --}}
    @if($isAdmin && $mode === 'random_cohort')
        <section class="panel" style="margin-bottom:1.5rem;">
            <div class="panel-header">
                <h2 class="panel-title">Mode 2: Acak Per Angkatan</h2>
            </div>

            <form method="GET" action="{{ route('promotions.index') }}" style="display:flex;gap:0.75rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem;">
                <input type="hidden" name="mode" value="random_cohort">
                <input type="hidden" name="preview" value="1">

                <div class="field">
                    <label for="source_grade">Angkatan Asal</label>
                    <select id="source_grade" name="source_grade">
                        @foreach($grades as $g)
                            @if($g < max($grades))
                                <option value="{{ $g }}" @selected($sourceGrade === $g)>Tingkat {{ $g }} &rarr; Tingkat {{ $g + 1 }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                @if($setting->use_track && $tracks->isNotEmpty())
                    <div class="field">
                        <label for="track">Filter Jurusan</label>
                        <select id="track" name="track">
                            <option value="">Semua Jurusan</option>
                            @foreach($tracks as $t)
                                <option value="{{ $t }}" @selected($selectedTrack === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <button type="submit" class="btn btn-secondary">Preview Pembagian Acak</button>
            </form>

            @if($randomPreview->isNotEmpty())
                <form method="POST" action="{{ route('promotions.random.store') }}">
                    @csrf
                    <input type="hidden" name="source_grade" value="{{ $sourceGrade }}">
                    <input type="hidden" name="track" value="{{ $selectedTrack }}">

                    <div class="table-wrap" style="margin-bottom:1rem;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>NISN</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas Asal</th>
                                    <th>Kelas Tujuan (Hasil Acak)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($randomPreview as $entry)
                                    <tr>
                                        <td class="tabular-nums mono">{{ $entry['student']->nisn }}</td>
                                        <td>{{ $entry['student']->name }}</td>
                                        <td>Kelas {{ $entry['student']->classroom?->name }}</td>
                                        <td style="font-weight:600;color:var(--accent);">
                                            Kelas {{ $entry['to_classroom']->name }}
                                            <input type="hidden" name="assignments[{{ $entry['student']->id }}]" value="{{ $entry['to_classroom']->id }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Draft Acak ({{ $randomPreview->count() }} Siswa)</button>
                </form>
            @elseif(request()->boolean('preview'))
                <p style="margin:0;font-size:0.875rem;color:var(--subtle);">
                    Tidak ditemukan siswa aktif atau kelas tujuan yang cocok untuk angkatan/jurusan tersebut.
                </p>
            @endif
        </section>
    @endif

    {{-- MODE 3: TARIK MANUAL BERBASIS KELAS TUJUAN --}}
    @if($mode === 'manual_pull')
        <section class="panel" style="margin-bottom:1.5rem;">
            <div class="panel-header">
                <h2 class="panel-title">Mode 3: Tarik Manual ke Kelas Tujuan</h2>
            </div>

            <form method="GET" action="{{ route('promotions.index') }}" style="display:flex;gap:0.75rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem;">
                <input type="hidden" name="mode" value="manual_pull">

                <div class="field">
                    <label for="target_classroom_id">Kelas Tujuan</label>
                    <select id="target_classroom_id" name="target_classroom_id">
                        @foreach($allowedTargetClassrooms as $cls)
                            <option value="{{ $cls->id }}" @selected($targetClassroom && $targetClassroom->id === $cls->id)>
                                Kelas {{ $cls->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="from_classroom_id">Filter Kelas Asal</label>
                    <select id="from_classroom_id" name="from_classroom_id">
                        <option value="">Semua Kelas Asal</option>
                        @foreach($allActiveClassrooms as $cls)
                            @if(!$targetClassroom || $cls->id !== $targetClassroom->id)
                                <option value="{{ $cls->id }}" @selected($fromClassroomId === $cls->id)>Kelas {{ $cls->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="search-student">Cari Nama / NISN</label>
                    <input id="search-student" type="text" name="q" value="{{ $search }}" placeholder="Ketik nama atau NISN...">
                </div>

                <button type="submit" class="btn btn-secondary">Cari Siswa</button>
            </form>

            @if($targetClassroom)
                <form method="POST" action="{{ route('promotions.manual.pull') }}">
                    @csrf
                    <input type="hidden" name="target_classroom_id" value="{{ $targetClassroom->id }}">

                    <div class="table-wrap" style="margin-bottom:1rem;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;"><input id="select-all-manual" type="checkbox" aria-label="Pilih semua"></th>
                                    <th>NISN</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas Saat Ini</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($candidateStudents as $student)
                                    <tr>
                                        <td><input class="manual-checkbox" type="checkbox" name="student_ids[]" value="{{ $student->id }}"></td>
                                        <td class="tabular-nums mono">{{ $student->nisn }}</td>
                                        <td>{{ $student->name }}</td>
                                        <td>Kelas {{ $student->classroom?->name }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" style="text-align:center;color:var(--subtle);padding:1.25rem;">
                                            Tidak ada kandidat siswa (siswa yang sudah masuk draft otomatis dikecualikan).
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($candidateStudents->isNotEmpty())
                        <button type="submit" class="btn btn-primary">
                            Tambahkan ke Draft Kelas {{ $targetClassroom->name }}
                        </button>
                    @endif
                </form>
            @else
                <p style="margin:0;color:var(--subtle);">Belum ada kelas aktif yang diampu.</p>
            @endif
        </section>
    @endif

    {{-- DAFTAR BATCH: DRAFT / FINALIZED / ROLLED BACK --}}
    <section class="panel" style="padding:0;">
        <div class="panel-header" style="padding:1rem 1rem 0.75rem;margin-bottom:0;">
            <h2 class="panel-title">Riwayat &amp; Draft Batch Kenaikan Kelas</h2>
        </div>

        <div style="display:flex;flex-direction:column;gap:0;">
            @forelse($batches as $batch)
                @php
                    $postCount = $postFinalizeAttendanceCounts[$batch->id] ?? 0;
                @endphp
                <div style="padding:1rem;border-bottom:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:0.75rem;">
                        <div>
                            <strong>Batch #{{ $batch->id }}</strong>
                            <span style="margin-left:0.5rem;font-size:0.8125rem;color:var(--muted);">
                                Mode: {{ $batch->mode }} · {{ $batch->items->count() }} siswa ·
                                {{ $batch->notes }}
                            </span>
                        </div>

                        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                            <span class="status-text {{ $batch->status === 'finalized' ? 'status-hadir' : ($batch->status === 'rolled_back' ? 'status-error' : 'status-terlambat') }}">
                                {{ strtoupper($batch->status) }}
                            </span>

                            @if($batch->status === 'draft')
                                <form method="POST" action="{{ route('promotions.finalize', $batch) }}" onsubmit="return confirm('Finalisasi Batch #{{ $batch->id }}? Data kelas siswa akan diperbarui dan batch akan dikunci.');">
                                    @csrf
                                    <button type="submit" class="btn btn-primary" style="padding:0.35rem 0.75rem;font-size:0.8125rem;">
                                        Finalisasi
                                    </button>
                                </form>
                            @elseif($isAdmin && $batch->status === 'finalized')
                                @if($postCount > 0)
                                    <span class="status-text status-error" style="font-size:0.75rem;">
                                        Peringatan: ada {{ $postCount }} absensi baru setelah finalisasi
                                    </span>
                                @endif
                                <form method="POST" action="{{ route('promotions.rollback', $batch) }}" onsubmit="return confirm('{{ $postCount > 0 ? "PERINGATAN: Sudah ada {$postCount} absensi baru setelah finalisasi. " : "" }}Rollback Batch #{{ $batch->id }} ke kelas & status asal?');">
                                    @csrf
                                    <button type="submit" class="btn btn-danger-outline">
                                        Rollback
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if($batch->items->isNotEmpty())
                        <details>
                            <summary style="cursor:pointer;font-size:0.8125rem;color:var(--accent);font-weight:600;">
                                Lihat daftar siswa ({{ $batch->items->count() }})
                            </summary>
                            <div class="table-wrap" style="margin-top:0.65rem;">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>NISN</th>
                                            <th>Nama</th>
                                            <th>Dari</th>
                                            <th>Ke</th>
                                            @if($batch->status === 'draft')
                                                <th style="width:90px;">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($batch->items as $item)
                                            <tr>
                                                <td class="tabular-nums mono">{{ $item->student?->nisn ?? '-' }}</td>
                                                <td>{{ $item->student?->name ?? '-' }}</td>
                                                <td>Kelas {{ $item->fromClassroom?->name ?? '-' }}</td>
                                                <td>
                                                    @if($item->to_status === 'graduated')
                                                        <span class="status-text status-terlambat">Lulus</span>
                                                    @else
                                                        Kelas {{ $item->toClassroom?->name ?? '-' }}
                                                    @endif
                                                </td>
                                                @if($batch->status === 'draft')
                                                    <td>
                                                        <form method="POST" action="{{ route('promotions.items.destroy', $item) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-danger-outline">Batal</button>
                                                        </form>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>
            @empty
                <div style="padding:1.5rem;text-align:center;color:var(--subtle);">
                    Belum ada batch kenaikan kelas.
                </div>
            @endforelse
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const selectAll = document.getElementById('select-all-manual');
    const boxes = document.querySelectorAll('.manual-checkbox');
    selectAll?.addEventListener('change', () => {
        boxes.forEach((box) => { box.checked = selectAll.checked; });
    });
})();
</script>
@endpush
