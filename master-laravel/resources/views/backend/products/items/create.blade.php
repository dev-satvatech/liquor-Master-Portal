<x-backend::layouts.app title="Add item">
    <x-backend::page-head title="Add item">
        Product family: {{ $family->product_family_name }}
    </x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.products.items.store', $family) }}" novalidate>
            @include('backend.products.items._form', ['item' => null])
        </form>
    </section>
</x-backend::layouts.app>
