<x-backend::layouts.app title="Add brand">
    <x-backend::page-head title="Add brand" />

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.brands.store') }}" enctype="multipart/form-data" novalidate>
            @include('backend.brands._form', ['brand' => null])
        </form>
    </section>
</x-backend::layouts.app>
