@use('App\Enums\LoginResult')

<x-backend::layouts.app title="Sign-in logs">
    <x-backend::page-head title="Sign-in logs">
        Sign-ins and failed attempts, newest first.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.users.index')">Back to users</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <section class="card card--table" aria-label="Sign-in logs">
        <x-backend::filters :action="route('portal.users.sign-ins')" :suggestions="route('portal.users.sign-ins.suggestions')" placeholder="Search email">
            <x-backend::filter-select name="result" label="Result" :options="['' => 'All results'] + collect(LoginResult::cases())->mapWithKeys(fn ($result) => [$result->value => $result->label()])->all()" />
        </x-backend::filters>

        <x-backend::list-results>
            @include('backend.users._sign-in-results')
        </x-backend::list-results>
    </section>
</x-backend::layouts.app>
