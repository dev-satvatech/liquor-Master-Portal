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
            <div class="table-wrap">
                <table class="table table--stack table--log">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Website</th>
                            <th scope="col">Request</th>
                            <th scope="col">Result</th>
                            <th scope="col">Duration</th>
                            <th scope="col">IP address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php($result = ApiRequestResult::fromStatus($log->status))
                            <tr>
                                <td data-label="Time"><x-backend::datetime :value="$log->created_at" seconds /></td>
                                <td data-label="Website">
                                    <span class="cell-stack">
                                        @if ($log->client)
                                            <a class="cell-strong" href="{{ route('portal.api-clients.edit', $log->client) }}">{{ $log->client->name }}</a>
                                        @elseif ($log->client_name !== null)
                                            <span>{{ $log->client_name }} (deleted)</span>
                                        @else
                                            <span>Unknown</span>
                                        @endif
                                        <small>{{ $log->key_start ? "Key {$log->key_start}…" : 'No valid key' }}</small>
                                    </span>
                                </td>
                                <td class="col-address" data-label="Request">{{ $log->method }} {{ $log->address }}</td>
                                <td data-label="Result"><x-backend::status :tone="$result->tone()">{{ $log->status }} {{ $result->label() }}</x-backend::status></td>
                                <td data-label="Duration">{{ number_format($log->duration_ms) }} ms</td>
                                <td data-label="IP address">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$logs" per-page />
        @endif
    </section>
</x-backend::layouts.app>
