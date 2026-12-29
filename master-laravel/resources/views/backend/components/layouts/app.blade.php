@props(['title'])

<x-backend::layouts.base :title="$title">
    <div class="app" id="app">
        <x-backend::sidebar />
        <div class="scrim" data-nav-close></div>

        <div class="content">
            <x-backend::topbar />

            <main class="page">
                @if (session('status'))
                    <x-backend::alert type="success">{{ session('status') }}</x-backend::alert>
                @endif
                @if (session('error'))
                    <x-backend::alert type="error">{{ session('error') }}</x-backend::alert>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</x-backend::layouts.base>
