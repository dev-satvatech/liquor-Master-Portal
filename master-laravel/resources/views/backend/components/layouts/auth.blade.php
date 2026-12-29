@props(['title'])

<x-backend::layouts.base :title="$title">
    <div class="auth">
        <main class="auth__main">
            <x-backend::brand />
            {{ $slot }}
        </main>

        <footer class="auth__footer">
            <span>© {{ now()->year }} {{ config('app.name') }}</span>
        </footer>
    </div>
</x-backend::layouts.base>
