<?php

namespace Tests\Feature\Portal;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_reset_once_with_the_emailed_link(): void
    {
        Notification::fake();
        config(['app.url' => 'https://portal.example.com']);
        $user = User::factory()->portal()->create();

        $this->post('/portal/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        $url = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user, &$url): bool {
            $url = $mail->toMail($user)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('https://portal.example.com/portal/reset-password/', $url);

        $path = parse_url($url, PHP_URL_PATH);
        $this->get($path.'?'.parse_url($url, PHP_URL_QUERY))->assertOk()->assertSee($user->email);

        $data = [
            'token' => basename($path),
            'email' => $user->email,
            'password' => 'a new long password',
            'password_confirmation' => 'a new long password',
        ];
        $this->post('/portal/reset-password', ['password_confirmation' => 'different'] + $data)->assertSessionHasErrors('password');
        $this->post('/portal/reset-password', $data)->assertRedirect('/portal/login');
        $this->assertTrue(Hash::check('a new long password', $user->fresh()->password));

        $this->post('/portal/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_reset_request_does_not_reveal_accounts(): void
    {
        Notification::fake();
        $inactive = User::factory()->portal()->inactive()->create();

        $messages = [];
        foreach ([$inactive->email, 'nobody@example.com', User::factory()->portal()->create()->email] as $email) {
            $messages[] = $this->post('/portal/forgot-password', ['email' => $email])->assertSessionHasNoErrors()->getSession()->get('status');
        }

        $this->assertCount(1, array_unique($messages));
        Notification::assertNotSentTo($inactive, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_user_changes_own_password_and_other_devices_are_signed_out(): void
    {
        $user = User::factory()->portal()->create();
        $this->post('/portal/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/portal/profile')->assertOk()->assertSee($user->email);

        $new = ['password' => 'a new long password', 'password_confirmation' => 'a new long password'];
        $this->put('/portal/profile/password', ['current_password' => 'wrong'] + $new)->assertSessionHasErrors('current_password');
        $this->put('/portal/profile/password', ['current_password' => 'password'] + $new)->assertRedirect('/portal/profile');
        $this->assertTrue(Hash::check('a new long password', $user->fresh()->password));

        // This device stays signed in.
        Auth::forgetGuards();
        $this->get('/portal/profile')->assertOk();

        // To this session, a change made elsewhere is what another device sees.
        $user->fresh()->update(['password' => 'changed on another device']);
        Auth::forgetGuards();
        $this->get('/portal/profile')->assertRedirect('/portal/login');
    }

    public function test_profile_cannot_change_email_role_or_status(): void
    {
        $user = User::factory()->portal()->create(['email' => 'dana@example.com']);

        $this->actingAs($user)->put('/portal/profile', [
            'name' => 'Dana Reyes', 'email' => 'other@example.com', 'role' => 'Super Admin', 'is_active' => 0,
        ])->assertRedirect('/portal/profile');

        $user = $user->fresh();
        $this->assertSame(['Dana Reyes', 'dana@example.com', 'Staff', true], [$user->name, $user->email, $user->roleName(), $user->is_active]);
    }
}
