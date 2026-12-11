<?php

namespace Tests\Feature;

use App\Models\User;
use App\Rules\NewPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InitialSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_complete_initial_setup_and_log_in_with_new_password(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);
        $original = $user->only(['employee_id', 'full_name', 'email', 'role']);

        $this->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => 'password',
        ])->assertRedirect(route('initial-setup'));

        $this->get(route('initial-setup'))
            ->assertOk()
            ->assertViewIs('auth.initial-setup')
            ->assertSee('name="password_confirmation"', false);

        $this->put(route('initial-setup.update'), [
            'full_name_kana' => 'サトウタロウ',
            'phone_number' => '090-0000-0000',
            'username' => 'sataro',
            'password' => 'New-password-1!',
            'password_confirmation' => 'New-password-1!',
            'employee_id' => 'CHANGED-ID',
            'full_name' => '変更してはいけない氏名',
            'email' => 'changed@example.com',
            'role' => 'admin',
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $savedUser = $user->fresh();
        $this->assertTrue($savedUser->is_initial_setup_completed);
        $this->assertSame('サトウタロウ', $savedUser->full_name_kana);
        $this->assertSame('090-0000-0000', $savedUser->phone_number);
        $this->assertSame('sataro', $savedUser->username);
        $this->assertSame($original, $savedUser->only(array_keys($original)));
        $this->assertTrue(Hash::check('New-password-1!', $savedUser->password));
        $this->assertFalse(Hash::check('password', $savedUser->password));

        $this->followingRedirects()->get(route('home'))->assertOk()->assertSee('店舗一覧');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'employee_id' => $savedUser->employee_id,
            'password' => 'New-password-1!',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($savedUser);
    }

    public function test_invalid_input_returns_errors_without_completing_registration(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);
        $originalPassword = $user->password;

        $this->actingAs($user)->from(route('initial-setup'))
            ->put(route('initial-setup.update'), [
                'username' => 'sataro',
                'password' => 'New-password-1!',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('initial-setup'))
            ->assertSessionHasErrors(['full_name_kana', 'phone_number', 'password'])
            ->assertSessionHasInput('username', 'sataro')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertFalse($user->fresh()->is_initial_setup_completed);
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_initial_setup_rejects_a_weak_password_even_if_confirmation_matches(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);
        $originalPassword = $user->password;

        $this->actingAs($user)->put(route('initial-setup.update'), [
            'full_name_kana' => 'ヤマダタロウ',
            'phone_number' => '090-0000-0000',
            'username' => 'sample-user',
            'password' => '1234',
            'password_confirmation' => '1234',
        ])->assertSessionHasErrors(['password' => NewPassword::GUIDANCE]);

        $this->assertFalse($user->fresh()->is_initial_setup_completed);
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_completed_employee_and_admin_cannot_submit_initial_setup(): void
    {
        foreach (['employee', 'admin'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'is_initial_setup_completed' => true,
            ]);

            $this->actingAs($user)->get(route('initial-setup'))
                ->assertRedirect(route('home'));
            $this->put(route('initial-setup.update'), [])->assertForbidden();
        }
    }

    public function test_guest_cannot_submit_initial_setup(): void
    {
        $this->put(route('initial-setup.update'), [])->assertRedirect(route('login'));
    }
}
