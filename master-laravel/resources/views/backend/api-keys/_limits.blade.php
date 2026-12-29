@use('App\Enums\ApiKeyStatus')
@use('App\Enums\ApiLimit')

@php
    $custom = $key->customLimits();
    $limits = [...$defaultLimits, ...$custom];
    $id = "limits-{$key->id}";
@endphp

<span class="cell-stack key-limits">
    <span><x-backend::status :tone="$custom ? 'violet' : 'neutral'">{{ $custom ? 'Custom limits' : 'Default limits' }}</x-backend::status></span>
    @foreach (array_reverse(ApiLimit::intervals()) as $limit)
        <small>{{ $limit->text($limits[$limit->value]) }}@isset($custom[$limit->value]) <span class="key-limits__custom">custom</span>@endisset</small>
    @endforeach
    @foreach ([ApiLimit::Timeout, ApiLimit::Payload] as $limit)
        @isset($custom[$limit->value])
            <small>{{ $limit->text($custom[$limit->value]) }} <span class="key-limits__custom">custom</span></small>
        @endisset
    @endforeach
</span>
@if ($key->status() !== ApiKeyStatus::Cancelled)
    <div class="key-links">
        <x-backend::button type="button" variant="link" size="sm" data-limits-edit aria-haspopup="dialog" :aria-label="'Edit limits of key '.$key->key_start">Edit limits</x-backend::button>
    </div>
    <dialog class="dialog" aria-labelledby="{{ $id }}-title" data-limits-dialog>
        <form class="form" method="post" action="{{ route('portal.api-clients.keys.limits', [$client, $key]) }}" data-key-form novalidate>
            @csrf
            @method('put')
            <div>
                <h2 class="card__title" id="{{ $id }}-title">Limits of {{ $key->label ?? 'key' }} ({{ $key->key_start }}…)</h2>
                <p class="card__sub">These count for this key only. Leave a field empty to use the default from Settings.</p>
            </div>
            <div class="form__grid">
                @foreach (ApiLimit::cases() as $limit)
                    <x-backend::input :scope="$id" :name="$limit->value" :label="$limit->label()" type="number" min="1" :max="$limit->max()" step="1" inputmode="numeric" :value="$custom[$limit->value] ?? null" placeholder="Default" :hint="'Default: '.number_format($defaultLimits[$limit->value])" />
                @endforeach
            </div>
            <div class="form__actions">
                <x-backend::button type="button" variant="secondary" data-limits-clear>Use defaults</x-backend::button>
                <x-backend::button type="button" variant="secondary" data-limits-cancel>Cancel</x-backend::button>
                <x-backend::button>Save limits</x-backend::button>
            </div>
        </form>
    </dialog>
@endif
