@use('App\Enums\ApiClientState')
@use('App\Models\ApiClient')

<x-backend::layouts.app title="Client websites">
    <x-backend::page-head title="Client websites">
        Websites that may use the catalog API, listed by name.
        <x-slot:actions>
            <x-backend::button :href="route('portal.api-clients.create')"><x-backend::icon name="plus" /> Add website</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card card--table" aria-label="Client websites">
        <x-backend::filters :action="route('portal.api-clients.index')" :suggestions="route('portal.api-clients.suggestions')" placeholder="Search name, address or contact">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses'] + ApiClientState::options() + [ApiClient::ENDING_SOON => 'Ending within '.ApiClient::ENDING_SOON_DAYS.' days']" />
            <x-backend::filter-select name="keys" label="Working keys" :options="['' => 'With or without key', 'yes' => 'With a working key', 'no' => 'Without a working key']" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.api-clients._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
