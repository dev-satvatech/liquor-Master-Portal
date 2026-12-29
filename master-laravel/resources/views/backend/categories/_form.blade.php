@php($inUse = $category && $category->children_count + $category->product_families_count > 0)

@csrf
<div class="form__grid">
    <x-backend::input name="category_name" label="Name" :value="$category?->category_name" maxlength="255" autocomplete="off" required />
    <x-backend::input name="category_slug" label="Slug" :value="$category?->category_slug" maxlength="255" autocomplete="off" :hint="$category ? 'Used in web addresses. Changing it also changes the path of its subcategories and can break existing links.' : 'Used in web addresses. Leave empty to make it from the name.'" />
    @if ($inUse)
        <x-backend::select name="department_id" label="Department" :value="$category->department_id" :options="[$category->department_id => $category->department->department_name]" hint="Cannot change while subcategories or product families use this category." required />
    @else
        <x-backend::select name="department_id" label="Department" :value="$category?->department_id ?? request()->integer('department')" :options="$tree->departmentOptions()" placeholder="Choose a department" required />
    @endif
    <x-backend::select name="parent_category_id" label="Parent category" :value="$category?->parent_category_id" :options="$tree->parentOptions($category)" placeholder="None (top level)" hint="Must be in the same department." data-groups-from="department_id" />
    <x-backend::input name="category_sort_order" label="Sort order" type="number" min="0" max="65535" :value="$category?->category_sort_order" hint="Lower numbers come first. Leave empty to place it last." />
</div>
<x-backend::input name="category_short_description" label="Short description" :value="$category?->category_short_description" maxlength="500" hint="Up to 500 characters." />
<x-backend::textarea name="category_description" label="Description" :value="$category?->category_description" maxlength="10000" />
<input type="hidden" name="category_is_active" value="0">
<x-backend::checkbox name="category_is_active" label="Active. Inactive categories are not sent to client websites." :checked="$category?->category_is_active ?? true" />
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.categories.index')">Cancel</x-backend::button>
    <x-backend::button>{{ $category ? 'Save changes' : 'Add category' }}</x-backend::button>
</div>
