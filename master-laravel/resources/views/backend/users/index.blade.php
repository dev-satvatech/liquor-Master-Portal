@use('App\Enums\PortalRole')
@use('App\Models\User')

<x-backend::layouts.app title="Users & roles">
    <x-backend::page-head title="Users & roles">
        People who can sign in to this portal.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.users.sign-ins')">Sign-in logs</x-backend::button>
            @can('create', User::class)
                <x-backend::button :href="route('portal.users.create')"><x-backend::icon name="plus" /> Add user</x-backend::button>
            @endcan
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card card--table" aria-label="Users">
        <x-backend::filters :action="route('portal.users.index')" :suggestions="route('portal.users.suggestions')" placeholder="Search name or email">
            <x-backend::filter-select name="role" label="Role" :options="['' => 'All roles'] + array_column(PortalRole::cases(), 'value', 'value')" />
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
            <x-backend::filter-select name="signed_in" label="Last sign-in" :options="['' => 'Signed in or not', 'yes' => 'Has signed in', 'no' => 'Never signed in']" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.users._results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
