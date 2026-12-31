{{-- Extra details, with buttons to add and remove them. The buttons are in public/js/backend.js. --}}
<p class="card__sub">Facts without a field of their own, such as ingredients or a serving suggestion. A name can be used more than once.</p>
<div class="form__rows" data-rows-list data-fragment="meta">
    @include('backend.products._meta-rows')
</div>
@if ($canEdit)
    <template>@include('backend.products._meta-row', ['index' => '__INDEX__', 'row' => []])</template>
    <div><x-backend::button type="button" variant="secondary" size="sm" data-row-add hidden><x-backend::icon name="plus" /> Add detail</x-backend::button></div>
@endif
