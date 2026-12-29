@props(['type' => 'info'])

<div {{ $attributes->class(['alert', "alert--{$type}"]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <x-backend::icon :name="['success' => 'check', 'warning' => 'warning', 'error' => 'warning'][$type] ?? 'info'" />
    <div>{{ $slot }}</div>
</div>
