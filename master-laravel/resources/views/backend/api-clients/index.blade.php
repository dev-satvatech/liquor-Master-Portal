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
        <x-backend::filters :action="route('portal.api-clients.index')" placeholder="Search name, address or contact">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses'] + ApiClientState::options() + [ApiClient::ENDING_SOON => 'Ending within '.ApiClient::ENDING_SOON_DAYS.' days']" />
        </x-backend::filters>

        @if ($clients->isEmpty())
            <x-backend::empty title="No client websites found">
                {{ request()->anyFilled(['q', 'status']) ? 'Change the search or filters.' : 'Client websites appear here after they are added.' }}
            </x-backend::empty>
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
    </section>
</x-backend::layouts.app>
