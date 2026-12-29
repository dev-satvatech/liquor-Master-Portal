@use('App\Http\Requests\Backend\LoginLogCleanupRequest')
@use('App\Http\Requests\Backend\SettingsRequest')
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
        <form class="form" method="post" action="{{ route('portal.settings.timezone.update') }}" data-settings-form data-timezone-form>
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
            <h2 class="card__title" id="cache-title">Cache management</h2>
            <p class="card__sub">Keeps API responses ready, so client websites get them faster. A change to the catalog in the portal clears the cache automatically. Clear it yourself only when the catalog was changed outside the portal, such as directly in the database.</p>
        </div>
        <x-backend::alert><span data-summary="cache">{{ $cacheSummary }}</span></x-backend::alert>
        <form class="form" method="post" action="{{ route('portal.settings.update') }}" data-settings-form="cache">
            @csrf
            @method('put')
            <div class="form__grid">
                <x-backend::switch scope="settings" name="cache_enabled" label="Cache for API responses" on="1" off="0" on-label="On" off-label="Off" :checked="$cacheEnabled" />
                <x-backend::input name="cache_seconds" label="Keep data for (seconds)" type="number" min="1" :max="SettingsRequest::MAX_SECONDS" step="1" inputmode="numeric" :value="$cacheSeconds" hint="86400 seconds is 1 day, 3600 seconds is 1 hour." required />
            </div>
            <div class="form__actions">
                <x-backend::button variant="secondary" form="clear-cache">Clear cache</x-backend::button>
                <x-backend::button>Save cache settings</x-backend::button>
            </div>
        </form>
        <form id="clear-cache" method="post" action="{{ route('portal.settings.cache.clear') }}" data-settings-form data-busy="Clearing…" hidden>
            @csrf
            @method('delete')
        </form>
    </section>

    <section class="card" aria-labelledby="cleanup-title">
        <div>
            <h2 class="card__title" id="cleanup-title">Automatic log cleanup</h2>
            <p class="card__sub">Deletes old sign-in logs once a day. Deleted logs cannot be brought back. The server must run the scheduled tasks of the portal, see README.md.</p>
        </div>
        <x-backend::alert><span data-summary="cleanup">{{ $cleanupSummary }}</span></x-backend::alert>
        <form class="form" method="post" action="{{ route('portal.settings.login-log-cleanup.update') }}" data-settings-form="cleanup">
            @csrf
            @method('put')
            <div class="form__grid">
                <x-backend::switch scope="settings" name="cleanup_enabled" label="Clean up sign-in logs" on="1" off="0" on-label="On" off-label="Off" :checked="$cleanup['enabled']" />
                <x-backend::input name="cleanup_days" label="Keep sign-in logs for (days)" type="number" min="1" :max="LoginLogCleanupRequest::MAX_DAYS" step="1" inputmode="numeric" :value="$cleanup['days']" hint="Older sign-in logs are deleted at the next cleanup." required />
            </div>
            <div class="form__actions"><x-backend::button>Save cleanup settings</x-backend::button></div>
        </form>
    </section>
</x-backend::layouts.app>
