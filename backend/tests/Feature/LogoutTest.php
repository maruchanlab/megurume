<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_clears_session_and_blocks_protected_pages(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->post('/login', [
            'employee_id' => $user->employee_id,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->followingRedirects()->get(route('home'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('aria-label="メグルメのホーム"', false)
            ->assertSee('マイページ')
            ->assertSee('領収書提出一覧')
            ->assertDontSee('ユーザー一覧')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('店舗一覧')
            ->assertDontSee($user->password, false);

        $session = app('session')->driver();
        $oldSessionId = $session->getId();
        $oldToken = $session->token();

        $this->withSession(['logout_probe' => 'remove-this'])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('logout_probe');

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, $session->getId());
        $this->assertNotSame($oldToken, $session->token());
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('initial-setup'))->assertRedirect(route('login'));

        $this->post('/login', [
            'employee_id' => $user->employee_id,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_log_out(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_initial_setup_completed' => true,
        ]);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('管理者ホーム')
            ->assertSee('店舗一覧')
            ->assertSee('ユーザー一覧')
            ->assertSee('領収書提出一覧')
            ->assertDontSee('マイページ')
            ->assertSee('ログアウト');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_incomplete_employee_can_log_out_from_initial_setup(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->actingAs($user)->get(route('home'))
            ->assertRedirect(route('initial-setup'));

        $this->get(route('initial-setup'))
            ->assertOk()
            ->assertSee('ログアウト')
            ->assertDontSee('マイページ')
            ->assertDontSee('領収書提出一覧')
            ->assertDontSee($user->password, false);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_get_request_does_not_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/logout')->assertStatus(405);

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_opening_login_returns_to_home_or_initial_setup(): void
    {
        foreach ([true, false] as $completed) {
            $user = User::factory()->create(['is_initial_setup_completed' => $completed]);
            $this->actingAs($user)->followingRedirects()->get(route('login'))
                ->assertViewIs($completed ? 'restaurants.index' : 'auth.initial-setup');
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_requires_a_valid_csrf_token(): void
    {
        // Laravelがテスト中に省略するCSRFチェックを、このケースでは有効にする。
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app['encrypter']) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['_token' => 'valid-logout-token'])
            ->post(route('logout'), ['_token' => 'incorrect-token'])
            ->assertStatus(419);

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'), ['_token' => 'valid-logout-token'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
