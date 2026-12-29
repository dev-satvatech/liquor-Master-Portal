{{-- Numbers are connected as each catalog and API module is built. --}}
<x-backend::layouts.app title="Dashboard">
    <x-backend::page-head title="Dashboard">Master catalog and client website overview</x-backend::page-head>

    <section class="kpis" aria-label="Key numbers">
        <x-backend::kpi label="Product families" note="Not connected yet" />
        <x-backend::kpi label="Product items" note="Not connected yet" />
        <x-backend::kpi label="Brands" note="Not connected yet" />
        <x-backend::kpi label="Active client websites" note="Not connected yet" />
    </section>

    <div class="split">
        <section class="card card--table" aria-labelledby="requests-title">
            <div class="card__head">
                <h2 class="card__title" id="requests-title">Recent API requests</h2>
            </div>
            <x-backend::empty title="No data yet">Requests from client websites will appear here.</x-backend::empty>
        </section>

        <section class="card" aria-labelledby="attention-title">
            <h2 class="card__title" id="attention-title">Needs attention</h2>
            <x-backend::empty title="No data yet">Missing images, missing barcodes and expiring client accounts will appear here.</x-backend::empty>
        </section>
    </div>
</x-backend::layouts.app>
