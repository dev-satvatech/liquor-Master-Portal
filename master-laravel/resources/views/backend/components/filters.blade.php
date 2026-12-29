@props(['action', 'placeholder' => 'Search'])

<form class="filters" method="get" action="{{ $action }}" role="search">
    <div class="filters__search">
        <x-backend::icon name="search" />
        <label for="list-search" class="sr-only">{{ $placeholder }}</label>
        <input id="list-search" name="q" type="search" value="{{ request()->string('q') }}" placeholder="{{ $placeholder }}">
    </div>
    {{ $slot }}
    <x-backend::button variant="secondary" size="sm">Apply</x-backend::button>
</form>
