{{-- Shows a stored UTC date in the portal timezone. --}}
@props(['value' => null, 'empty' => 'Never', 'seconds' => false])

@if ($value)
    <time datetime="{{ $value->toIso8601ZuluString() }}">{{ app(\App\Support\PortalTimezone::class)->format($value, $seconds) }}</time>
@else
    {{ $empty }}
@endif
