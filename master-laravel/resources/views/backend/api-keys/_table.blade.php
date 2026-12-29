{{-- API keys. "website" shows the website of each key. public/js/api-keys.js replaces the cells with data-key-cell. --}}

<div class="table-wrap">
    <table class="table table--stack">
        <thead>
            <tr>
                <th scope="col">Label and key</th>
                @if ($website)
                    <th scope="col">Website</th>
                @endif
                <th scope="col">Limits</th>
                <th scope="col">Status</th>
                <th scope="col">Created</th>
                <th scope="col">Last used</th>
                <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($keys as $key)
                @php($data = ['key' => $key, 'client' => $website ? $key->client : $client])
                <tr data-key-row>
                    <td data-label="Label and key" data-key-cell="label">@include('backend.api-keys._label', $data)</td>
                    @if ($website)
                        <td data-label="Website">
                            <span class="cell-stack">
                                <a href="{{ route('portal.api-clients.edit', $key->client) }}">{{ $key->client->name }}</a>
                                @if ($key->client->state() !== \App\Enums\ApiClientState::Active)
                                    <small>No access: {{ $key->client->state()->label() }}</small>
                                @endif
                            </span>
                        </td>
                    @endif
                    <td data-label="Limits" data-key-cell="limits">@include('backend.api-keys._limits', $data)</td>
                    <td data-label="Status" data-key-cell="status">@include('backend.api-keys._status', $data)</td>
                    <td data-label="Created"><x-backend::datetime :value="$key->created_at" /></td>
                    <td data-label="Last used"><x-backend::datetime :value="$key->last_used_at" /></td>
                    <td class="col-action" data-key-cell="actions">@include('backend.api-keys._actions', $data)</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
