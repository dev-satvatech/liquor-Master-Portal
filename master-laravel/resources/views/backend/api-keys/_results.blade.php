{{-- Rows and page buttons. Also sent on their own to public/js/live-list.js. --}}

@if ($keys->isEmpty())
    <x-backend::list-empty title="No API keys found">API keys appear here after they are created for a client website.</x-backend::list-empty>
@else
    @include('backend.api-keys._table', ['website' => true])
    <x-backend::pagination :paginator="$keys" per-page />
@endif
