@if ($paginator->total() > 0)
    <nav class="pager" aria-label="Pagination">
        <span>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} sur {{ $paginator->total() }}</span>
        <div>
            @if ($paginator->onFirstPage())
                <span class="btn sm" aria-disabled="true">Précédent</span>
            @else
                <a class="btn sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a>
            @else
                <span class="btn sm" aria-disabled="true">Suivant</span>
            @endif
        </div>
    </nav>
@endif
