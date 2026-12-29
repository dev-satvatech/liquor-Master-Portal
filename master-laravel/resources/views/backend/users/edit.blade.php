<x-backend::layouts.app :title="'Edit '.$user->name">
    <x-backend::page-head :title="'Edit '.$user->name">
        Last sign-in: <x-backend::datetime :value="$user->last_login_at" />
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.users.update', $user) }}" novalidate>
            @method('put')
            @include('backend.users._form')
        </form>
    </section>
</x-backend::layouts.app>
