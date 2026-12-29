{{-- Who viewed, paused, resumed or deleted the keys of a website. Also sent on its own to public/js/api-keys.js. --}}

@if ($events->isEmpty())
    <x-backend::empty title="No changes yet">Viewing, copying, pausing, resuming or deleting a key is recorded here.</x-backend::empty>
@else
    <div class="table-wrap">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Key</th>
                    <th scope="col">Action</th>
                    <th scope="col">Administrator</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td data-label="Date"><x-backend::datetime :value="$event->created_at" seconds stacked /></td>
                        <td data-label="Key">
                            <span class="cell-stack">
                                <span>{{ $event->key_label ?? 'No label' }}</span>
                                <small>{{ $event->key_start }}…</small>
                            </span>
                        </td>
                        <td data-label="Action"><x-backend::status :tone="$event->action->tone()">{{ $event->action->name }}</x-backend::status></td>
                        <td data-label="Administrator">
                            <span class="cell-stack">
                                <span>{{ $event->user_name }}</span>
                                <small>{{ $event->user_email }}</small>
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
