@extends('layouts.app')

@section('title', 'Foto Siswa — Presensi MIN')

@push('styles')
<style>
    /* .sp-pagination svg {
        width: 1rem;
        height: 1rem;
        flex-shrink: 0;
    } */

    .sp-wrap {
        max-width: 1280px;
        margin: 0 auto;
    }

    .sp-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 0.75rem 1rem;
        flex-wrap: wrap;
        margin-bottom: 1.25rem;
    }

    .sp-header h1 {
        margin: 0;
        font-size: clamp(1.35rem, 2.5vw, 1.85rem);
        line-height: 1.2;
    }

    .sp-alert {
        margin-bottom: 1rem;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        font-size: 0.9rem;
        border: 1px solid var(--border);
    }

    .sp-alert--ok {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #065f46;
    }

    .sp-alert--err {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    .sp-filter {
        display: grid;
        grid-template-columns: minmax(170px, 220px) minmax(200px, 1fr) auto auto;
        gap: 0.75rem;
        align-items: end;
        margin-bottom: 1.5rem;
        padding: 1rem;
        border: 1px solid var(--border);
        background: #fff;
        border-radius: 10px;
    }

    .sp-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        min-width: 0;
    }

    .sp-label {
        font-size: 0.8125rem;
        color: var(--muted);
        font-weight: 500;
    }

    .sp-control {
        width: 100%;
        box-sizing: border-box;
        padding: 0.6rem 0.7rem;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: #fff;
        color: inherit;
        font-size: 0.925rem;
        min-height: 42px;
    }

    .sp-check {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        min-height: 42px;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
    }

    .sp-check input {
        width: 18px;
        height: 18px;
        margin: 0;
        flex-shrink: 0;
    }

    .sp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        padding: 0.6rem 1rem;
        min-height: 42px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        box-sizing: border-box;
        transition: opacity 0.15s ease, background-color 0.15s ease;
    }

    .sp-btn:hover {
        opacity: 0.92;
    }

    .sp-btn--dark {
        background: #0f172a;
        color: #fff;
    }

    .sp-btn--teal {
        background: #0f766e;
        color: #fff;
        width: 100%;
    }

    .sp-btn--outline {
        background: #fff;
        color: #334155;
        border-color: var(--border);
        font-size: 0.8125rem;
        min-height: 38px;
        padding: 0.45rem 0.65rem;
    }

    .sp-btn--danger {
        background: #fff;
        color: #b91c1c;
        border-color: #fecaca;
        width: 100%;
        min-height: 38px;
        font-size: 0.8125rem;
    }

    .sp-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
    }

    .sp-card {
        border: 1px solid var(--border);
        background: #fff;
        border-radius: 10px;
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
        min-width: 0;
    }

    .sp-student-top {
        display: flex;
        gap: 0.85rem;
        align-items: center;
        min-width: 0;
    }

    .sp-avatar {
        width: 76px;
        height: 76px;
        border-radius: 10px;
        object-fit: cover;
        object-position: center top;
        border: 1px solid var(--border);
        flex-shrink: 0;
        background: #f8fafc;
    }

    .sp-avatar--empty {
        display: flex;
        align-items: center;
        justify-content: center;
        border-style: dashed;
        font-size: 0.75rem;
        color: var(--subtle);
        text-align: center;
        padding: 0.25rem;
        box-sizing: border-box;
    }

    .sp-meta {
        min-width: 0;
        flex: 1;
    }

    .sp-name {
        margin: 0 0 0.2rem;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .sp-sub {
        font-size: 0.8125rem;
        color: var(--muted);
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .sp-sub--walas {
        color: var(--subtle);
    }

    .sp-actions-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
    }

    .sp-file-hidden {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }

    .sp-file-hint {
        font-size: 0.75rem;
        color: var(--muted);
        min-height: 1rem;
        overflow-wrap: anywhere;
    }

    .sp-upload-form {
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
        margin-top: auto;
    }

    /* .sp-pagination {
        margin-top: 1.5rem;
        overflow-x: auto;
    } */

    @media (max-width: 1024px) {
        .sp-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .sp-filter {
            grid-template-columns: 1fr;
            padding: 0.85rem;
            gap: 0.65rem;
        }

        .sp-check {
            white-space: normal;
            min-height: 36px;
        }

        .sp-grid {
            grid-template-columns: 1fr;
            gap: 0.85rem;
        }

        .sp-card {
            padding: 0.9rem;
        }

        .sp-avatar {
            width: 84px;
            height: 84px;
        }
    }
</style>
@endpush

@section('content')
    <div class="sp-wrap">
        <div class="sp-header">
            <div>
                <p class="page-kicker" style="margin-bottom:0.2rem;">Master Data · Kamera HP &amp; PC</p>
                <h1>Foto Siswa</h1>
            </div>
        </div>

        @if (session('status'))
            <div class="sp-alert sp-alert--ok">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="sp-alert sp-alert--err">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Filter Kelas & Nama --}}
        <form method="GET" action="{{ route('student-photos.index') }}" class="sp-filter">
            <div class="sp-field">
                <label for="classroom_id" class="sp-label">Kelas</label>
                <select id="classroom_id" name="classroom_id" class="sp-control">
                    <option value="0">Semua Kelas</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected($classroomId === $classroom->id)>
                            {{ $classroom->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sp-field">
                <label for="q" class="sp-label">Cari Nama / NISN</label>
                <input id="q" type="text" name="q" value="{{ $search }}"
                       placeholder="Ketik nama atau NISN..." class="sp-control">
            </div>

            <label class="sp-check">
                <input type="checkbox" name="only_empty" value="1" @checked($onlyEmpty)>
                <span>Belum ada foto saja</span>
            </label>

            <button type="submit" class="sp-btn sp-btn--dark">
                Filter
            </button>
        </form>

        {{-- Grid Kartu Siswa --}}
        <div class="sp-grid">
            @forelse ($students as $student)
                @php
                    $cameraInputId = 'photo-cam-' . $student->id;
                    $galleryInputId = 'photo-gal-' . $student->id;
                    $previewId = 'photo-preview-' . $student->id;
                    $hintId = 'photo-hint-' . $student->id;
                @endphp

                <article class="sp-card" data-student-card>
                    <div class="sp-student-top">
                        @if ($student->photo_url)
                            <img id="{{ $previewId }}"
                                 src="{{ $student->photo_url }}"
                                 data-original-src="{{ $student->photo_url }}"
                                 alt="{{ $student->name }}"
                                 class="sp-avatar">
                        @else
                            <img id="{{ $previewId }}"
                                 src=""
                                 data-original-src=""
                                 alt="{{ $student->name }}"
                                 class="sp-avatar"
                                 hidden>
                            <div class="sp-avatar sp-avatar--empty" data-empty-avatar>
                                Belum<br>Ada Foto
                            </div>
                        @endif

                        <div class="sp-meta">
                            <h2 class="sp-name">{{ $student->name }}</h2>
                            <div class="sp-sub tabular-nums">NISN: {{ $student->nisn }}</div>
                            <div class="sp-sub">Kelas: <strong>{{ $student->classroom?->name ?? '-' }}</strong></div>
                            <div class="sp-sub sp-sub--walas">
                                Walas: {{ $student->classroom?->homeroomTeacher?->name ?? '-' }}
                            </div>
                        </div>
                    </div>

                    <form method="POST"
                          action="{{ route('student-photos.store', $student) }}"
                          enctype="multipart/form-data"
                          class="sp-upload-form"
                          data-photo-form>
                        @csrf

                        {{-- Input terpisah: kamera langsung (HP) & galeri/file (HP & PC) --}}
                        <input id="{{ $cameraInputId }}"
                               type="file"
                               accept="image/*"
                               capture="environment"
                               class="sp-file-hidden"
                               data-photo-input
                               data-preview-id="{{ $previewId }}"
                               data-hint-id="{{ $hintId }}">

                        <input id="{{ $galleryInputId }}"
                               type="file"
                               name="photo"
                               accept="image/jpeg,image/png,image/webp"
                               class="sp-file-hidden"
                               data-photo-input
                               data-gallery-target="1"
                               data-preview-id="{{ $previewId }}"
                               data-hint-id="{{ $hintId }}">

                        <div class="sp-actions-row">
                            <label for="{{ $cameraInputId }}" class="sp-btn sp-btn--outline">
                                Kamera HP
                            </label>
                            <label for="{{ $galleryInputId }}" class="sp-btn sp-btn--outline">
                                Pilih File
                            </label>
                        </div>

                        <div id="{{ $hintId }}" class="sp-file-hint">
                            Belum ada file baru dipilih.
                        </div>

                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
                            <button type="submit" class="btn btn-primary">
                                Simpan Foto
                            </button>

                            @if ($student->photo_path)
                                <button type="submit"
                                        form="delete-photo-{{ $student->id }}"
                                        class="btn btn-danger-outline"
                                        style="padding:0.525rem 0.875rem; font-size:0.875rem;"
                                        onclick="return confirm('Hapus foto {{ $student->name }}?');">
                                    Hapus Foto
                                </button>
                            @endif
                        </div>
                    </form>

                    @if ($student->photo_path)
                        <form id="delete-photo-{{ $student->id }}"
                              method="POST"
                              action="{{ route('student-photos.destroy', $student) }}"
                              style="display:none;">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </article>
            @empty
                <p style="color:var(--muted);grid-column:1/-1;">Tidak ada siswa yang sesuai filter.</p>
            @endforelse
        </div>

        <div class="sp-pagination">
            {{ $students->links() }}
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const forms = document.querySelectorAll('[data-photo-form]');

    forms.forEach((form) => {
        const card = form.closest('[data-student-card]');
        const inputs = form.querySelectorAll('[data-photo-input]');
        const galleryInput = form.querySelector('[data-gallery-target="1"]');

        inputs.forEach((input) => {
            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;

                // Jika foto diambil dari Kamera HP, salin FileList ke input `name="photo"` agar ikut terkirim.
                if (input !== galleryInput && galleryInput && typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    galleryInput.files = dt.files;
                }

                const previewId = input.dataset.previewId;
                const hintId = input.dataset.hintId;
                const img = previewId ? document.getElementById(previewId) : null;
                const emptyBox = card?.querySelector('[data-empty-avatar]');
                const hint = hintId ? document.getElementById(hintId) : null;

                if (img) {
                    const objectUrl = URL.createObjectURL(file);
                    img.src = objectUrl;
                    img.hidden = false;
                    img.onload = () => URL.revokeObjectURL(objectUrl);
                }

                if (emptyBox) {
                    emptyBox.hidden = true;
                }

                if (hint) {
                    const kb = Math.round(file.size / 1024);
                    hint.textContent = `Siap simpan: ${file.name} (${kb} KB)`;
                }
            });
        });

        form.addEventListener('submit', (e) => {
            if (!galleryInput || !galleryInput.files || galleryInput.files.length === 0) {
                e.preventDefault();
                alert('Pilih atau ambil foto siswa terlebih dahulu.');
            }
        });
    });
})();
</script>
@endpush