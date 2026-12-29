@use('App\Http\Requests\Backend\TimezoneRequest')
@use('App\Support\PortalTimezone')

@php
    $offset = PortalTimezone::offsetParts($timezone);
    $selected = $offset ? TimezoneRequest::MANUAL : $timezone;
    $known = $offset || in_array($timezone, timezone_identifiers_list(), true);
@endphp

@push('scripts')
    <script src="{{ asset('js/vendor/jquery-4.1.0.min.js') }}" defer></script>
    <script src="{{ asset('js/settings.js') }}?v={{ filemtime(public_path('js/settings.js')) }}" defer></script>
@endpush

<x-backend::layouts.app title="Settings">
    <x-backend::page-head title="Settings">Settings for the whole portal and the API.</x-backend::page-head>

    <section class="card" aria-labelledby="timezone-title">
        <div>
            <h2 class="card__title" id="timezone-title">Timezone</h2>
            <p class="card__sub">Used for all dates and times in the portal. Current time: <span data-current-time><x-backend::datetime :value="now()" /></span></p>
        </div>
        <form class="form" method="post" action="{{ route('portal.settings.timezone.update') }}" data-timezone-form>
            @csrf
            @method('put')
            <x-backend::select name="timezone" label="Portal timezone" :options="[TimezoneRequest::MANUAL => 'Manual UTC Offset'] + $timezones" :value="$selected" :placeholder="$known ? null : 'Choose a timezone'" hint="The start and end dates of client websites follow this timezone too, so a change can move the hour their access starts or stops." required />
            <div class="form__grid" role="group" aria-label="Manual UTC offset" data-offset @if (old('timezone', $selected) !== TimezoneRequest::MANUAL) hidden @endif>
                <x-backend::select name="offset_sign" label="Ahead of or behind UTC" :options="['+' => 'UTC+ (ahead)', '-' => 'UTC- (behind)']" :value="$offset['sign'] ?? '-'" />
                <x-backend::input name="offset_hours" label="Hours" type="number" min="0" max="14" step="1" inputmode="numeric" :value="$offset['hours'] ?? 0" hint="From UTC-12:00 to UTC+14:00." />
                <x-backend::input name="offset_minutes" label="Minutes" type="number" min="0" max="59" step="1" inputmode="numeric" :value="$offset['minutes'] ?? 0" hint="A manual offset does not change for daylight saving time." />
            </div>
            <div class="form__actions"><x-backend::button>Save timezone</x-backend::button></div>
        </form>
    </section>

    <p class="list-message" data-toast role="status" hidden></p>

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

    <section class="card" aria-labelledby="clear-cache-title">
        <div>
            <h2 class="card__title" id="clear-cache-title">Clear the cache</h2>
            <p class="card__sub">Only needed when the catalog was changed outside the portal, such as directly in the database. The next requests are answered from the database.@unless ($cacheEnabled) The cache is off now, so nothing is kept.@endunless</p>
        </div>
        <form method="post" action="{{ route('portal.settings.cache.clear') }}">
            @csrf
            @method('delete')
            <x-backend::button variant="secondary">Clear cache</x-backend::button>
        </form>
    </section>
</x-backend::layouts.app>
