<?php

namespace Tests\Feature\Portal;

use App\Enums\LoginResult;
use App\Enums\PortalRole;
use App\Http\Middleware\EnsurePortalAccess;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([PortalRole::SuperAdmin])]
    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_each_role_can_sign_in_and_out(PortalRole $role): void
    {
        $user = User::factory()->portal($role)->create(['email' => 'dana@example.com']);

        $this->get('/portal')->assertRedirect('/portal/login');
        $this->post('/portal/login', ['email' => ' Dana@Example.com ', 'password' => 'password'])->assertRedirect('/portal');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseCount('login_logs', 1);
        $this->assertDatabaseHas('login_logs', ['user_id' => $user->id, 'result' => 'success', 'ip_address' => '127.0.0.1']);

        $this->get('/portal')->assertOk();
        $this->post('/portal/logout')->assertRedirect('/portal/login');
        $this->assertGuest();
    }

    public function test_wrong_details_are_refused_and_logged_without_the_password(): void
    {
        $user = User::factory()->portal()->create();

        $this->post('/portal/login', ['email' => $user->email, 'password' => 'my-secret-guess'])->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->post('/portal/login', ['email' => 'nobody@example.com', 'password' => 'my-secret-guess'])->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
        $this->assertSame([$user->id, null], LoginLog::orderBy('id')->pluck('user_id')->all());
        $this->assertSame([LoginResult::Failed, LoginResult::Failed], LoginLog::pluck('result')->all());
        $this->assertStringNotContainsString('my-secret-guess', LoginLog::all()->toJson());
    }

    public function test_inactive_users_and_users_without_a_role_cannot_sign_in(): void
    {
        $inactive = User::factory()->portal()->inactive()->create();
        $noRole = User::factory()->create();

        foreach ([$inactive, $noRole] as $user) {
            $this->post('/portal/login', ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasErrors(['email' => EnsurePortalAccess::MESSAGE]);
            $this->assertGuest();
            $this->assertDatabaseHas('login_logs', ['user_id' => $user->id, 'result' => 'blocked']);
        }

        // A guesser with a wrong password must not learn that the account exists.
        $this->post('/portal/login', ['email' => $inactive->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_deactivation_ends_an_open_session(): void
    {
        $user = User::factory()->portal()->create();
        $this->post('/portal/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/portal')->assertOk();

        $user->update(['is_active' => false]);
        Auth::forgetGuards();

        $this->get('/portal')->assertRedirect('/portal/login');
        $this->assertGuest();
    }

    public function test_attempts_are_limited_per_account(): void
    {
        $user = User::factory()->portal()->create();

        foreach (range(1, 5) as $_) {
            $this->post('/portal/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/portal/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/portal/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/portal');
    }

    public function test_attempts_are_limited_per_address_across_accounts(): void
    {
        foreach (range(1, 20) as $number) {
            $this->post('/portal/login', ['email' => "guess{$number}@example.com", 'password' => 'wrong']);
        }

        $user = User::factory()->portal()->create();
        $this->post('/portal/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
