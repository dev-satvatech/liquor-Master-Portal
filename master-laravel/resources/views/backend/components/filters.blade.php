{{--
    Search and filters above a list. With "suggestions", the address that returns search suggestions, the list
    updates without a page reload: see public/js/live-list.js. Its rows then belong in <x-backend::list-results>.
--}}
@props(['action', 'placeholder' => 'Search', 'suggestions' => null])

@php($isFiltered = collect(request()->query())->except(['page', 'per_page', 'per_page_custom'])->filter(filled(...))->isNotEmpty())

<form class="filters" method="get" action="{{ $action }}" role="search" autocomplete="off" @if ($suggestions) data-live-list data-suggestions="{{ $suggestions }}" @endif>
    <div class="filters__search">
        <x-backend::icon name="search" />
        <label for="list-search" class="sr-only">{{ $placeholder }}</label>
        <input id="list-search" name="q" type="search" value="{{ request()->string('q') }}" placeholder="{{ $placeholder }}" maxlength="{{ \App\Http\Requests\Backend\Lists\ListRequest::MAX_SEARCH }}">
        @if ($suggestions)
            <ul class="suggestions" id="list-suggestions" role="listbox" aria-label="Suggestions" hidden></ul>
        @endif
    </div>
    {{ $slot }}
    <x-backend::button variant="secondary" size="sm" class="filters__apply">Apply</x-backend::button>
    <x-backend::button variant="link" size="sm" :href="$action" data-list-clear :hidden="! $isFiltered">Clear all</x-backend::button>
</form>

@if ($suggestions)
    <div class="list-error" role="alert" data-list-error hidden>
        <span></span>
        <x-backend::button type="button" variant="secondary" size="sm">Try again</x-backend::button>
    </div>
    <p class="sr-only" role="status" data-list-status></p>

    @pushOnce('scripts', 'jquery')
        <script src="{{ asset('js/vendor/jquery-4.1.0.min.js') }}" defer></script>
    @endPushOnce
    @pushOnce('scripts', 'live-list')
        <script src="{{ asset('js/live-list.js') }}?v={{ filemtime(public_path('js/live-list.js')) }}" defer></script>
    @endPushOnce
@endif
