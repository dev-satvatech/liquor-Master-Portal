@use('App\Enums\ApiRequestResult')

<x-backend::layouts.app title="Request log">
    <x-backend::page-head title="Request log">
        API requests from client websites, newest first. Kept for {{ config('portal.api.log_days') }} days.
    </x-backend::page-head>

    <section class="card card--table" aria-label="Request log">
        <x-backend::filters :action="route('portal.api-logs.index')" placeholder="Address, key or IP">
            <x-backend::filter-select name="website" label="Website" :options="['' => 'All websites'] + $clients + ['deleted' => 'Deleted websites', 'unknown' => 'Unknown']" />
            <x-backend::filter-select name="result" label="Result" :options="['' => 'All results', 'errors' => 'All errors'] + ApiRequestResult::options()" />
            <x-backend::filter-date name="from" label="From" />
            <x-backend::filter-date name="to" label="To" />
        </x-backend::filters>

        @if ($logs->isEmpty())
            <x-backend::empty title="No requests found">
                {{ request()->anyFilled(['q', 'website', 'result', 'from', 'to']) ? 'Change the search or filters.' : 'Requests appear here when a client website uses the API.' }}
            </x-backend::empty>
        @else
            <x-backend::request-table :logs="$logs" />
            <x-backend::pagination :paginator="$logs" per-page />
        @endif
    </section>
</x-backend::layouts.app>
