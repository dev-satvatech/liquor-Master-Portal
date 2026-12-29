{{-- First cell of a row in a <tbody data-sortable>. See public/js/backend.js. --}}
@props(['label', 'dataUrl'])

<td class="col-drag">
    <button class="drag-handle" type="button" data-drag-handle data-url="{{ $dataUrl }}" aria-label="Move {{ $label }}. Drag, or press the up and down arrow keys." title="Drag to change the order">
        <x-backend::icon name="grip" />
    </button>
</td>
