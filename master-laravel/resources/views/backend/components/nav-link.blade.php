@props(['label', 'icon', 'route', 'active'])

@if (Route::has($route))
    @php($isActive = request()->routeIs($active))
    <a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>
        <x-backend::icon :name="$icon" />
        <span class="nav-link__label">{{ $label }}</span>
    </a>
@else
    <span class="nav-link is-disabled">
        <x-backend::icon :name="$icon" />
        <span class="nav-link__label">{{ $label }}</span>
        <span class="nav-link__soon">Soon</span>
    </span>
@endif
