@use('App\Support\ProductPage')

@include('backend.products._meta-rows', [
    'metaRows' => ProductPage::metaRows($family),
    'scope' => 'content',
    'canEdit' => auth()->user()->can('update', $family),
])
