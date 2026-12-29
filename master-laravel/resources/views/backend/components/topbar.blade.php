@php($searchable = auth()->user()?->can('viewAny', App\Models\ProductItem::class) ?? false)

<header class="topbar">
    <button type="button" class="btn btn--secondary btn--icon menu-toggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false" data-nav-toggle>
        <x-backend::icon name="menu" />
    </button>

    <form class="search" role="search" method="get" @if ($searchable) action="{{ route('portal.search') }}" @endif>
        <x-backend::icon name="search" />
        <label for="portal-search" class="sr-only">Search</label>
        <input id="portal-search" name="q" type="search" value="{{ request()->routeIs('portal.search') ? request()->string('q') : '' }}" placeholder="{{ $searchable ? 'Search products, brands, UPC' : 'Search is not available' }}" @disabled(! $searchable)>
    </form>
</header>
