@use('App\Enums\ApiRequestResult')

<x-backend::layouts.app title="Request log">
    <x-backend::page-head title="Request log">
        API requests from client websites, newest first. Kept for {{ config('portal.api.log_days') }} days.
    </x-backend::page-head>

    <section class="card card--table" aria-label="Request log">
        <x-backend::filters :action="route('portal.api-logs.index')" :suggestions="route('portal.api-logs.suggestions')" placeholder="Address, key or IP">
            <x-backend::filter-select name="website" label="Website" :options="['' => 'All websites'] + $clients + ['deleted' => 'Deleted websites', 'unknown' => 'Unknown']" />
            <x-backend::filter-select name="result" label="Result" :options="['' => 'All results', 'errors' => 'All errors'] + ApiRequestResult::options()" />
            <x-backend::filter-date name="from" label="From" />
            <x-backend::filter-date name="to" label="To" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.api-logs._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
