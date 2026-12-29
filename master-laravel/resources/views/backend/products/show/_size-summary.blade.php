@use('App\Enums\ProductStatus')

<span class="size__name">
    <strong>{{ $item->sizeName() }}</strong>
    <small>{{ $item->title() }}</small>
</span>
<x-backend::status :tone="$item->product_item_status === ProductStatus::Published ? 'success' : 'neutral'">{{ $item->product_item_status->name }}</x-backend::status>
