<div data-label-view>
    <span class="cell-stack">
        <span @class(['cell-strong' => $key->label !== null])>{{ $key->label ?? 'No label' }}</span>
        <small>{{ $key->key_start }}…</small>
    </span>
    <x-backend::button type="button" variant="link" size="sm" class="key-label__edit" data-label-edit :aria-label="'Edit label of key '.$key->key_start">Edit label</x-backend::button>
</div>
<form class="key-label__form" method="post" action="{{ route('portal.api-clients.keys.update', [$client, $key]) }}" data-key-form novalidate hidden>
    @csrf
    @method('put')
    <input class="input" name="label" type="text" value="{{ $key->label }}" maxlength="{{ \App\Http\Requests\Backend\ApiKeyRequest::MAX_LABEL }}" aria-label="Label of key {{ $key->key_start }}" autocomplete="off" required>
    <x-backend::button size="sm">Save</x-backend::button>
    <x-backend::button type="button" variant="secondary" size="sm" data-label-cancel>Cancel</x-backend::button>
</form>
