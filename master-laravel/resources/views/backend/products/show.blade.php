@use('App\Enums\ProductStatus')
@use('App\Models\ProductItem')
@use('App\Support\ProductPage')

@php($canEdit = auth()->user()->can('update', $family))

@push('scripts')
    <script src="{{ asset('js/product-page.js') }}?v={{ filemtime(public_path('js/product-page.js')) }}" defer></script>
@endpush

<x-backend::layouts.app :title="$family->product_family_name">
    <div class="product-head">
        <a class="product-head__back" href="{{ route('portal.products.index') }}"><x-backend::icon name="chevron-left" /> Back to products</a>
        <div data-fragment="head">@include('backend.products.show._head')</div>
    </div>

    @if ($canEdit)
        <noscript><x-backend::alert type="warning">Turn on JavaScript in your browser to make changes on this page.</x-backend::alert></noscript>
    @endif

    <div class="product">
        <section class="card product__content" aria-labelledby="content-title">
            <h2 class="card__title" id="content-title">Website content</h2>
            <form class="product__form" method="post" action="{{ route('portal.products.update', $family) }}" data-ajax data-track aria-labelledby="content-title" novalidate>
                @csrf
                @method('put')
                <fieldset class="fields fields--content" @disabled(! $canEdit)>
                    <div class="fields__wide"><x-backend::input scope="content" name="product_family_name" label="Name" :value="$family->product_family_name" maxlength="255" autocomplete="off" required /></div>
                    <x-backend::input scope="content" name="product_family_slug" label="Slug" :value="$family->product_family_slug" maxlength="255" autocomplete="off" hint="Used in web addresses. Old links stop working when it changes." required />
                    <x-backend::switch scope="content" name="product_family_status" label="Status" :on="ProductStatus::Published->value" :off="ProductStatus::Draft->value" on-label="Published" off-label="Draft" :checked="$family->product_family_status === ProductStatus::Published" hint="Published products are sent to client websites. Drafts are hidden, with all their sizes." />
                    <x-backend::select scope="content" name="department_id" label="Department" :value="$family->department_id" :options="$tree->departmentOptions()" required />
                    <x-backend::select scope="content" name="category_id" label="Category" :value="$family->category_id" :options="$tree->categoryOptions()" placeholder="No category" data-groups-from="content-department_id" />
                    <div class="fields__wide"><x-backend::select scope="content" name="brand_id" label="Brand" :value="$family->brand_id" :options="$brands" placeholder="No brand" /></div>
                    <div class="fields__wide"><x-backend::editor scope="content" name="product_family_description" label="Description" :value="$family->product_family_description" :html="$family->descriptionHtml()" maxlength="10000" optional /></div>
                    <div class="fields__wide"><x-backend::textarea scope="content" name="product_family_tasting_notes" label="Tasting notes" :value="$family->product_family_tasting_notes" maxlength="10000" rows="3" optional /></div>
                </fieldset>
                <section class="size__section" aria-labelledby="details-title">
                    <h3 class="size__title" id="details-title">Product details</h3>
                    <p class="card__sub">The same for every size of this product.</p>
                    <fieldset class="fields fields--size" aria-labelledby="details-title" @disabled(! $canEdit)>
                        @include('backend.products._details', ['scope' => 'content'])
                    </fieldset>
                </section>
                <fieldset class="fields" aria-labelledby="meta-title" data-rows="{{ $family->meta->count() }}" @disabled(! $canEdit)>
                    <h3 class="size__title" id="meta-title">Extra details</h3>
                    @include('backend.products._meta', ['metaRows' => ProductPage::metaRows($family), 'scope' => 'content'])
                </fieldset>
                @if ($canEdit)
                    <p class="alert alert--error" data-form-message role="alert" hidden></p>
                    <div class="form__actions"><x-backend::button data-busy-label>Save changes</x-backend::button></div>
                @endif
            </form>
        </section>

        <div class="product__aside">
            <section class="card" aria-labelledby="images-title">
                <h2 class="card__title" id="images-title">Product images</h2>
                <div class="gallery-box" data-fragment="images">@include('backend.products.show._images')</div>
            </section>
            <section class="card" aria-labelledby="about-title">
                <h2 class="card__title" id="about-title">About this product</h2>
                <div data-fragment="about">@include('backend.products.show._about')</div>
            </section>
            @can('delete', $family)
                <section class="card" aria-labelledby="delete-title">
                    <h2 class="card__title" id="delete-title">Delete product</h2>
                    @if ($family->items->isNotEmpty())
                        <p class="card__sub">This product has {{ $family->items->count() }} {{ Str::plural('size', $family->items->count()) }}, so it cannot be deleted. You can make it a draft instead.</p>
                    @else
                        <p class="card__sub">This also deletes the images of the product, and cannot be undone.</p>
                        <form method="post" action="{{ route('portal.products.destroy', $family) }}" data-confirm="Delete {{ $family->product_family_name }}? This cannot be undone.">
                            @csrf
                            @method('delete')
                            <x-backend::button variant="danger-outline" size="sm">Delete product</x-backend::button>
                        </form>
                    @endif
                </section>
            @endcan
        </div>

        <section class="card card--table product__sizes" aria-labelledby="sizes-title">
            <div class="card__head">
                <h2 class="card__title sizes__title" id="sizes-title">Sizes <span class="tab__count">{{ $family->items->count() }}</span></h2>
                @can('create', ProductItem::class)
                    <x-backend::button variant="secondary" size="sm" :href="route('portal.products.items.create', $family)"><x-backend::icon name="plus" /> Add size</x-backend::button>
                @endcan
            </div>
            <div data-sizes>
                @foreach ($family->items as $item)
                    @include('backend.products.show._size', ['open' => $family->items->count() <= 3])
                @endforeach
            </div>
            @if ($family->items->isEmpty())
                <x-backend::empty title="No sizes yet">Sizes and packs appear here after they are added.</x-backend::empty>
            @endif
            <datalist id="containers">
                @foreach (['bottle', 'can', 'keg', 'bag', 'box', 'pack'] as $container)
                    <option value="{{ $container }}"></option>
                @endforeach
            </datalist>
        </section>
    </div>

    <p class="list-message" data-toast role="status" hidden></p>
</x-backend::layouts.app>
