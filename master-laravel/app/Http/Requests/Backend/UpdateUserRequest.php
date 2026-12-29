<?php

namespace App\Http\Requests\Backend;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends StoreUserRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        $rules = [
            ...parent::rules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
        ];

        // Nobody can lock themselves out, so at least one Super Admin always stays active.
        if ($user->is($this->user())) {
            $rules['role'] = ['required', Rule::in([$user->roleName()])];
            $rules['is_active'] = ['required', 'accepted'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->route('user')->is($this->user()) ? [
            'role.in' => 'You cannot change your own role.',
            'is_active.accepted' => 'You cannot deactivate your own account.',
        ] : [];
    }
}
