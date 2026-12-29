{{-- Rows and page buttons. Also sent on their own to public/js/live-list.js. --}}

@if ($logs->isEmpty())
    <x-backend::list-empty title="No sign-ins found">Sign-ins appear here after someone tries to sign in.</x-backend::list-empty>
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
    <x-backend::pagination :paginator="$logs" per-page />
@endif
