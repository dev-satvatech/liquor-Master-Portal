<x-backend::layouts.auth title="Forgot password">
    <form class="card" method="post" action="{{ route('portal.password.email') }}" novalidate>
        @csrf

        <div class="card__head">
            <h1 class="card__title">Forgot password</h1>
            <p class="card__lead">Enter your email and we will send you a link to set a new password.</p>
        </div>

        @if (session('status'))
            <x-backend::alert type="success">{{ session('status') }}</x-backend::alert>
        @endif

        <x-backend::input name="email" label="Email" type="email" autocomplete="username" placeholder="you@example.com" required autofocus />

        <x-backend::button>Send reset link</x-backend::button>
        <x-backend::button variant="secondary" :href="route('portal.login')">Back to sign in</x-backend::button>
    </form>
</x-backend::layouts.auth>
