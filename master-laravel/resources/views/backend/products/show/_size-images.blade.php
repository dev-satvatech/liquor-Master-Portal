@use('App\Support\ImageUpload')
@use('App\Support\ProductPage')

@include('backend.products.show._gallery', [
    'owner' => $item,
    'images' => $item->images,
    'fallback' => null,
    'scope' => ProductPage::key($item),
    'routes' => 'portal.products.items.images',
    'parameters' => [$family, $item],
    'hint' => 'Sent to client websites with this size. '.ImageUpload::hint(multiple: true),
])
