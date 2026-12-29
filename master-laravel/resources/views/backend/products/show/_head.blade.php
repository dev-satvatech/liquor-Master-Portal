@use('App\Enums\ProductStatus')

<div class="product-head__title">
    <h1 class="page-head__title">{{ $family->product_family_name }}</h1>
    <x-backend::status :tone="$family->product_family_status === ProductStatus::Published ? 'success' : 'neutral'">{{ $family->product_family_status->name }}</x-backend::status>
</div>
<p class="page-head__meta product-head__slug">{{ $family->product_family_slug }}</p>
