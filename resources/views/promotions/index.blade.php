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
            <form method="POST" action="{{ route('promotions.auto.store') }}" class="js-swal-confirm"
                  data-swal-title="Buat Draft Naik Otomatis?"
                  data-swal-text="Buat draft kenaikan tingkat otomatis untuk seluruh siswa aktif?"
                  data-swal-confirm="Ya, Buat Draft">
                @csrf
                <button type="submit" class="btn btn-primary">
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
                            {{-- @if(!$targetClassroom || $cls->id !== $targetClassroom->id) --}}
                                <option value="{{ $cls->id }}" @selected($fromClassroomId === $cls->id)>Kelas {{ $cls->name }}</option>
                            {{-- @endif --}}
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="search-student">Cari Nama / NISN</label>
                    <input id="search-student" type="text" name="q" value="{{ $search }}" placeholder="Ketik nama atau NISN...">
                </div>

                <button type="submit" class="btn btn-primary">Cari Siswa</button>
            </form>

            @if($targetClassroom)
                <form id="manual-pull-form" method="POST" action="{{ route('promotions.manual.pull') }}">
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
                        {{-- pagination --}}
                        @if($candidateStudents->hasPages())
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:1rem;font-size:0.85rem;">
                                <span style="color:var(--muted);">
                                    Halaman {{ $candidateStudents->currentPage() }} dari {{ $candidateStudents->lastPage() }} ({{ $candidateStudents->total() }} siswa)
                                </span>
                                <div style="display:flex;gap:0.4rem;">
                                    @if($candidateStudents->onFirstPage())
                                        <button type="button" class="btn btn-secondary" disabled>&laquo; Prev</button>
                                    @else
                                        <a href="{{ $candidateStudents->previousPageUrl() }}" class="btn btn-secondary">&laquo; Prev</a>
                                    @endif

                                    @if($candidateStudents->hasMorePages())
                                        <a href="{{ $candidateStudents->nextPageUrl() }}" class="btn btn-secondary">Next &raquo;</a>
                                    @else
                                        <button type="button" class="btn btn-secondary" disabled>Next &raquo;</button>
                                    @endif
                                </div>
                            </div>
                        @endif
                        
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
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <div>
                            <strong>Batch #{{ $batch->id }}</strong>
                            <span style="margin-left:0.5rem;font-size:0.8125rem;color:var(--muted);">
                                Mode: {{ $batch->mode }} · {{ $batch->items_count }} siswa ·
                                {{ $batch->notes }}
                            </span>
                        </div>

                        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                            <span class="status-text {{ $batch->status === 'finalized' ? 'status-hadir' : ($batch->status === 'rolled_back' ? 'status-error' : 'status-terlambat') }}">
                                {{ strtoupper($batch->status) }}
                            </span>

                            @if($batch->items_count > 0)
                                <button
                                    type="button"
                                    class="btn btn-secondary js-open-batch-modal"
                                    style="padding:0.35rem 0.75rem;font-size:0.8125rem;"
                                    data-batch-title="Batch #{{ $batch->id }} — {{ strtoupper($batch->status) }}"
                                    data-url="{{ route('promotions.index', ['mode' => $mode, 'items_only' => 1, 'batch_id' => $batch->id]) }}"
                                >
                                    Lihat daftar siswa ({{ $batch->items_count }})
                                </button>
                            @endif

                            @if($batch->status === 'draft')
                                <form method="POST" action="{{ route('promotions.finalize', $batch) }}" class="js-swal-confirm"
                                      data-swal-title="Finalisasi Batch #{{ $batch->id }}?"
                                      data-swal-text="Data kelas siswa akan diperbarui dan batch akan dikunci."
                                      data-swal-confirm="Ya, Finalisasi">
                                    @csrf
                                    <button type="submit" class="btn btn-primary" style="padding:0.35rem 0.75rem;font-size:0.8125rem;">
                                        Finalisasi
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('promotions.destroy', $batch) }}" class="js-swal-confirm"
                                      data-swal-title="Hapus Draft Batch #{{ $batch->id }}?"
                                      data-swal-text="Draft dan seluruh item siswa di dalamnya akan dihapus permanen."
                                      data-swal-confirm="Ya, Hapus"
                                      data-swal-color="#dc2626"
                                      data-swal-icon="warning">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger-outline" style="padding:0.35rem 0.75rem;font-size:0.8125rem;">
                                        Hapus Draft
                                    </button>
                                </form>
                            @elseif($isSuperAdmin && $batch->status === 'finalized')
                                @if($postCount > 0)
                                    <span class="status-text status-error" style="font-size:0.75rem;">
                                        Peringatan: ada {{ $postCount }} absensi baru setelah finalisasi
                                    </span>
                                @endif
                                <form method="POST" action="{{ route('promotions.rollback', $batch) }}" class="js-swal-confirm"
                                      data-swal-title="Rollback Batch #{{ $batch->id }}?"
                                      data-swal-text="{{ $postCount > 0 ? "PERINGATAN: Sudah ada {$postCount} absensi baru setelah finalisasi. " : '' }}Kembalikan ke kelas & status asal?"
                                      data-swal-confirm="Ya, Rollback"
                                      data-swal-color="#dc2626"
                                      data-swal-icon="warning">
                                    @csrf
                                    <button type="submit" class="btn btn-danger-outline">
                                        Rollback
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div style="padding:1.5rem;text-align:center;color:var(--subtle);">
                    Belum ada batch kenaikan kelas.
                </div>
            @endforelse
        </div>
    </section>

    <div id="batch-items-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,0.55);padding:1.25rem;overflow:auto;">
        <div style="max-width:860px;margin:2rem auto;background:#fff;border-radius:12px;border:1px solid var(--border);overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,0.25);">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:0.9rem 1.15rem;border-bottom:1px solid var(--border);">
                <strong id="batch-modal-title">Daftar Siswa Batch</strong>
                <button type="button" id="batch-modal-close" class="btn btn-secondary" style="padding:0.25rem 0.6rem;">Tutup</button>
            </div>
            <div id="batch-modal-body" style="padding:1rem 1.15rem;max-height:70vh;overflow:auto;">
                Memuat data...
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    // Persistensi centang Mode 3 (Tarik Manual) lintas halaman pagination
    (() => {
        const form = document.getElementById('manual-pull-form');
        if (!form) return;

        const targetId = form.querySelector('input[name="target_classroom_id"]')?.value || 'default';
        const storageKey = `promotion_manual_selected_${targetId}`;
        const submitBtn = document.getElementById('manual-pull-submit');
        const selectAll = document.getElementById('select-all-manual');
        const boxes = Array.from(form.querySelectorAll('.manual-checkbox'));

        const loadSelected = () => {
            try {
                return new Set(JSON.parse(sessionStorage.getItem(storageKey) || '[]').map(String));
            } catch {
                return new Set();
            }
        };

        const saveSelected = (set) => {
            sessionStorage.setItem(storageKey, JSON.stringify(Array.from(set)));
            if (submitBtn) {
                const baseLabel = submitBtn.dataset.baseLabel || submitBtn.textContent.trim();
                submitBtn.dataset.baseLabel = baseLabel;
                submitBtn.textContent = set.size > 0 ? `${baseLabel} (${set.size} dipilih)` : baseLabel;
            }
        };

        const selected = loadSelected();

        boxes.forEach((box) => {
            if (selected.has(String(box.value))) {
                box.checked = true;
            }
            box.addEventListener('change', () => {
                if (box.checked) selected.add(String(box.value));
                else selected.delete(String(box.value));
                saveSelected(selected);
            });
        });

        selectAll?.addEventListener('change', () => {
            boxes.forEach((box) => {
                box.checked = selectAll.checked;
                if (box.checked) selected.add(String(box.value));
                else selected.delete(String(box.value));
            });
            saveSelected(selected);
        });

        saveSelected(selected);

        form.addEventListener('submit', () => {
            const visibleIds = new Set(boxes.map((b) => String(b.value)));
            selected.forEach((id) => {
                if (!visibleIds.has(id)) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'student_ids[]';
                    hidden.value = id;
                    form.appendChild(hidden);
                }
            });
            sessionStorage.removeItem(storageKey);
        });
    })();

    // Konfirmasi SweetAlert2 (dengan fallback ke confirm() kalau Swal belum tersedia)
    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form.js-swal-confirm');
        if (!form || form.dataset.swalConfirmed === '1') return;

        e.preventDefault();

        const title = form.dataset.swalTitle || 'Konfirmasi';
        const text = form.dataset.swalText || 'Lanjutkan tindakan ini?';
        const confirmText = form.dataset.swalConfirm || 'Ya, Lanjutkan';
        const confirmColor = form.dataset.swalColor || '#2563eb';
        const icon = form.dataset.swalIcon || 'warning';

        const submitNow = () => {
            form.dataset.swalConfirmed = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        };

        if (typeof window.Swal === 'undefined') {
            if (window.confirm(text)) submitNow();
            return;
        }

        window.Swal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Batal',
            confirmButtonColor: confirmColor,
            reverseButtons: true,
        }).then((res) => {
            if (res.isConfirmed) submitNow();
        });
    });

    // Modal daftar siswa per batch
    const modal = document.getElementById('batch-items-modal');
    const modalTitle = document.getElementById('batch-modal-title');
    const modalBody = document.getElementById('batch-modal-body');
    const closeBtn = document.getElementById('batch-modal-close');

    const bindPageButtons = () => {
        modalBody.querySelectorAll('.js-batch-page').forEach((btn) => {
            btn.addEventListener('click', () => loadPage(btn.dataset.url));
        });
    };

    const loadPage = async (url) => {
        modalBody.innerHTML = '<p style="margin:0;color:var(--muted);">Memuat data...</p>';
        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            modalBody.innerHTML = await res.text();
            bindPageButtons();
        } catch (err) {
            modalBody.innerHTML = '<p style="margin:0;color:#b91c1c;">Gagal memuat daftar siswa.</p>';
        }
    };

    document.querySelectorAll('.js-open-batch-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            modalTitle.textContent = btn.dataset.batchTitle;
            modal.style.display = 'block';
            loadPage(btn.dataset.url);
        });
    });

    const closeModal = () => { modal.style.display = 'none'; };
    closeBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal.style.display === 'block') closeModal(); });
})();
</script>
@endpush