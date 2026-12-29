@use('App\Http\Requests\Backend\ApiKeyRequest')
@use('App\Models\ApiClient')
@use('App\Services\ApiKeyService')

@php($openKeys = $keys->whereNull('cancelled_at')->count())

<x-backend::layouts.app :title="'Edit '.$client->name">
    <x-backend::page-head :title="'Edit '.$client->name">
        <x-backend::status :tone="$client->state()->tone()">{{ $client->state()->label() }}</x-backend::status>
        Last changed: <x-backend::datetime :value="$client->updated_at" />
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.api-logs.index', ['website' => $client->id])">View requests</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    @if ($newKey)
        <section class="card key-card" aria-labelledby="new-key-title">
            <div>
                <h2 class="card__title" id="new-key-title">Copy the new API key now</h2>
                <p class="card__sub">It is shown only this once. If it gets lost, create a new key.</p>
            </div>
            <div class="key-card__row">
                <label class="sr-only" for="new-api-key">New API key</label>
                <input class="input key-card__input" id="new-api-key" type="text" value="{{ $newKey }}" readonly autocomplete="off" spellcheck="false">
                <x-backend::button variant="secondary" type="button" data-copy="new-api-key" hidden>Copy key</x-backend::button>
            </div>
            <p class="card__sub">Keep the key on the website's server. Never put it in a web page or in JavaScript, where visitors can read it.</p>
        </section>
    @endif

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.api-clients.update', $client) }}" novalidate>
            @method('put')
            @include('backend.api-clients._form')
        </form>
    </section>

    <section class="card card--table" aria-labelledby="keys-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="keys-title">API keys</h2>
                <p class="card__sub">
                    @if ($openKeys >= ApiKeyService::MAX_KEYS)
                        This website has {{ $openKeys }} keys, the most it can have. Paused keys count too. Cancel one to create another.
                    @else
                        To replace a key without downtime, create a second key, change the website to it, then cancel the old one. Pause a key to stop it for a while.
                    @endif
                </p>
            </div>
        </div>

        @if ($openKeys < ApiKeyService::MAX_KEYS)
            <form class="form key-create" method="post" action="{{ route('portal.api-clients.keys.store', $client) }}" novalidate>
                @csrf
                <x-backend::input name="label" label="Label for a new key" :maxlength="ApiKeyRequest::MAX_LABEL" list="key-labels" placeholder="Mobile App" autocomplete="off" hint="What the key is for. You can change it later." required />
                <datalist id="key-labels">
                    @foreach (['Website Integration', 'Mobile App', 'Third-Party API', 'Development'] as $label)
                        <option value="{{ $label }}"></option>
                    @endforeach
                </datalist>
                <x-backend::button><x-backend::icon name="plus" /> Create key</x-backend::button>
            </form>
        @endif

        @if ($keys->isEmpty())
            <x-backend::empty title="No API keys yet">This website cannot use the API until it has a key.</x-backend::empty>
        @else
            @include('backend.api-keys._table', ['website' => false])
        @endif
    </section>

    <section class="card card--table" aria-labelledby="key-history-title">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="key-history-title">Pause and resume history</h2>
                <p class="card__sub">The newest {{ ApiClient::RECENT_KEY_EVENTS }} changes.</p>
            </div>
        </div>
        <div data-key-history>
            @include('backend.api-keys._history')
        </div>
    </section>

    @can('delete', $client)
        <section class="card" aria-labelledby="delete-title">
            <div>
                <h2 class="card__title" id="delete-title">Delete client website</h2>
                <p class="card__sub">
                    The website loses access immediately, and its account and keys are deleted. This cannot be undone. To stop access and keep the account, set the status to Suspended.
                    @if ($lastUsed = $keys->max('last_used_at'))
                        Last API use: <x-backend::datetime :value="$lastUsed" />.
                    @endif
                </p>
            </div>
            <form method="post" action="{{ route('portal.api-clients.destroy', $client) }}" data-confirm="Delete {{ $client->name }} and its API keys? This cannot be undone.">
                @csrf
                @method('delete')
                <x-backend::button variant="danger">Delete website</x-backend::button>
            </form>
        </section>
    @endcan

    @include('backend.api-keys._scripts')
</x-backend::layouts.app>
