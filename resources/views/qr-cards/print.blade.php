<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $printTitle }} — Presensi MIN</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="print-toolbar no-print">
        <div>
            <strong>{{ $printTitle }}</strong>
            <span style="color:var(--muted);font-size:0.875rem;margin-left:0.5rem;">
                Layout {{ $perPage }} kartu per halaman A4
            </span>
        </div>

        <div style="display:flex;gap:0.75rem;align-items:center;">
            <a href="{{ request()->fullUrlWithQuery(['per_page' => $perPage === 8 ? 10 : 8]) }}" class="btn btn-secondary">
                Ganti ke {{ $perPage === 8 ? '10' : '8' }} Kartu/Hal
            </a>
            <button type="button" onclick="window.print()" class="btn btn-primary">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    @foreach($pages as $pageStudents)
        <section class="print-sheet">
            <div class="{{ $perPage === 10 ? 'print-grid-10' : 'print-grid-8' }}">
                @foreach($pageStudents as $student)
                    <article class="print-card">
                        <div class="print-card-info">
                            <div>
                                <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#0f5c4e;">
                                    {{ $schoolName }}
                                </div>
                                <div style="font-size:13px;font-weight:700;color:#0f172a;margin-top:3px;line-height:1.25;">
                                    {{ $student->name }}
                                </div>
                            </div>

                            <div style="margin-top:8px;">
                                <div class="tabular-nums mono" style="font-size:11px;color:#334155;">
                                    NISN: {{ $student->nisn }}
                                </div>
                                <div style="font-size:11px;font-weight:700;color:#0f172a;margin-top:2px;">
                                    Kelas {{ $student->classroom?->name ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div style="flex-shrink:0;border:1px solid #cbd5e1;padding:2px;background:#ffffff;">
                            {!! $qrSvgs[$student->id] !!}
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</body>
</html>
