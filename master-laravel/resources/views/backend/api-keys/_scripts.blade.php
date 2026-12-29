<p class="list-message" data-toast role="status" hidden></p>

@pushOnce('scripts', 'jquery')
    <script src="{{ asset('js/vendor/jquery-4.1.0.min.js') }}" defer></script>
@endPushOnce
@pushOnce('scripts', 'api-keys')
    <script src="{{ asset('js/api-keys.js') }}?v={{ filemtime(public_path('js/api-keys.js')) }}" defer></script>
@endPushOnce
