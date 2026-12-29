<x-backend::layouts.app title="Add department">
    <x-backend::page-head title="Add department" />

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.departments.store') }}" novalidate>
            @include('backend.departments._form', ['department' => null])
        </form>
    </section>
</x-backend::layouts.app>
