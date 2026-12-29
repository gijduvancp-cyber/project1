@if ($pages->hasPages())
    <nav class="adet-pager" aria-label="Sahifalar">
        @if ($pages->previousPageUrl())
            <a href="{{ $pages->previousPageUrl() }}">← Oldingi</a>
        @endif
        <span aria-current="page">{{ $pages->currentPage() }}</span>
        @if ($pages->nextPageUrl())
            <a href="{{ $pages->nextPageUrl() }}">Keyingi →</a>
        @endif
    </nav>
@endif
