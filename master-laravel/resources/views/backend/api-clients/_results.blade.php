{{-- Rows and page buttons. Also sent on their own to public/js/live-list.js. --}}

@if ($clients->isEmpty())
    <x-backend::list-empty title="No client websites found">Client websites appear here after they are added.</x-backend::list-empty>
@else
    <div class="table-wrap">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th scope="col">Website</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Start date</th>
                    <th scope="col">End date</th>
                    <th scope="col">Working keys</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($clients as $client)
                    <tr>
                        <td data-label="Website">
                            <span class="cell-stack">
                                <span class="cell-strong">{{ $client->name }}</span>
                                <a class="cell-link" href="{{ $client->website_url }}" target="_blank" rel="noopener noreferrer">{{ parse_url($client->website_url, PHP_URL_HOST) ?: $client->website_url }}</a>
                            </span>
                        </td>
                        <td data-label="Contact">
                            <span class="cell-stack">
                                <span>{{ $client->contact_name ?? ($client->contact_email ? '' : '—') }}</span>
                                <small>{{ $client->contact_email }}</small>
                            </span>
                        </td>
                        <td data-label="Start date">{{ $client->starts_on->format('M j, Y') }}</td>
                        <td data-label="End date">{{ $client->ends_on->format('M j, Y') }}</td>
                        <td data-label="Working keys">{{ $client->working_keys_count }}</td>
                        <td data-label="Status"><x-backend::status :tone="$client->state()->tone()">{{ $client->state()->label() }}</x-backend::status></td>
                        <td class="col-action">
                            <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.api-clients.edit', $client)" :aria-label="'Edit '.$client->name">Edit</x-backend::button></div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-backend::pagination :paginator="$clients" per-page />
@endif
