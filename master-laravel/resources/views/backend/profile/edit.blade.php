<x-backend::layouts.app title="My profile">
    <x-backend::page-head title="My profile">{{ $user->roleName() }}</x-backend::page-head>

    <section class="card" aria-labelledby="details-title">
        <h2 class="card__title" id="details-title">Details</h2>
        <form class="form" method="post" action="{{ route('portal.profile.update') }}" novalidate>
            @csrf
            @method('put')
            <div class="form__grid">
                <x-backend::input name="name" label="Name" :value="$user->name" autocomplete="name" required />
                <x-backend::input name="current_email" label="Email" type="email" :value="$user->email" hint="Ask an administrator to change your email." disabled />
            </div>
            <div class="form__actions"><x-backend::button>Save details</x-backend::button></div>
        </form>
    </section>

    <section class="card" aria-labelledby="password-title">
        <h2 class="card__title" id="password-title">Change password</h2>
        <form class="form" method="post" action="{{ route('portal.profile.password') }}" novalidate>
            @csrf
            @method('put')
            <div class="form__grid">
                <x-backend::password name="current_password" label="Current password" autocomplete="current-password" required />
                <x-backend::password label="New password" hint="At least 12 characters. Other devices are signed out." required />
                <x-backend::password name="password_confirmation" label="Repeat new password" required />
            </div>
            <div class="form__actions"><x-backend::button>Change password</x-backend::button></div>
        </form>
    </section>
</x-backend::layouts.app>
