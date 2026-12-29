<x-backend::layouts.auth title="Sign in">
    <form class="card" method="post" action="{{ route('portal.login.store') }}" novalidate>
        @csrf

        <div class="card__head">
            <h1 class="card__title">Sign in</h1>
            <p class="card__lead">Manage the master catalog and client website access.</p>
        </div>

        @if (session('status'))
            <x-backend::alert type="success">{{ session('status') }}</x-backend::alert>
        @endif

        <x-backend::input name="email" label="Email" type="email" autocomplete="username" placeholder="you@example.com" required autofocus />

        <x-backend::password autocomplete="current-password" placeholder="Enter your password" required>
            <x-slot:aside><a href="{{ route('portal.password.request') }}">Forgot password?</a></x-slot:aside>
        </x-backend::password>

        <x-backend::checkbox name="remember" label="Keep me signed in on this device" />

        <x-backend::button>Sign in <x-backend::icon name="arrow-right" /></x-backend::button>

        <div class="notice">
            <x-backend::icon name="lock" />
            <p>Staff accounts only. Accounts are created by an administrator.</p>
        </div>
    </form>
</x-backend::layouts.auth>
