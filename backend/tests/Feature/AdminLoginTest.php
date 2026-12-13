<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in_after_five_wrong_passwords(): void
    {
        $admin = User::factory()->create([
            'employee_id' => 'admin',
            'role' => 'admin',
            'password' => 'Admin-test-123!',
            'failed_login_attempts' => 0,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'employee_id' => $admin->employee_id,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('employee_id');
            $this->assertGuest();
        }

        $this->assertSame(0, $admin->fresh()->failed_login_attempts);
        $admin->update(['failed_login_attempts' => 5]);

        $this->post(route('login.store'), [
            'employee_id' => $admin->employee_id,
            'password' => 'Admin-test-123!',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($admin);
        $this->assertSame(0, $admin->fresh()->failed_login_attempts);
    }
}
