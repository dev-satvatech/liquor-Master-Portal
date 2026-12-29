@use('App\Enums\ApiLimit')
@use('App\Enums\CleanupFrequency')
@use('App\Http\Requests\Backend\LoginLogCleanupRequest')
@use('App\Http\Requests\Backend\SettingsRequest')
@use('App\Http\Requests\Backend\TimezoneRequest')
@use('App\Models\ApiClient')
@use('App\Models\User')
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
            <p class="card__sub">Used for all dates and times in the portal. Current time: <span data-text="current-time"><x-backend::datetime :value="now()" /></span></p>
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

    <section class="card" aria-labelledby="api-limits-title">
        <div>
            <h2 class="card__title" id="api-limits-title">API Rules &amp; Limits</h2>
            <p class="card__sub">Default limits for all API keys. Every key has its own count, also when keys belong to the same website. A change counts from the next request on. To give one key other limits, use Edit limits @can('viewAny', ApiClient::class)on the <a href="{{ route('portal.api-keys.index') }}">API keys</a> page.@else next to the key. @endcan</p>
        </div>
        <form class="form" method="post" action="{{ route('portal.settings.api-limits.update') }}" data-settings-form>
            @csrf
            @method('put')
            <div class="form__grid">
                @foreach (ApiLimit::cases() as $limit)
                    <x-backend::input :name="$limit->value" :label="$limit->label()" type="number" min="1" :max="$limit->max()" step="1" inputmode="numeric" :value="$apiLimits[$limit->value]" :hint="match ($limit) {
                        ApiLimit::Timeout => 'A request that takes longer is stopped. The web server can have a lower limit of its own.',
                        ApiLimit::Payload => '1024 KB is 1 MB. A larger request is refused.',
                        default => 'For each API key.',
                    }" required />
                @endforeach
            </div>
            <div class="form__actions"><x-backend::button>Save default limits</x-backend::button></div>
        </form>
    </section>

    <section class="card" aria-labelledby="cache-title">
        <div>
            <h2 class="card__title" id="cache-title">Cache management</h2>
            <p class="card__sub">Keeps API responses ready, so client websites get them faster. A change to the catalog in the portal clears the cache automatically. Clear it yourself only when the catalog was changed outside the portal, such as directly in the database.</p>
        </div>
        <x-backend::alert><span data-text="cache">{{ $cacheSummary }}</span></x-backend::alert>
        <form class="form" method="post" action="{{ route('portal.settings.update') }}" data-settings-form>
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
            <p class="card__sub">Deletes @can('viewAny', User::class)<a href="{{ route('portal.users.sign-ins') }}">sign-in logs</a>@else sign-in logs @endcan older than <span data-text="cleanup-days">{{ $cleanupTexts['cleanup-days'] }}</span>. Newer ones are kept.</p>
        </div>
        <form class="form" method="post" action="{{ route('portal.settings.login-log-cleanup.update') }}" data-settings-form>
            @csrf
            @method('put')
            <x-backend::switch scope="settings" name="cleanup_enabled" label="Automatic cleanup" on="1" off="0" on-label="On" off-label="Off" :checked="$cleanup['enabled']" />
            <div class="form__grid">
                <x-backend::select name="cleanup_frequency" label="How often" :options="collect(CleanupFrequency::cases())->mapWithKeys(fn ($frequency) => [$frequency->value => $frequency->label()])->all()" :value="$cleanup['frequency']->value" required />
                <x-backend::input name="cleanup_time" label="Time (portal time)" type="time" :value="$cleanup['time']" required />
                <x-backend::input name="cleanup_days" label="Delete logs older than (days)" type="number" min="1" :max="LoginLogCleanupRequest::MAX_DAYS" step="1" inputmode="numeric" :value="$cleanup['days']" hint="365 is one year. A lower number deletes more logs at the next cleanup." required />
            </div>
            <dl class="facts">
                <div><dt>Next cleanup</dt><dd data-text="cleanup-next">{{ $cleanupTexts['cleanup-next'] }}</dd></div>
                <div><dt>Last cleanup</dt><dd data-text="cleanup-last">{{ $cleanupTexts['cleanup-last'] }}</dd></div>
                <div><dt>Logs now</dt><dd data-text="cleanup-count">{{ $cleanupTexts['cleanup-count'] }}</dd></div>
            </dl>
            <div class="form__actions">
                @can('viewAny', User::class)
                    <x-backend::button variant="danger-outline" form="flush-logs"><x-backend::icon name="trash" /> Flush logs</x-backend::button>
                @endcan
                <x-backend::button>Save cleanup settings</x-backend::button>
            </div>
        </form>
        @can('viewAny', User::class)
            <form id="flush-logs" method="post" action="{{ route('portal.settings.login-logs.flush') }}" data-settings-form data-busy="Deleting…" data-ask="Delete all sign-in logs, also the new ones? This cannot be undone." hidden>
                @csrf
                @method('delete')
            </form>
        @endcan
    </section>
</x-backend::layouts.app>
