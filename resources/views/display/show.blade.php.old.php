@extends('layouts.display')

@section('title', 'Display ' . $gate->name . ' — Presensi MIN')

@section('content')
    <main id="display-root"
          class="display-shell"
          data-gate-code="{{ $gate->code }}"
          data-reset-ms="{{ $resetMs }}"
          data-persist-last-scan="1">

        <header class="display-header">
            <div>
                <p class="page-kicker" style="margin-bottom:0.2rem;">Presensi Harian MIN</p>
                <h1 style="margin:0;font-size:1.5rem;font-weight:700;">{{ $gate->name }}</h1>
            </div>
            <div style="text-align:right;">
                <div class="tabular-nums" style="font-size:0.875rem;color:var(--muted);">
                    Batas Masuk: <strong>{{ $cutoffTime }} WIB</strong>
                </div>
                <div id="display-date" style="font-size:0.875rem;color:var(--subtle);"></div>
            </div>
        </header>

        <section id="display-standby" style="display:flex;align-items:center;justify-content:space-between;gap:2rem;flex-wrap:wrap;margin:auto 0;">
            <div>
                <p id="display-clock" class="display-clock tabular-nums">00:00:00</p>
                <p style="margin:1rem 0 0;font-size:1.25rem;color:var(--muted);">
                    Tempelkan kartu QR siswa pada pemindai gerbang.
                </p>
            </div>

            <div class="display-qr-frame">
                Area Scan QR
            </div>
        </section>

        <section id="display-event" hidden style="margin:auto 0;">
            <div id="display-event-card" class="display-event-card">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
                    <div id="display-event-status" class="kiosk-status-label" style="font-size:1rem;">HADIR</div>
                    <span style="font-size:0.8125rem;color:var(--subtle);text-transform:uppercase;letter-spacing:0.06em;">
                        Scan Terakhir
                    </span>
                </div>
                <h2 id="display-event-name" style="margin:0.35rem 0 0;font-size:clamp(2.25rem, 5vw, 3.75rem);font-weight:700;letter-spacing:-0.02em;">
                    Nama Siswa
                </h2>
                <div style="margin-top:0.75rem;display:flex;gap:1.5rem;align-items:baseline;flex-wrap:wrap;">
                    <span id="display-event-class" style="font-size:1.5rem;font-weight:600;color:var(--muted);">Kelas</span>
                    <span id="display-event-time" class="tabular-nums" style="font-size:1.25rem;color:var(--subtle);">00:00:00 WIB</span>
                </div>
            </div>
        </section>

        <footer style="border-top:1px solid var(--border);padding-top:0.75rem;display:flex;justify-content:space-between;font-size:0.8125rem;color:var(--subtle);">
            <span>Kode Gerbang: <span class="mono">{{ $gate->code }}</span></span>
            <span>Mode Layar Eksternal</span>
        </footer>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('js/gate-display.js') }}"></script>
@endpush
