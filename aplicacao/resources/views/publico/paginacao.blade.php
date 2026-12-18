@if ($paginator->hasPages())
    <nav class="lp-paginacao" aria-label="{{ $rotulo }}">
        @if ($paginator->onFirstPage())
            <span class="desativado">Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}">Anterior</a>
        @endif

        <span>Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}">Próxima</a>
        @else
            <span class="desativado">Próxima</span>
        @endif
    </nav>
@endif
