<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <x-backend::brand />

    @foreach (config('portal.navigation') as $group => $items)
        @php($items = array_filter($items, fn ($item) => ! isset($item['permission']) || auth()->user()?->canAny((array) $item['permission'])))
        @continue($items === [])
        <nav class="nav-group" aria-label="{{ $group }}">
            <span class="nav-group__label">{{ $group }}</span>
            @foreach ($items as $item)
                <x-backend::nav-link :label="$item['label']" :icon="$item['icon']" :route="$item['route']" :active="$item['active']" />
            @endforeach
        </nav>
    @endforeach

    @auth
        <div class="user">
            <span class="user__avatar" aria-hidden="true">{{ Str::of(auth()->user()->name)->squish()->explode(' ')->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('') }}</span>
            <a class="user__text" href="{{ route('portal.profile.edit') }}" aria-label="My profile">
                <span class="user__name">{{ auth()->user()->name }}</span>
                <span class="user__role">{{ auth()->user()->roleName() ?? auth()->user()->email }}</span>
            </a>
            <form method="post" action="{{ route('portal.logout') }}">
                @csrf
                <button type="submit" class="btn btn--ghost" aria-label="Sign out"><x-backend::icon name="sign-out" /></button>
            </form>
        </div>
    @endauth
</aside>
