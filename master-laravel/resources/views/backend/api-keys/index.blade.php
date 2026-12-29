@use('App\Enums\ApiKeyStatus')

<x-backend::layouts.app title="API keys">
    <x-backend::page-head title="API keys">
        Keys of all client websites, newest first. To create a key, open its website.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.api-clients.index')">Client websites</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card card--table" aria-label="API keys">
        <x-backend::filters :action="route('portal.api-keys.index')" :suggestions="route('portal.api-keys.suggestions')" placeholder="Search label, key or website">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses'] + ApiKeyStatus::options()" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.api-keys._results')
        </x-backend::list-results>
    </section>

    @include('backend.api-keys._scripts')
</x-backend::layouts.app>
