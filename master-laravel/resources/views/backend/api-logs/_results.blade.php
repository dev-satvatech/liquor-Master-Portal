{{-- Rows and page buttons. Also sent on their own to public/js/live-list.js. --}}

@if ($logs->isEmpty())
    <x-backend::list-empty title="No requests found">Requests appear here when a client website uses the API.</x-backend::list-empty>
@else
    <x-backend::request-table :logs="$logs" />
    <x-backend::pagination :paginator="$logs" per-page />
@endif
