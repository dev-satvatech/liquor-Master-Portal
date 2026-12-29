@use('App\Services\ApiKeyService')

@php($workingKeys = $keys->whereNull('cancelled_at')->count())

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
                    @if ($workingKeys >= ApiKeyService::MAX_WORKING_KEYS)
                        This website has {{ $workingKeys }} working keys, the most it can have. Cancel one to create another.
                    @else
                        To replace a key without downtime, create a second key, change the website to it, then cancel the old one.
                    @endif
                </p>
            </div>
            @if ($workingKeys < ApiKeyService::MAX_WORKING_KEYS)
                <form method="post" action="{{ route('portal.api-clients.keys.store', $client) }}">
                    @csrf
                    <x-backend::button><x-backend::icon name="plus" /> Create key</x-backend::button>
                </form>
            @endif
        </div>

        @if ($keys->isEmpty())
            <x-backend::empty title="No API keys yet">This website cannot use the API until it has a key.</x-backend::empty>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col">Key</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                            <th scope="col">Last used</th>
                            <th scope="col">Cancelled</th>
                            <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($keys as $key)
                            <tr>
                                <td data-label="Key"><span class="cell-strong">{{ $key->key_start }}…</span></td>
                                <td data-label="Status"><x-backend::status :tone="$key->cancelled_at ? 'neutral' : 'success'">{{ $key->cancelled_at ? 'Cancelled' : 'Working' }}</x-backend::status></td>
                                <td data-label="Created"><x-backend::datetime :value="$key->created_at" /></td>
                                <td data-label="Last used"><x-backend::datetime :value="$key->last_used_at" /></td>
                                <td data-label="Cancelled"><x-backend::datetime :value="$key->cancelled_at" empty="—" /></td>
                                <td class="col-action">
                                    @unless ($key->cancelled_at)
                                        <div class="actions">
                                            <form method="post" action="{{ route('portal.api-clients.keys.destroy', [$client, $key]) }}" data-confirm="Cancel the key {{ $key->key_start }}…? A website that still uses it loses access immediately. This cannot be undone.">
                                                @csrf
                                                @method('delete')
                                                <x-backend::button variant="secondary" size="sm" :aria-label="'Cancel key '.$key->key_start">Cancel key</x-backend::button>
                                            </form>
                                        </div>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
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
</x-backend::layouts.app>
