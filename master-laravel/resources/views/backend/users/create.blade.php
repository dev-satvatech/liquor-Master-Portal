<x-backend::layouts.app title="Add user">
    <x-backend::page-head title="Add user" />

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.users.store') }}" novalidate>
            @include('backend.users._form', ['user' => null, 'isSelf' => false])
        </form>
    </section>
</x-backend::layouts.app>
