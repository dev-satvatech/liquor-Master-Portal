@csrf
<div class="form__grid">
    <x-backend::input name="name" label="Name" :value="$user?->name" autocomplete="off" required />
    <x-backend::input name="email" label="Email" type="email" :value="$user?->email" hint="Used to sign in." autocomplete="off" required />
    @if ($isSelf)
        <input type="hidden" name="role" value="{{ $user->roleName() }}">
        <input type="hidden" name="is_active" value="1">
        <x-backend::input name="own_role" label="Role" :value="$user->roleName()" hint="You cannot change your own role or deactivate yourself." disabled />
    @else
        <x-backend::select name="role" label="Role" placeholder="Choose a role" :options="$roles" :value="$user?->roleName()" required />
    @endif
</div>
<div class="form__grid">
    <x-backend::password :label="$user ? 'New password' : 'Password'" :hint="$user ? 'Leave empty to keep the current password.' : 'At least 12 characters. The user can change it after signing in.'" :required="! $user" />
    <x-backend::password name="password_confirmation" label="Repeat password" :required="! $user" />
</div>
@unless ($isSelf)
    <input type="hidden" name="is_active" value="0">
    <x-backend::checkbox name="is_active" label="Active. Inactive users cannot sign in and are signed out." :checked="$user?->is_active ?? true" />
@endunless
<div class="form__actions">
    <x-backend::button variant="secondary" :href="route('portal.users.index')">Cancel</x-backend::button>
    <x-backend::button>{{ $user ? 'Save changes' : 'Add user' }}</x-backend::button>
</div>
