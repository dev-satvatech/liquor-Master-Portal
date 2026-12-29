{{-- Rows and page buttons. Also sent on their own to public/js/live-list.js. --}}

@if ($users->isEmpty())
    <x-backend::list-empty title="No users found">Users appear here after they are added.</x-backend::list-empty>
@else
    <div class="table-wrap">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col">Last sign-in</th>
                    <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td data-label="Name"><span class="cell-strong">{{ $user->name }}</span></td>
                        <td data-label="Email">{{ $user->email }}</td>
                        <td data-label="Role">{{ $user->roleName() ?? 'No role' }}</td>
                        <td data-label="Status"><x-backend::status :tone="$user->is_active ? 'success' : 'neutral'">{{ $user->is_active ? 'Active' : 'Inactive' }}</x-backend::status></td>
                        <td data-label="Last sign-in"><x-backend::datetime :value="$user->last_login_at" /></td>
                        <td class="col-action">
                            @can('update', $user)
                                <div class="actions"><x-backend::button variant="secondary" size="sm" :href="route('portal.users.edit', $user)" :aria-label="'Edit '.$user->name">Edit</x-backend::button></div>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-backend::pagination :paginator="$users" per-page />
@endif
