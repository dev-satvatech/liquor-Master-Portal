@use('App\Enums\ProductStatus')

@csrf
<div class="form__grid">
    <x-backend::input name="product_family_name" label="Name" :value="$family?->product_family_name" maxlength="255" autocomplete="off" hint="Without the size or pack, such as Corona Extra." required />
    <x-backend::input name="product_family_slug" label="Slug" :value="$family?->product_family_slug" maxlength="255" autocomplete="off" :hint="$family ? 'Used in web addresses. Changing it can break existing links.' : 'Used in web addresses. Leave empty to make it from the name.'" />
    <x-backend::select name="department_id" label="Department" :value="$family?->department_id ?? request()->integer('department')" :options="$tree->departmentOptions()" placeholder="Choose a department" required />
    <x-backend::select name="category_id" label="Category" :value="$family?->category_id" :options="$tree->categoryOptions()" placeholder="No category" hint="Shows the categories of the chosen department." data-groups-from="department_id" />
    <x-backend::select name="brand_id" label="Brand" :value="$family?->brand_id" :options="$brands" placeholder="No brand" />
    <x-backend::select name="product_family_status" label="Status" :value="($family?->product_family_status ?? ProductStatus::Draft)->value" :options="ProductStatus::options()" hint="Drafts are not sent to client websites." required />
</div>
<x-backend::textarea name="product_family_description" label="Description" :value="$family?->product_family_description" maxlength="10000" />
<x-backend::textarea name="product_family_tasting_notes" label="Tasting notes" :value="$family?->product_family_tasting_notes" maxlength="10000" />
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.products.index')">Cancel</x-backend::button>
    <x-backend::button>{{ $family ? 'Save changes' : 'Add product family' }}</x-backend::button>
</div>
