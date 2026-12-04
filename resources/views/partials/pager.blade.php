@if ($paginator->hasPages())
    <nav class="sp-row" aria-label="Pagination" style="margin: 0 0 1.5rem">
        @if ($paginator->previousPageUrl())<a class="sp-btn sp-btn--quiet sp-btn--small" href="{{ $paginator->previousPageUrl() }}" rel="prev">←</a>@endif
        <span class="sp-muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())<a class="sp-btn sp-btn--quiet sp-btn--small" href="{{ $paginator->nextPageUrl() }}" rel="next">→</a>@endif
    </nav>
@endif
