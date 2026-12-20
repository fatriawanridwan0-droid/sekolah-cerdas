@if ($paginator->hasPages())
<div class="pagination">
  <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} ({{ number_format($paginator->total(), 0, ',', '.') }} {{ $label ?? 'data' }})</span>
  <div class="pagination-links">
    @if ($paginator->onFirstPage())
      <span class="btn btn-light btn-xs disabled">Sebelumnya</span>
    @else
      <a class="btn btn-light btn-xs" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
    @endif
    @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
      <a class="btn btn-xs {{ $page === $paginator->currentPage() ? 'is-current' : 'btn-light' }}" href="{{ $url }}">{{ $page }}</a>
    @endforeach
    @if ($paginator->hasMorePages())
      <a class="btn btn-light btn-xs" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
    @else
      <span class="btn btn-light btn-xs disabled">Berikutnya</span>
    @endif
  </div>
</div>
@endif
