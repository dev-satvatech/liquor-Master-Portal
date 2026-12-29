@use('App\Enums\ApiKeyStatus')

@php($status = $key->status())
<span class="cell-stack">
    <span><x-backend::status :tone="$status->tone()">{{ $status->name }}</x-backend::status></span>
    @if ($status !== ApiKeyStatus::Active)
        <small>Since <x-backend::datetime :value="$status === ApiKeyStatus::Paused ? $key->paused_at : $key->cancelled_at" /></small>
    @endif
</span>
