@props(['variant' => 'primary', 'size' => null, 'href' => null])

@php($classes = ['btn', "btn--{$variant}", "btn--{$size}" => $size])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
