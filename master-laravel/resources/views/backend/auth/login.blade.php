@php($canSignIn = Route::has('portal.login.store'))

<x-backend::layouts.auth title="Sign in">
    <form class="card" method="post" @if ($canSignIn) action="{{ route('portal.login.store') }}" @endif novalidate>
        @csrf

        <div class="card__head">
            <h1 class="card__title">Sign in</h1>
            <p class="card__lead">Manage the master catalog and client website access.</p>
        </div>

        @unless ($canSignIn)
            <x-backend::alert type="warning">Sign-in is not connected yet.</x-backend::alert>
        @endunless

        <x-backend::input name="email" label="Email" type="email" autocomplete="username" placeholder="you@example.com" required autofocus />

        <x-backend::field id="password" label="Password" error-key="password">
            @if (Route::has('portal.password.request'))
                <x-slot:aside><a href="{{ route('portal.password.request') }}">Forgot password?</a></x-slot:aside>
            @endif
            <div class="password">
                <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button class="password__toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password" data-password-toggle>
                    <x-backend::icon name="eye" class="icon-show" />
                    <x-backend::icon name="eye-off" class="icon-hide" />
                </button>
            </div>
        </x-backend::field>

        <x-backend::checkbox name="remember" label="Keep me signed in on this device" />

        <x-backend::button :disabled="! $canSignIn">Sign in <x-backend::icon name="arrow-right" /></x-backend::button>

        <div class="notice">
            <x-backend::icon name="lock" />
            <p>Staff accounts only. Accounts are created by an administrator.</p>
        </div>
    </form>
</x-backend::layouts.auth>
