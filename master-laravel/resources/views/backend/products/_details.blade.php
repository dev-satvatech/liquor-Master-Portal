@use('App\Http\Requests\Backend\ProductFamilyRequest')
@use('App\Support\Countries')

{{-- Details that are the same for every size. scope: see the input component. --}}
<x-backend::input :scope="$scope" name="product_family_abv" label="ABV (%)" inputmode="decimal" :value="$family?->product_family_abv" autocomplete="off" :optional="$scope !== null" />
<x-backend::input :scope="$scope" name="product_family_ibu" label="IBU" inputmode="decimal" :value="$family?->product_family_ibu" autocomplete="off" :optional="$scope !== null" />
<x-backend::input :scope="$scope" name="product_family_thc_mg" label="THC (mg)" inputmode="decimal" :value="$family?->product_family_thc_mg" autocomplete="off" :optional="$scope !== null" />
<x-backend::input :scope="$scope" name="product_family_age_years" label="Age (years)" type="number" min="0" max="65535" :value="$family?->product_family_age_years" :optional="$scope !== null" />
@foreach (ProductFamilyRequest::TEXT_DETAILS as $field => $label)
    @if ($field === 'country')
        <x-backend::searchable-select :scope="$scope" name="product_family_country" :label="$label" :value="$family?->product_family_country" :options="Countries::options($family?->product_family_country)" placeholder="No country" :optional="$scope !== null" />
    @else
        <x-backend::input :scope="$scope" :name="'product_family_'.$field" :label="$label" :value="$family?->{'product_family_'.$field}" maxlength="100" autocomplete="off"
            :hint="$scope ? null : ['origin' => 'Such as Craft or Imported.', 'subtype' => 'Such as Red or White.', 'varietal' => 'Grape, such as Shiraz.'][$field] ?? null" :optional="$scope !== null" />
    @endif
@endforeach
