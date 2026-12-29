<x-backend::layouts.app title="Add product family">
    <x-backend::page-head title="Add product family" />

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.products.store') }}" novalidate>
            @include('backend.products._form', ['family' => null])
        </form>
    </section>
</x-backend::layouts.app>
