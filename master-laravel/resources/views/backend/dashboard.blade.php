{{-- "attention" and "requests" are null when the user may not see them. See App\Services\Dashboard. --}}
<x-backend::layouts.app title="Dashboard">
    <x-backend::page-head title="Dashboard">{{ $requests === null ? 'Master catalog overview' : 'Master catalog and client website overview' }}</x-backend::page-head>

    @if ($numbers !== [])
        <section class="kpis" aria-label="Key numbers">
            @foreach ($numbers as $number)
                <x-backend::kpi :label="$number['label']" :value="number_format($number['value'])" :note="$number['note']" :href="$number['url']" />
            @endforeach
        </section>
    @endif

    <div @class(['split' => $requests !== null && $attention !== null])>
        @if ($requests !== null)
            <section class="card card--table" aria-labelledby="requests-title">
                <div class="card__head">
                    <h2 class="card__title" id="requests-title">Recent API requests</h2>
                    @if ($requests->isNotEmpty())
                        <a class="card__link" href="{{ route('portal.api-logs.index') }}">View request log</a>
                    @endif
                </div>
                @if ($requests->isEmpty())
                    <x-backend::empty title="No requests yet">Requests appear here when a client website uses the API.</x-backend::empty>
                @else
                    <x-backend::request-table :logs="$requests" short />
                @endif
            </section>
        @endif

        @if ($attention !== null)
            <section class="card" aria-labelledby="attention-title">
                <h2 class="card__title" id="attention-title">Needs attention</h2>
                @if ($attention === [])
                    <x-backend::empty title="All good">Nothing needs attention right now.</x-backend::empty>
                @else
                    <ul class="todo">
                        @foreach ($attention as $entry)
                            <li>
                                <a href="{{ $entry['url'] }}">
                                    <span class="todo__count todo__count--{{ $entry['tone'] }}">{{ number_format($entry['count']) }}</span>
                                    <span class="todo__text"><span class="todo__title">{{ $entry['title'] }}</span><span class="todo__desc">{{ $entry['note'] }}</span></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>
</x-backend::layouts.app>
