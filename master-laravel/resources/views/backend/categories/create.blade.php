<x-backend::layouts.app title="Add category">
    <x-backend::page-head title="Add category" />

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.categories.store') }}" novalidate>
            @include('backend.categories._form', ['category' => null])
        </form>
    </section>
</x-backend::layouts.app>
