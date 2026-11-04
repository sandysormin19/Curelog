@if ($paginator->hasPages())

    <nav class="simple-pager" aria-label="Halaman">

        @if ($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-outline btn-small">← Sebelumnya</a>
        @endif

        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-outline btn-small">Berikutnya →</a>
        @endif

    </nav>

@endif
