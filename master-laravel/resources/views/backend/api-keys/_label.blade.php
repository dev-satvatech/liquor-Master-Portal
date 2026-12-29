@use('App\Enums\ApiKeyStatus')

<div data-label-view>
    <span class="cell-stack">
        <span @class(['cell-strong' => $key->label !== null])>{{ $key->label ?? 'No label' }}</span>
        <code class="key-text" data-key-text>{{ $key->key_start }}••••••••</code>
    </span>
    @if ($key->status() !== ApiKeyStatus::Cancelled && $key->key_encrypted === null)
        <small class="key-note">Older key, cannot be shown</small>
    @endif
    <div class="key-links">
        {{-- The full key is only sent after a click, see public/js/api-keys.js. --}}
        @if ($key->key_encrypted !== null)
            <x-backend::button type="button" variant="link" size="sm" data-key-show :data-url="route('portal.api-clients.keys.reveal', [$client, $key])" aria-pressed="false" :aria-label="'Show key '.$key->key_start">Show key</x-backend::button>
            <x-backend::button type="button" variant="link" size="sm" data-key-copy :data-url="route('portal.api-clients.keys.reveal', [$client, $key])" :aria-label="'Copy key '.$key->key_start">Copy key</x-backend::button>
        @endif
        <x-backend::button type="button" variant="link" size="sm" data-label-edit :aria-label="'Edit label of key '.$key->key_start">Edit label</x-backend::button>
    </div>
</div>
<form class="key-label__form" method="post" action="{{ route('portal.api-clients.keys.update', [$client, $key]) }}" data-key-form novalidate hidden>
    @csrf
    @method('put')
    <input class="input" name="label" type="text" value="{{ $key->label }}" maxlength="{{ \App\Http\Requests\Backend\ApiKeyRequest::MAX_LABEL }}" aria-label="Label of key {{ $key->key_start }}" autocomplete="off" required>
    <x-backend::button size="sm">Save</x-backend::button>
    <x-backend::button type="button" variant="secondary" size="sm" data-label-cancel>Cancel</x-backend::button>
</form>
