@use('App\Enums\LoginResult')

<x-backend::layouts.app title="Sign-in log">
    <x-backend::page-head title="Sign-in log">
        Sign-ins and failed attempts, newest first.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.users.index')">Back to users</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card card--table" aria-label="Sign-in log">
        <x-backend::filters :action="route('portal.users.sign-ins')" placeholder="Search email">
            <x-backend::filter-select name="result" label="Result" :options="['' => 'All results'] + collect(LoginResult::cases())->mapWithKeys(fn ($result) => [$result->value => $result->label()])->all()" />
        </x-backend::filters>

        @if ($logs->isEmpty())
            <x-backend::empty title="No sign-ins found">Change the search or filters.</x-backend::empty>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Email</th>
                            <th scope="col">User</th>
                            <th scope="col">Result</th>
                            <th scope="col">IP address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td data-label="Time"><x-backend::datetime :value="$log->created_at" /></td>
                                <td data-label="Email">{{ $log->email }}</td>
                                <td data-label="User">{{ $log->user?->name ?? 'Unknown' }}</td>
                                <td data-label="Result"><x-backend::status :tone="$log->result->tone()">{{ $log->result->label() }}</x-backend::status></td>
                                <td data-label="IP address">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-backend::pagination :paginator="$logs" />
        @endif
    </section>
</x-backend::layouts.app>
