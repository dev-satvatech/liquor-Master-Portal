{{-- Shows a stored UTC date in the portal timezone. --}}
@props(['value' => null, 'empty' => 'Never'])

@if ($value)
    <time datetime="{{ $value->toIso8601ZuluString() }}">{{ $value->copy()->setTimezone(config('portal.timezone'))->format('M j, Y g:i A T') }}</time>
@else
    {{ $empty }}
@endif
