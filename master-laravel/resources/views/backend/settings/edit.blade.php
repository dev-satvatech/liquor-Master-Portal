<x-backend::layouts.app title="Settings">
    <x-backend::page-head title="Settings">Settings for the whole portal and the API.</x-backend::page-head>

    <section class="card" aria-labelledby="cache-title">
        <div>
            <h2 class="card__title" id="cache-title">Cache</h2>
            <p class="card__sub">Keeps API responses ready, so client websites get them faster. A change to the catalog in the portal clears the cache automatically.</p>
        </div>
        <form class="form" method="post" action="{{ route('portal.settings.update') }}">
            @csrf
            @method('put')
            <x-backend::switch scope="settings" name="cache_enabled" label="Cache for API responses" on="1" off="0" on-label="On" off-label="Off" :checked="$cacheEnabled" />
            <div class="form__actions"><x-backend::button>Save settings</x-backend::button></div>
        </form>
    </section>

    @if ($cacheEnabled)
        <section class="card" aria-labelledby="clear-cache-title">
            <div>
                <h2 class="card__title" id="clear-cache-title">Clear the cache</h2>
                <p class="card__sub">Only needed when the catalog was changed outside the portal, such as directly in the database. The next requests are answered from the database.</p>
            </div>
            <form method="post" action="{{ route('portal.settings.cache.clear') }}">
                @csrf
                @method('delete')
                <x-backend::button variant="secondary">Clear cache</x-backend::button>
            </form>
        </section>
    @endif
</x-backend::layouts.app>
