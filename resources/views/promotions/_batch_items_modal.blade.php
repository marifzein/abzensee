<div class="table-wrap">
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
            @forelse($items as $item)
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
            @empty
                <tr>
                    <td colspan="{{ $batch->status === 'draft' ? 5 : 4 }}" style="text-align:center;color:var(--subtle);">
                        Tidak ada data siswa.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($items->hasPages())
    <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-top:0.85rem;font-size:0.85rem;">
        <span style="color:var(--muted);">
            Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }} ({{ $items->total() }} siswa)
        </span>
        <div style="display:flex;gap:0.4rem;">
            @if($items->onFirstPage())
                <button type="button" class="btn btn-secondary" disabled>&laquo; Prev</button>
            @else
                <button type="button" class="btn btn-secondary js-batch-page" data-url="{{ $items->previousPageUrl() }}">&laquo; Prev</button>
            @endif

            @if($items->hasMorePages())
                <button type="button" class="btn btn-secondary js-batch-page" data-url="{{ $items->nextPageUrl() }}">Next &raquo;</button>
            @else
                <button type="button" class="btn btn-secondary" disabled>Next &raquo;</button>
            @endif
        </div>
    </div>
@endif