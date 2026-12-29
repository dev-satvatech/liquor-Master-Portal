@use('App\Enums\ApiClientStatus')
@use('App\Support\PortalTimezone')

@csrf
<div class="form__grid">
    <x-backend::input name="name" label="Website name" :value="$client?->name" maxlength="255" autocomplete="off" required />
    <x-backend::input name="website_url" label="Website address" type="url" :value="$client?->website_url" maxlength="255" autocomplete="off" placeholder="https://www.example.com" required />
    <x-backend::input name="starts_on" label="Start date" type="date" :value="$client?->starts_on->toDateString() ?? $startsOn" required />
    <x-backend::input name="ends_on" label="End date" type="date" :value="$client?->ends_on->toDateString() ?? $endsOn" :hint="'Access stops after this day ('.app(PortalTimezone::class)->label().' time). Choose a later date to renew.'" required />
    <x-backend::input name="contact_name" label="Contact name" :value="$client?->contact_name" maxlength="255" autocomplete="off" />
    <x-backend::input name="contact_email" label="Contact email" type="email" :value="$client?->contact_email" maxlength="255" autocomplete="off" />
    <x-backend::select name="status" label="Status" :options="ApiClientStatus::options()" :value="$client?->status->value ?? ApiClientStatus::Active->value" hint="A suspended website has no access, whatever its dates are." required />
</div>
<x-backend::textarea name="notes" label="Notes" :value="$client?->notes" maxlength="5000" hint="Only shown in this portal." />
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.api-clients.index')">Cancel</x-backend::button>
    <x-backend::button>{{ $client ? 'Save changes' : 'Add website' }}</x-backend::button>
</div>
