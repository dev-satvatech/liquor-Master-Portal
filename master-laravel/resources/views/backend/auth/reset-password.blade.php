<x-backend::layouts.auth title="Set a new password">
    <form class="card" method="post" action="{{ route('portal.password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="card__head">
            <h1 class="card__title">Set a new password</h1>
            <p class="card__lead">You will be signed out on all devices.</p>
        </div>

        <x-backend::input name="email" label="Email" type="email" autocomplete="username" :value="$email" required />
        <x-backend::password label="New password" hint="At least 12 characters." required />
        <x-backend::password name="password_confirmation" label="Repeat new password" required />

        <x-backend::button>Save new password</x-backend::button>
    </form>
</x-backend::layouts.auth>
