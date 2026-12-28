@if ($pages->hasPages())
<nav class="pager" aria-label="Sahifalar">
@if ($pages->previousPageUrl()) <a href="{{ $pages->previousPageUrl() }}">← Oldingi</a> @endif
<span>{{ $pages->currentPage() }}</span>
@if ($pages->nextPageUrl()) <a href="{{ $pages->nextPageUrl() }}">Keyingi →</a> @endif
</nav>
@endif
