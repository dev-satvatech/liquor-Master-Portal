{{-- Shows a stored UTC date in the portal timezone. "stacked" puts the time in small text below the date. --}}
@props(['value' => null, 'empty' => 'Never', 'seconds' => false, 'stacked' => false])

@if ($value && $stacked)
    @php($timezone = app(\App\Support\PortalTimezone::class))
    <time class="cell-stack" datetime="{{ $value->toIso8601ZuluString() }}"><span class="cell-strong">{{ $timezone->day($value) }}</span> <small>{{ $timezone->time($value, $seconds) }}</small></time>
@elseif ($value)
    <time datetime="{{ $value->toIso8601ZuluString() }}">{{ app(\App\Support\PortalTimezone::class)->format($value, $seconds) }}</time>
@else
    {{ $empty }}
@endif
