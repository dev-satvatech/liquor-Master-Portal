@use('App\Support\ImageUpload')
@use('App\Support\ProductPage')

@include('backend.products.show._gallery', [
    'owner' => $family,
    'images' => $family->images,
    'fallback' => $family->images->isEmpty() ? ProductPage::sizeImage($family) : null,
    'scope' => 'product',
    'routes' => 'portal.products.images',
    'parameters' => [$family],
    'hint' => 'The first image is the main one. Best with the bottle on a plain or see-through background. '.ImageUpload::hint(multiple: true),
])
