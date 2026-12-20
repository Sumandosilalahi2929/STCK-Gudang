@if ($paginator->hasPages())
<div class="mt" style="display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;">
    @if ($paginator->onFirstPage()) <span class="btn secondary sm" style="opacity:.45">← Sebelumnya</span>
    @else <a class="btn secondary sm" href="{{ $paginator->previousPageUrl() }}">← Sebelumnya</a> @endif
    <span class="muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} ({{ number_format($paginator->total(), 0, ',', '.') }} transaksi)</span>
    @if ($paginator->hasMorePages()) <a class="btn secondary sm" href="{{ $paginator->nextPageUrl() }}">Berikutnya →</a>
    @else <span class="btn secondary sm" style="opacity:.4">Berikutnya →</span> @endif
</div>
@endif
