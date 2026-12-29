@csrf
<div class="form__grid">
    <x-backend::input name="department_name" label="Name" :value="$department?->department_name" maxlength="255" autocomplete="off" required />
    <x-backend::input name="department_slug" label="Slug" :value="$department?->department_slug" maxlength="255" autocomplete="off" :hint="$department ? 'Used in web addresses. Changing it can break existing links.' : 'Used in web addresses. Leave empty to make it from the name.'" />
    <x-backend::input name="department_sort_order" label="Sort order" type="number" min="0" max="65535" :value="$department?->department_sort_order ?? $nextSortOrder" hint="Lower numbers come first." required />
</div>
<x-backend::input name="department_short_description" label="Short description" :value="$department?->department_short_description" maxlength="500" hint="Up to 500 characters." />
<x-backend::textarea name="department_description" label="Description" :value="$department?->department_description" maxlength="10000" />
<input type="hidden" name="department_is_active" value="0">
<x-backend::checkbox name="department_is_active" label="Active. Inactive departments are not sent to client websites." :checked="$department?->department_is_active ?? true" />
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.departments.index')">Cancel</x-backend::button>
    <x-backend::button>{{ $department ? 'Save changes' : 'Add department' }}</x-backend::button>
</div>
