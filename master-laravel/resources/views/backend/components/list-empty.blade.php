{{-- Shown instead of the rows. The slot is the text for a list that has no records at all. --}}
@props(['title'])

@php
    $filters = collect(request()->query())->except(['page', 'per_page', 'per_page_custom'])->filter(filled(...));
    $laterPage = request()->integer('page') > 1;
@endphp

@if ($laterPage)
    <x-backend::empty title="This page is empty">
        The list has fewer pages now.
        <x-backend::button variant="secondary" size="sm" :href="url()->current().($filters->isEmpty() ? '' : '?'.Arr::query($filters->all()))" data-list-page>Go to the first page</x-backend::button>
    </x-backend::empty>
@elseif ($filters->isNotEmpty())
    <x-backend::empty :title="$title">
        Change the search or filters.
        <x-backend::button variant="secondary" size="sm" :href="url()->current()" data-list-clear>Clear all</x-backend::button>
    </x-backend::empty>
@else
    <x-backend::empty :title="$title">{{ $slot }}</x-backend::empty>
@endif
