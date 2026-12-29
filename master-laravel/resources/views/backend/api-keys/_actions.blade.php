@use('App\Enums\ApiKeyStatus')

@php
    $status = $key->status();
    $name = ($key->label !== null ? "{$key->label} " : '')."({$key->key_start}…)";
@endphp

<div class="actions">
    @if ($status !== ApiKeyStatus::Cancelled)
        @if ($status === ApiKeyStatus::Active)
            <form method="post" action="{{ route('portal.api-clients.keys.pause', [$client, $key]) }}" data-key-form data-ask="Pause the key {{ $name }} of {{ $client->name }}? Requests with this key are refused until you resume it.">
                @csrf
                <x-backend::button variant="secondary" size="sm" :aria-label="'Pause key '.$key->key_start" data-key-toggle>Pause key</x-backend::button>
            </form>
        @else
            <form method="post" action="{{ route('portal.api-clients.keys.resume', [$client, $key]) }}" data-key-form data-ask="Resume the key {{ $name }} of {{ $client->name }}? It can be used for the API again immediately.">
                @csrf
                <x-backend::button size="sm" :aria-label="'Resume key '.$key->key_start" data-key-toggle>Resume key</x-backend::button>
            </form>
        @endif
        <form method="post" action="{{ route('portal.api-clients.keys.cancel', [$client, $key]) }}" data-confirm="Cancel the key {{ $name }} of {{ $client->name }}? A website that still uses it loses access immediately. This cannot be undone.">
            @csrf
            <x-backend::button variant="secondary" size="sm" :aria-label="'Cancel key '.$key->key_start">Cancel key</x-backend::button>
        </form>
    @endif
    @can('delete', $client)
        <form method="post" action="{{ route('portal.api-clients.keys.destroy', [$client, $key]) }}" data-confirm="Delete the key {{ $name }} of {{ $client->name }}? A website that still uses it loses access immediately, and the key disappears from the list. This cannot be undone.">
            @csrf
            @method('delete')
            <x-backend::button variant="danger-outline" size="sm" :aria-label="'Delete key '.$key->key_start">Delete key</x-backend::button>
        </form>
    @endcan
</div>
