{{-- Rows per page. The list's controller reads the choice with App\Support\PerPage. --}}
@use('App\Support\PerPage')
@props(['value'])

@php($isCustom = ! in_array($value, PerPage::OPTIONS, true))

<form class="per-page" method="get" action="{{ url()->current() }}" data-per-page>
    @foreach (request()->except(['page', 'per_page', 'per_page_custom']) as $name => $filter)
        @if (is_string($filter))
            <input type="hidden" name="{{ $name }}" value="{{ $filter }}">
        @endif
    @endforeach
    <label for="per-page">Rows per page</label>
    <span class="select">
        <select id="per-page" name="per_page">
            <x-backend::options :options="array_combine(PerPage::OPTIONS, PerPage::OPTIONS) + ['custom' => 'Custom']" :selected="$isCustom ? 'custom' : $value" />
        </select>
    </span>
    <input class="per-page__number" name="per_page_custom" type="number" min="1" max="{{ PerPage::MAX }}" value="{{ $value }}" required aria-label="Custom number of rows, from 1 to {{ PerPage::MAX }}">
    <x-backend::button variant="secondary" size="sm">Show</x-backend::button>
</form>
