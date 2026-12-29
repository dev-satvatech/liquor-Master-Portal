@use('App\Enums\PortalRole')
@use('App\Models\User')

<x-backend::layouts.app title="Users & roles">
    <x-backend::page-head title="Users & roles">
        People who can sign in to this portal.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.users.sign-ins')">Sign-in log</x-backend::button>
            @can('create', User::class)
                <x-backend::button :href="route('portal.users.create')"><x-backend::icon name="plus" /> Add user</x-backend::button>
            @endcan
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card card--table" aria-label="Users">
        <x-backend::filters :action="route('portal.users.index')" placeholder="Search name or email">
            <x-backend::filter-select name="role" label="Role" :options="['' => 'All roles'] + array_column(PortalRole::cases(), 'value', 'value')" />
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
        </x-backend::filters>

        @if ($users->isEmpty())
            <x-backend::empty title="No users found">Change the search or filters.</x-backend::empty>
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
            <x-backend::pagination :paginator="$users" />
        @endif
    </section>
</x-backend::layouts.app>
