@if ($paginator->hasPages())
    <nav style="display:flex;gap:12px;align-items:center;justify-content:space-between;margin-top:16px" aria-label="Pagination">
        <span class="small muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        <span>
            @if ($paginator->onFirstPage())<span class="btn btn-quiet" aria-disabled="true">Previous</span>@else<a class="btn btn-secondary" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
            @if ($paginator->hasMorePages())<a class="btn btn-secondary" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span class="btn btn-quiet" aria-disabled="true">Next</span>@endif
        </span>
    </nav>
@endif
