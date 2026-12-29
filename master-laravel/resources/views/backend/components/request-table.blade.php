{{-- Rows of the request log. "short", for the dashboard, leaves out the seconds, duration and IP address. --}}
@use('App\Enums\ApiRequestResult')
@props(['logs', 'short' => false])

<div class="table-wrap">
    <table @class(['table table--stack table--log', 'table--short' => $short])>
        <thead>
            <tr>
                <th scope="col">{{ $short ? 'Time' : 'Date' }}</th>
                <th scope="col">Website</th>
                <th scope="col">Request</th>
                <th scope="col">Result</th>
                @unless ($short)
                    <th scope="col">Duration</th>
                    <th scope="col">IP address</th>
                @endunless
            </tr>
        </thead>
        <tbody>
            @foreach ($logs as $log)
                @php($result = ApiRequestResult::fromStatus($log->status))
                <tr>
                    <td data-label="{{ $short ? 'Time' : 'Date' }}"><x-backend::datetime :value="$log->created_at" :seconds="! $short" :stacked="! $short" /></td>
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
                    @unless ($short)
                        <td data-label="Duration">{{ number_format($log->duration_ms) }} ms</td>
                        <td data-label="IP address">{{ $log->ip_address ?? '—' }}</td>
                    @endunless
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
