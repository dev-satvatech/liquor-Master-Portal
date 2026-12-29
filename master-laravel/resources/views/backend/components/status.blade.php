{{-- tone: info, success, warning, danger, violet or neutral --}}
@props(['tone' => 'neutral'])

<span {{ $attributes->class(['status', "status--{$tone}"]) }}>{{ $slot }}</span>
