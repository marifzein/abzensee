@extends('layouts.display')

@section('title', 'Display ' . $gate->name . ' — Presensi MIN')

@push('styles')
<style>
    .display-standby {
        margin: auto 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 2rem;
        flex-wrap: wrap;
    }

    .display-standby[hidden],
    .display-event-wrap[hidden] {
        display: none !important;
    }

    .display-event-wrap {
        margin: auto 0;
        width: 100%;
    }

    /* Kartu tunggal rounded tanpa border abu-abu keliling */
    .display-photo-card {
        width: 100%;
        box-sizing: border-box;
        background: #ffffff;
        border: none;
        border-left: 8px solid var(--accent, #0f5c4e);
        border-radius: 20px;
        padding: clamp(1.75rem, 3.5vw, 3rem);
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(260px, 0.85fr);
        gap: clamp(1.5rem, 3.5vw, 3.5rem);
        align-items: center;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
    }

    .display-photo-card.is-hadir {
        border-left-color: #059669;
    }

    .display-photo-card.is-terlambat {
        border-left-color: #b45309;
    }

    .display-photo-card.is-error {
        border-left-color: #dc2626;
    }

    .display-event-left {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: clamp(2rem, 5vh, 4rem);
        min-width: 0;
    }

    .display-event-clock {
        margin: 0;
        font-size: clamp(2.75rem, 5.5vw, 4.75rem);
        font-weight: 800;
        line-height: 1;
        letter-spacing: -0.03em;
        color: #0f172a;
    }

    .display-event-photo-wrap {
        width: 100%;
        max-width: 390px;
        aspect-ratio: 4 / 5;
        margin-left: auto;
        border-radius: 14px;
        border: none;
        background: #eef1f4;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .display-photo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center top;
        display: block;
    }

    .display-photo-initial {
        font-size: clamp(4.5rem, 8vw, 7rem);
        font-weight: 700;
        color: var(--muted, #64748b);
        line-height: 1;
    }

    .display-header {
        border-bottom: none;
    }

    @media (max-width: 860px) {
        .display-photo-card {
            grid-template-columns: 1fr;
            gap: 1.75rem;
        }

        .display-event-photo-wrap {
            max-width: 280px;
            margin: 0 auto;
        }
    }
</style>
@endpush

@section('content')
    <main id="display-root"
          class="display-shell"
          data-gate-code="{{ $gate->code }}"
          data-reset-ms="{{ $resetMs }}"
          data-persist-last-scan="1"
          data-show-photo="{{ ($showPhoto ?? true) ? '1' : '0' }}">

        <header class="display-header">
            <div>
                <p class="page-kicker" style="margin-bottom:0.2rem;">Presensi Harian MIN</p>
                <h1 style="margin:0;font-size:1.5rem;font-weight:700;">{{ $gate->name }}</h1>
            </div>
            <div style="text-align:right;">
                <div class="tabular-nums" style="font-size:0.875rem;color:var(--muted);">
                    Batas Masuk: <strong>{{ $cutoffTime }} WIB</strong>
                </div>
                <div id="display-date" style="color:var(--subtle);"></div>
            </div>
        </header>

        {{-- Mode Standby (sebelum ada scan) --}}
        <section id="display-standby" class="display-standby">
            <div>
                <p id="display-clock" class="display-clock tabular-nums">00:00:00</p>
                <p style="margin:1rem 0 0;font-size:1.25rem;color:var(--muted);">
                    Tempelkan kartu QR siswa pada pemindai gerbang.
                </p>
            </div>

            {{-- <div class="display-qr-frame">
                Area Scan QR
            </div> --}}
        </section>

        {{-- Mode Event (1 kartu rounded utuh) --}}
        <section id="display-event" hidden class="display-event-wrap">
            <div id="display-event-card" class="display-photo-card">
                <div class="display-event-left">
                    <p id="display-event-clock" class="display-event-clock tabular-nums">00:00:00</p>

                    <div>
                        <div id="display-event-status" class="kiosk-status-label" style="font-size:1rem;">HADIR</div>
                        <h2 id="display-event-name" style="margin:0.45rem 0 0;font-size:clamp(2.15rem, 4.5vw, 3.6rem);font-weight:700;letter-spacing:-0.02em;line-height:1.1;">
                            Nama Siswa
                        </h2>
                        <div style="margin-top:0.9rem;display:flex;gap:1.5rem;align-items:baseline;flex-wrap:wrap;">
                            <span id="display-event-class" style="font-size:1.5rem;font-weight:600;color:var(--muted);">Kelas</span>
                            <span id="display-event-time" class="tabular-nums" style="font-size:1.25rem;color:var(--subtle);">00:00:00 WIB</span>
                        </div>
                    </div>
                </div>

                <div id="display-event-photo-wrap" class="display-event-photo-wrap">
                    <img id="display-event-photo" src="" alt="" hidden class="display-photo-img">
                    <span id="display-event-initial" class="display-photo-initial">?</span>
                </div>
            </div>
        </section>

        <footer style="border-top:1px solid var(--border);padding-top:0.75rem;display:flex;justify-content:space-between;font-size:0.8125rem;color:var(--subtle);">
            <span>Kode Gerbang: <span class="mono">{{ $gate->code }}</span></span>
            <span>Layar Display</span>
        </footer>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('js/gate-display.js') }}?v={{ filemtime(public_path('js/gate-display.js')) }}"></script>
@endpush