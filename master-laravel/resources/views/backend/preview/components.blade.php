<x-backend::layouts.app title="Component preview">
    <x-backend::page-head title="Component preview">
        Local only. All records are sample data.
        <x-slot:actions>
            <x-backend::button variant="secondary" :href="route('portal.preview.dashboard')">View dashboard</x-backend::button>
            <x-backend::button type="button"><x-backend::icon name="plus" /> Add record</x-backend::button>
        </x-slot:actions>
    </x-backend::page-head>

    <x-backend::alert type="success">The record was saved.</x-backend::alert>
    <x-backend::alert type="error">The record could not be saved.</x-backend::alert>
    <x-backend::alert type="warning">This account expires in 7 days.</x-backend::alert>
    <x-backend::alert>Changes appear in the API after publishing.</x-backend::alert>

    <section class="card card--table" aria-label="Sample list">
        <x-backend::filters :action="route('portal.preview.components')" placeholder="Search name or slug">
            <x-backend::filter-select name="status" label="Status" :options="['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive']" />
        </x-backend::filters>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Slug</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td data-label="Name"><span class="cell-strong">{{ $row['name'] }}</span></td>
                            <td data-label="Slug">{{ $row['slug'] }}</td>
                            <td data-label="Status"><x-backend::status :tone="$row['active'] ? 'success' : 'neutral'">{{ $row['active'] ? 'Active' : 'Inactive' }}</x-backend::status></td>
                            <td class="col-action">
                                <div class="actions"><x-backend::button type="button" variant="secondary" size="sm">Edit</x-backend::button></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-backend::pagination :paginator="$rows" />
    </section>

    <section class="card" aria-labelledby="form-title">
        <h2 class="card__title" id="form-title">Sample form</h2>
        <div class="form">
            <div class="form__grid">
                <x-backend::input name="demo_name" label="Name" value="Demo record" required />
                <x-backend::input name="demo_slug" label="Slug" value="demo record" hint="Lowercase letters, numbers and hyphens." required />
                <x-backend::select name="demo_department" label="Department" placeholder="Choose a department" :options="['wine' => 'Wine', 'spirits' => 'Spirits', 'beer' => 'Beer']" value="spirits" />
            </div>
            <x-backend::textarea name="demo_description" label="Description" hint="Shown to client websites." />
            <x-backend::checkbox name="demo_active" label="Active" checked />
            <div class="form__actions">
                <x-backend::button type="button" variant="danger">Delete</x-backend::button>
                <x-backend::button type="button" variant="secondary">Cancel</x-backend::button>
                <x-backend::button type="button">Save</x-backend::button>
            </div>
        </div>
    </section>
</x-backend::layouts.app>
