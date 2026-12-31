{{-- A select with a search field (Select2). Takes the same attributes as the select component. --}}
@pushOnce('scripts', 'jquery')
    <script src="{{ asset('js/vendor/jquery-4.1.0.min.js') }}" defer></script>
@endPushOnce
@pushOnce('scripts', 'select2')
    <link rel="stylesheet" href="{{ asset('css/vendor/select2-4.2.0.min.css') }}">
    <script src="{{ asset('js/vendor/select2-4.2.0.min.js') }}" defer></script>
    <script src="{{ asset('js/searchable-select.js') }}?v={{ filemtime(public_path('js/searchable-select.js')) }}" defer></script>
@endPushOnce

<x-backend::select {{ $attributes }} data-searchable />
