<?php

namespace Tests\Feature;

use App\Models\User;
use App\Rules\NewPassword;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_locked_employee_can_reset_once_and_log_in_with_the_new_password(): void
    {
        $employee = User::factory()->create([
            'password' => 'old-password',
            'failed_login_attempts' => 5,
            'is_initial_setup_completed' => true,
        ]);
        $this->post(route('login.store'), [
            'employee_id' => $employee->employee_id, 'password' => 'old-password',
        ])->assertSessionHasErrors('employee_id');
        $this->assertGuest();

        $link = $this->issueLink($employee);
        $token = basename($link);

        [, $rawToken] = explode('|', Crypt::decryptString(strtr($token, '-_', '+/')), 2);
        $storedToken = DB::table('password_reset_tokens')->where('email', $employee->email)->value('token');
        $this->assertTrue(Hash::check($rawToken, $storedToken));
        $this->assertStringNotContainsString($employee->email, $link);

        $this->get($link)->assertOk()->assertSee('再設定する')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post(route('password.update'), [
            'token' => $token,
            'password' => 'New-password-1!',
            'password_confirmation' => 'different',
        ])->assertRedirect(route('password.reset', ['token' => $token]))
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.token');
        $this->assertSame(5, $employee->fresh()->failed_login_attempts);

        $data = ['token' => $token, 'password' => 'New-password-1!', 'password_confirmation' => 'New-password-1!'];
        foreach (['1234' => NewPassword::GUIDANCE, str_repeat('a', 71).'1!' => 'パスワードは72バイト以内で入力してください。'] as $password => $message) {
            $this->post(route('password.update'), array_replace($data, [
                'password' => (string) $password,
                'password_confirmation' => (string) $password,
            ]))->assertSessionHasErrors(['password' => $message]);
            $this->assertTrue(Hash::check('old-password', $employee->fresh()->password));
        }
        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('パスワードを再設定しました。');
        $this->assertTrue(Hash::check('New-password-1!', $employee->fresh()->password));
        $this->assertSame(0, $employee->fresh()->failed_login_attempts);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);

        $this->get($link)->assertGone();
        $this->post(route('password.update'), $data)->assertSessionHasErrors('password_reset');

        $this->post(route('login.store'), [
            'employee_id' => $employee->employee_id, 'password' => 'New-password-1!',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_reset_link_has_no_time_limit_but_cannot_reset_a_deleted_employee(): void
    {
        $active = User::factory()->create(['failed_login_attempts' => 5]);
        $activeLink = $this->issueLink($active);
        $deleted = User::factory()->create();
        $deletedLink = $this->issueLink($deleted);
        $deleted->delete();

        $this->travel(30)->days();
        $this->artisan('auth:clear-resets')->assertSuccessful();
        $this->get($activeLink)->assertOk();
        $this->post(route('password.update'), [
            'token' => basename($activeLink),
            'password' => 'New-password-1!',
            'password_confirmation' => 'New-password-1!',
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertSame(0, $active->fresh()->failed_login_attempts);

        $this->get($deletedLink)->assertGone();
        $this->post(route('password.update'), [
            'token' => basename($deletedLink),
            'password' => 'New-password-1!',
            'password_confirmation' => 'New-password-1!',
        ])->assertSessionHasErrors('password_reset');
        $this->assertSame($deleted->password, User::withTrashed()->findOrFail($deleted->id)->password);
    }

    public function test_reissuing_a_reset_link_revokes_the_previous_link(): void
    {
        $employee = User::factory()->create();
        $previous = $this->issueLink($employee);
        $this->travel(61)->seconds();
        $current = $this->issueLink($employee);

        $this->get($previous)->assertGone();
        $this->get($current)->assertOk();
    }

    public function test_password_reset_ends_a_session_from_before_the_reset(): void
    {
        $employee = User::factory()->create(['password' => 'old-password', 'is_initial_setup_completed' => true]);
        $this->post(route('login.store'), ['employee_id' => $employee->employee_id, 'password' => 'old-password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employee);

        $link = $this->issueLink($employee);
        $this->assertTrue(app(PasswordResetService::class)->reset(basename($link), 'New-password-1!'));

        // 次のリクエストで、セッションから現在のユーザーを読み込み直す。
        Auth::forgetGuards();
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cancelled_delivery_discards_the_token_after_the_issuance_transaction_ends(): void
    {
        config(['mail.default' => 'array']);
        $employee = User::factory()->create();
        $transactionLevel = DB::transactionLevel();
        Event::listen(MessageSending::class, function () use ($transactionLevel): bool {
            $this->assertSame($transactionLevel, DB::transactionLevel());

            return false;
        });

        try {
            app(PasswordResetService::class)->sendLink($employee);
            $this->fail('再設定メールの取り消しが成功扱いになりました。');
        } catch (RuntimeException $exception) {
            $this->assertSame('メール送信が取り消されました。', $exception->getMessage());
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);
    }

    public function test_failed_delivery_does_not_discard_a_later_token(): void
    {
        config(['mail.default' => 'array']);
        $employee = User::factory()->create();
        $laterToken = null;
        Event::listen(MessageSending::class, function () use ($employee, &$laterToken): bool {
            $laterToken = Password::broker()->createToken($employee);

            return false;
        });

        try {
            app(PasswordResetService::class)->sendLink($employee);
            $this->fail('再設定メールの取り消しが成功扱いになりました。');
        } catch (RuntimeException $exception) {
            $this->assertSame('メール送信が取り消されました。', $exception->getMessage());
        }

        $this->assertNotNull($laterToken);
        $this->assertTrue(Password::broker()->tokenExists($employee, $laterToken));
    }

    private function issueLink(User $employee): string
    {
        config(['mail.default' => 'array', 'app.url' => 'https://megurume.example']);

        $this->assertSame(Password::RESET_LINK_SENT, app(PasswordResetService::class)->sendLink($employee));
        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($employee->email, $email->getTo()[0]->getAddress());
        $link = trim(last(explode("\n", $email->getTextBody())));
        $this->assertStringStartsWith('https://megurume.example/reset-password/', $link);
        $this->assertStringContainsString('href="'.$link.'"', $email->getHtmlBody());
        $this->assertStringContainsString('パスワードを再設定する', $email->getHtmlBody());
        $this->assertStringContainsString('このメールに心当たりがない場合', $email->getHtmlBody());

        return $link;
    }
}
