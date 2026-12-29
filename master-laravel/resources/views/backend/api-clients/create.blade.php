<x-backend::layouts.app title="Add client website">
    <x-backend::page-head title="Add client website">You create its API key in the next step.</x-backend::page-head>

    <section class="card">
        <form class="form" method="post" action="{{ route('portal.api-clients.store') }}" novalidate>
            @include('backend.api-clients._form', ['client' => null])
        </form>
    </section>
</x-backend::layouts.app>
