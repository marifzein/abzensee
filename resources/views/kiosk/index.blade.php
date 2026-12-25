@extends('layouts.app')

@section('title', 'Kios Scan Gerbang — Presensi MIN')

@section('content')
    <div id="kiosk-root"
         data-scan-url="{{ route('api.scan') }}"
         data-sync-url="{{ route('api.scan.sync') }}"
         data-gate-id="{{ $selectedGate?->id ?? '' }}"
         data-gate-code="{{ $selectedGate?->code ?? '' }}"
         data-gate-name="{{ $selectedGate?->name ?? '' }}"
         data-debounce-seconds="{{ $debounceSeconds }}">

        <div class="page-header">
            <div>
                <p class="page-kicker">Operasional Gerbang · Batas {{ substr($cutoffTime, 0, 5) }} WIB</p>
                <h1 class="page-title">Kios Scan USB 2D</h1>
                <p class="page-subtitle">Fokus otomatis ke pembaca kartu QR. Data offline ditampung di IndexedDB.</p>
            </div>

            <div style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap;">
                <div class="field">
                    <label for="gate-select">Gerbang Aktif</label>
                    <select id="gate-select" @disabled($gates->isEmpty())>
                        @forelse($gates as $gate)
                            <option value="{{ $gate->id }}"
                                    data-code="{{ $gate->code }}"
                                    @selected($selectedGate && $selectedGate->id === $gate->id)>
                                {{ $gate->name }}
                            </option>
                        @empty
                            <option value="">Belum ada gerbang aktif</option>
                        @endforelse
                    </select>
                </div>

                @if($selectedGate)
                    <a id="open-display-link"
                       href="{{ route('display.show', $selectedGate) }}"
                       target="_blank"
                       rel="noopener"
                       class="btn btn-secondary">
                        Buka Display TV
                    </a>
                @endif
            </div>
        </div>

        <div class="metrics-strip">
            <div class="metric-cell">
                <span class="metric-label">Status Koneksi</span>
                <span id="network-status" class="metric-value" style="font-size:0.95rem;">Memeriksa...</span>
            </div>
            <div class="metric-cell">
                <span class="metric-label">Antrean Offline</span>
                <span id="queue-count" class="metric-value tabular-nums">0</span>
            </div>
            <div class="metric-cell" style="display:flex;align-items:center;justify-content:flex-end;">
                <button id="sync-now-btn" type="button" class="btn btn-secondary" disabled>
                    Sinkronkan Antrean
                </button>
            </div>
        </div>

        <div class="grid-2">
            <div style="display:flex;flex-direction:column;gap:1.25rem;">
                <section class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Input Scanner USB HID</h2>
                        <div style="display:flex;align-items:center;gap:0.75rem;">
                            <span class="mono" style="font-size:0.75rem;color:var(--subtle);">Debounce {{ $debounceSeconds }}s</span>
                            <button id="camera-toggle-btn"
                                    type="button"
                                    class="btn btn-secondary"
                                    style="padding:0.25rem 0.6rem;font-size:0.75rem;">
                                Kamera QR: Mulai
                            </button>
                        </div>
                    </div>

                    <form id="scan-form" autocomplete="off" style="display:flex;gap:0.75rem;">
                        <input id="qr-input"
                               type="text"
                               placeholder="Arahkan kartu QR ke scanner..."
                               autofocus
                               autocomplete="off"
                               style="flex:1;font-family:var(--font-mono);">
                        <button type="submit" class="btn btn-primary">Proses</button>
                    </form>

                    <div id="camera-panel" hidden style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border);">
                        <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.75rem;">
                            <div class="field" style="flex:1;min-width:200px;">
                                <label for="camera-select">Pilih Kamera (Uji Coba)</label>
                                <select id="camera-select" disabled>
                                    <option value="">Memuat daftar kamera...</option>
                                </select>
                            </div>
                            <span id="camera-status" style="font-size:0.75rem;color:var(--subtle);">Kamera nonaktif</span>
                        </div>

                        <div id="camera-error" class="notice notice-error" hidden style="margin-bottom:0.75rem;"></div>

                        <video id="camera-preview"
                               autoplay
                               playsinline
                               muted
                               style="width:100%;max-height:260px;background:#0f172a;object-fit:cover;border:1px solid var(--border-strong);display:block;"></video>
                    </div>
                </section>

                <section id="kiosk-feedback" class="kiosk-feedback" aria-live="polite">
                    <span id="feedback-status" class="kiosk-status-label status-muted">SIAP MEMINDAI</span>
                    <p id="feedback-name" class="kiosk-student-name">Menunggu kartu siswa...</p>
                    <p id="feedback-meta" class="kiosk-meta">Pastikan kursor tetap berada pada kolom scanner.</p>
                </section>
            </div>

            <section class="panel" style="padding:0;">
                <div class="panel-header" style="padding:1rem 1rem 0.75rem;margin-bottom:0;">
                    <h2 class="panel-title">Scan Terakhir Hari Ini</h2>
                    <span class="tabular-nums" style="font-size:0.75rem;color:var(--subtle);">{{ now()->format('d/m/Y') }}</span>
                </div>

                <div class="table-wrap" style="border:none;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Jam</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="recent-scans-body">
                            @forelse($recentScans as $scan)
                                <tr>
                                    <td class="tabular-nums">{{ $scan->scanned_at?->format('H:i:s') ?? '-' }}</td>
                                    <td>{{ $scan->student?->name ?? '-' }}</td>
                                    <td class="tabular-nums">{{ $scan->student?->classroom?->name ?? '-' }}</td>
                                    <td>
                                        <span class="status-text {{ $scan->status->value === 'hadir' ? 'status-hadir' : 'status-terlambat' }}">
                                            {{ $scan->status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr data-empty-row>
                                    <td colspan="4" style="color:var(--subtle);text-align:center;padding:1.5rem;">
                                        Belum ada data scan hari ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/gate-kiosk.js') }}"></script>
@endpush
