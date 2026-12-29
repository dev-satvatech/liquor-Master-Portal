{{-- Works with paginate(). --}}
@props(['paginator'])

@if ($paginator->total() > 0)
    <nav class="pager" aria-label="Pages">
        <span>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}</span>
        @if ($paginator->hasPages())
            <div class="pager__buttons">
                @if ($paginator->onFirstPage())
                    <span class="btn btn--sm btn--secondary is-disabled" aria-disabled="true">Previous</span>
                @else
                    <x-backend::button variant="secondary" size="sm" :href="$paginator->previousPageUrl()" rel="prev">Previous</x-backend::button>
                @endif
                @if ($paginator->hasMorePages())
                    <x-backend::button variant="secondary" size="sm" :href="$paginator->nextPageUrl()" rel="next">Next</x-backend::button>
                @else
                    <span class="btn btn--sm btn--secondary is-disabled" aria-disabled="true">Next</span>
                @endif
            </div>
        @endif
    </nav>
@endif
