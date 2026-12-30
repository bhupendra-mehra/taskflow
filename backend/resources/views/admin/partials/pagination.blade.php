@if ($paginator->hasPages())
    <div class="pagination" role="navigation" aria-label="Pagination">
        <div>
            Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}
            of {{ $paginator->total() }} result(s)
        </div>

        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm" aria-disabled="true">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
            @endif

            <span class="btn btn-secondary btn-sm" aria-current="page">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
            @else
                <span class="btn btn-secondary btn-sm" aria-disabled="true">Next</span>
            @endif
        </div>
    </div>
@endif
