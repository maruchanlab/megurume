<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);
    }

    private function employee(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'employee', 'is_initial_setup_completed' => true] + $attributes);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_employee_is_sent_to_home(): void
    {
        $this->actingAs($this->employee())->get(route('admin.users.index'))->assertRedirect(route('home'));
    }

    public function test_admin_can_open_the_list_from_the_header(): void
    {
        $this->actingAs($this->admin())->get(route('home'))
            ->assertOk()->assertSee('href="'.route('admin.users.index').'"', false);

        $this->get(route('admin.users.index'))
            ->assertOk()->assertSee('ユーザー一覧')->assertSee('氏名または社員IDを入力');
    }

    public function test_index_shows_name_and_employee_id_ten_per_page(): void
    {
        foreach (range(1, 12) as $number) {
            $this->employee([
                'employee_id' => sprintf('S%04d', $number),
                'full_name' => "社員{$number}",
                'full_name_kana' => sprintf('しゃいん%02d', $number),
            ]);
        }

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()->assertSee('社員1')->assertSeeInOrder(['S0001', 'S0002', 'S0010'])
            ->assertDontSee('S0011')->assertDontSee('S0012');

        $this->actingAs($admin)->get(route('admin.users.index', ['page' => 2]))
            ->assertOk()->assertSee('S0011')->assertSee('S0012')->assertDontSee('S0010');
    }

    public function test_index_sorts_by_kana_and_employee_id(): void
    {
        $this->employee(['employee_id' => 'S0003', 'full_name' => '青木', 'full_name_kana' => 'あおき']);
        $this->employee(['employee_id' => 'S0001', 'full_name' => '上田', 'full_name_kana' => 'うえだ']);
        $this->employee(['employee_id' => 'S0002', 'full_name' => '伊藤', 'full_name_kana' => 'いとう']);
        // ふりがな未登録のユーザーは、どちらの五十音順でも最後に表示する
        $this->employee(['employee_id' => 'S0004', 'full_name' => '未登録', 'full_name_kana' => null]);

        $admin = $this->admin();

        // 並び替えを指定しないときは五十音順
        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()->assertSeeInOrder(['青木', '伊藤', '上田', '未登録']);
        $this->actingAs($admin)->get(route('admin.users.index', ['sort' => 'kana_desc']))
            ->assertOk()->assertSeeInOrder(['上田', '伊藤', '青木', '未登録']);
        $this->actingAs($admin)->get(route('admin.users.index', ['sort' => 'employee_id_asc']))
            ->assertOk()->assertSeeInOrder(['S0001', 'S0002', 'S0003', 'S0004']);
        $this->actingAs($admin)->get(route('admin.users.index', ['sort' => 'employee_id_desc']))
            ->assertOk()->assertSeeInOrder(['S0004', 'S0003', 'S0002', 'S0001']);
    }

    public function test_index_filters_by_name_or_employee_id(): void
    {
        $this->employee(['employee_id' => 'S0001', 'full_name' => '山田 太郎']);
        $this->employee(['employee_id' => 'S0002', 'full_name' => '佐藤 花子']);
        $this->employee(['employee_id' => 'K0100', 'full_name' => '鈴木 一郎']);

        $admin = $this->admin();

        // 氏名の一部で絞り込める
        $this->actingAs($admin)->get(route('admin.users.index', ['keyword' => '山田']))
            ->assertOk()->assertSee('山田 太郎')->assertDontSee('佐藤 花子')->assertDontSee('鈴木 一郎');

        // 社員IDの一部で絞り込める
        $this->actingAs($admin)->get(route('admin.users.index', ['keyword' => 'K01']))
            ->assertOk()->assertSee('鈴木 一郎')->assertDontSee('山田 太郎');

        // %や_は検索文字として扱い、全件一致にしない
        $this->actingAs($admin)->get(route('admin.users.index', ['keyword' => '%']))
            ->assertOk()->assertSee('該当するユーザーはいません。')->assertDontSee('山田 太郎');
        $this->actingAs($admin)->get(route('admin.users.index', ['keyword' => 'S000_']))
            ->assertOk()->assertSee('該当するユーザーはいません。');
    }

    public function test_page_links_keep_the_filter_and_sort(): void
    {
        foreach (range(1, 11) as $number) {
            $this->employee(['employee_id' => sprintf('S%04d', $number), 'full_name' => "社員{$number}"]);
        }

        $this->actingAs($this->admin())->get(route('admin.users.index', ['keyword' => 'S', 'sort' => 'employee_id_desc']))
            ->assertOk()->assertSee('keyword=S', false)->assertSee('sort=employee_id_desc', false);
    }

    public function test_admin_and_deleted_users_are_not_listed(): void
    {
        $this->employee(['employee_id' => 'S0001', 'full_name' => '在籍 社員']);
        $this->employee(['employee_id' => 'S0002', 'full_name' => '削除 社員'])->delete();
        $admin = User::factory()->create(['role' => 'admin', 'employee_id' => 'ADMIN01', 'full_name' => '管理 太郎']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()->assertSee('在籍 社員')->assertDontSee('削除 社員')->assertDontSee('ADMIN01');
    }

    public function test_employee_before_initial_setup_is_listed(): void
    {
        $this->employee(['employee_id' => 'S0001', 'full_name' => '新人 社員', 'is_initial_setup_completed' => false]);

        $this->actingAs($this->admin())->get(route('admin.users.index'))
            ->assertOk()->assertSee('新人 社員');
    }

    public function test_index_shows_a_message_when_there_is_no_user(): void
    {
        $this->actingAs($this->admin())->get(route('admin.users.index'))
            ->assertOk()->assertSee('該当するユーザーはいません。');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.users.index', ['sort' => 'unknown']))
            ->assertRedirect(route('admin.users.index'))->assertSessionHasErrors('sort');
        $this->actingAs($admin)->get(route('admin.users.index', ['keyword' => str_repeat('あ', 101)]))
            ->assertRedirect(route('admin.users.index'))->assertSessionHasErrors('keyword');
    }

    // ---- 登録 ----

    /** @return list<Email> */
    private function sentMails(): array
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()
            ->map(fn ($message) => $message->getOriginalMessage())->values()->all();
    }

    private function newUserInput(array $overrides = []): array
    {
        return $overrides + ['full_name' => '新規 太郎', 'employee_id' => 'N0001', 'email' => 'new@example.com'];
    }

    public function test_admin_registers_an_employee_and_the_initial_password_is_mailed(): void
    {
        $this->actingAs($this->admin())->post(route('admin.users.store'), $this->newUserInput())
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'ユーザーを登録し、初期パスワードをメールで送信しました。');

        $user = User::where('employee_id', 'N0001')->sole();
        $this->assertSame('新規 太郎', $user->full_name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('employee', $user->role);
        $this->assertFalse($user->is_initial_setup_completed);
        $this->assertSame(0, $user->failed_login_attempts);

        $mails = $this->sentMails();
        $this->assertCount(1, $mails);
        $this->assertSame('new@example.com', $mails[0]->getTo()[0]->getAddress());
        $this->assertSame('メグルメのアカウント登録のお知らせ', $mails[0]->getSubject());

        // メールの初期パスワードで、そのままログインして初回登録へ進める
        $html = $mails[0]->getHtmlBody();
        $this->assertStringContainsString('N0001', $html);
        $this->assertSame(1, preg_match('/data-initial-password>([^<]+)</', $html, $matches));
        $initialPassword = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        $this->assertMatchesRegularExpression('/^(?=.*[A-Za-z])(?=.*[0-9])(?=.*[[:punct:]]).{12}$/', $initialPassword);
        $this->assertTrue(Hash::check($initialPassword, $user->password));

        auth()->logout();
        $this->post(route('login.store'), ['employee_id' => 'N0001', 'password' => $initialPassword])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertRedirect(route('initial-setup'));
    }

    public function test_registration_mail_escapes_the_entered_name(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->newUserInput(['full_name' => '<b>太字</b>']));

        $html = $this->sentMails()[0]->getHtmlBody();
        $this->assertStringNotContainsString('<b>太字</b>', $html);
        $this->assertStringContainsString('&lt;b&gt;太字&lt;/b&gt;', $html);
    }

    public function test_registration_validates_input_and_reopens_the_popup(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), ['full_name' => '', 'employee_id' => '', 'email' => 'not-mail'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrorsIn('createUser', ['full_name', 'employee_id', 'email']);

        $this->assertSame(1, User::count());
        $this->assertCount(0, $this->sentMails());

        // 入力エラーで戻ったときは、登録ポップアップを開いた状態で表示する
        $response = $this->get(route('admin.users.index'))->assertSee('氏名を入力してください。');
        $this->assertMatchesRegularExpression('/<dialog id="user-create"[^>]*data-reopen/', $response->getContent());
    }

    public function test_registration_rejects_duplicate_employee_id_and_email_including_deleted_users(): void
    {
        $this->employee(['employee_id' => 'N0001']);
        $this->employee(['employee_id' => 'D0001', 'email' => 'deleted@example.com'])->delete();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), $this->newUserInput())
            ->assertSessionHasErrorsIn('createUser', ['employee_id' => 'この社員IDは既に使用されています。']);
        $this->actingAs($admin)->post(route('admin.users.store'), $this->newUserInput(['employee_id' => 'D0001']))
            ->assertSessionHasErrorsIn('createUser', 'employee_id');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->newUserInput(['employee_id' => 'N0002', 'email' => 'deleted@example.com']))
            ->assertSessionHasErrorsIn('createUser', ['email' => 'このメールアドレスは既に使用されています。']);

        $this->assertCount(0, $this->sentMails());
    }

    public function test_registration_is_cancelled_when_the_mail_cannot_be_sent(): void
    {
        Event::listen(MessageSending::class, fn (): bool => false);

        $this->actingAs($this->admin())->post(route('admin.users.store'), $this->newUserInput())
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrorsIn('createUser', 'email')
            ->assertSessionHasInput('employee_id', 'N0001');

        $this->assertNull(User::where('employee_id', 'N0001')->first());
    }

    public function test_registration_refuses_a_mailer_that_writes_the_password_to_the_log(): void
    {
        config(['mail.default' => 'log']);

        $this->actingAs($this->admin())->post(route('admin.users.store'), $this->newUserInput())
            ->assertSessionHasErrorsIn('createUser', 'email');

        $this->assertNull(User::where('employee_id', 'N0001')->first());
    }

    public function test_employee_cannot_register_view_or_edit_users(): void
    {
        $target = $this->employee();
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('admin.users.store'), $this->newUserInput())->assertRedirect(route('home'));
        $this->actingAs($employee)->get(route('admin.users.show', $target))->assertRedirect(route('home'));
        $this->actingAs($employee)->patch(route('admin.users.update', $target), ['full_name' => '変更'])->assertRedirect(route('home'));

        $this->assertNull(User::where('employee_id', 'N0001')->first());
        $this->assertNotSame('変更', $target->fresh()->full_name);
        $this->assertCount(0, $this->sentMails());
    }

    // ---- 参照 ----

    public function test_admin_can_open_the_user_page_from_the_list(): void
    {
        $user = $this->employee([
            'employee_id' => 'S0001', 'full_name' => '山田 太郎', 'full_name_kana' => 'ヤマダ タロウ',
            'phone_number' => '090-0000-0000', 'email' => 'yamada@example.com',
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertSee('href="'.route('admin.users.show', $user).'"', false);

        $this->actingAs($admin)->get(route('admin.users.show', $user))
            ->assertOk()->assertSee('山田 太郎')->assertSee('ヤマダ タロウ')->assertSee('S0001')
            ->assertSee('090-0000-0000')->assertSee('yamada@example.com')
            ->assertDontSee('name="employee_id"', false);
    }

    public function test_popups_are_closed_when_there_is_no_error(): void
    {
        $user = $this->employee();
        $admin = $this->admin();

        $this->assertDoesNotMatchRegularExpression('/<dialog[^>]*data-reopen/',
            $this->actingAs($admin)->get(route('admin.users.index'))->getContent());
        $this->assertDoesNotMatchRegularExpression('/<dialog[^>]*data-reopen/',
            $this->actingAs($admin)->get(route('admin.users.show', $user))->getContent());
    }

    public function test_show_marks_empty_items_as_unregistered(): void
    {
        $user = $this->employee(['full_name_kana' => null, 'phone_number' => null, 'is_initial_setup_completed' => false]);

        $this->actingAs($this->admin())->get(route('admin.users.show', $user))->assertOk()->assertSee('未登録');
    }

    public function test_admin_can_view_but_cannot_edit_a_deleted_employee(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $deleted = $this->employee();
        $deleted->delete();

        $this->actingAs($admin)->get(route('admin.users.show', $otherAdmin))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.users.index', ['deleted' => 1]))
            ->assertOk()->assertSee($deleted->employee_id);
        $this->actingAs($admin)->get(route('admin.users.show', $deleted))
            ->assertOk()->assertSee('削除済みのユーザーです。')
            ->assertDontSee('id="open-user-edit"', false)->assertDontSee('パスワードリセット');
        $this->actingAs($admin)->patch(route('admin.users.update', $otherAdmin), $this->updateInput())->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.users.update', $deleted), $this->updateInput())->assertNotFound();
        $this->actingAs($admin)->get('/admin/users/abc')->assertNotFound();
    }

    // ---- 編集 ----

    private function updateInput(array $overrides = []): array
    {
        return $overrides + [
            'full_name' => '変更 花子',
            'full_name_kana' => 'ヘンコウ ハナコ',
            'phone_number' => '080-1111-2222',
            'email' => 'changed@example.com',
        ];
    }

    public function test_admin_updates_user_information(): void
    {
        $user = $this->employee(['employee_id' => 'S0001', 'email' => 'before@example.com']);
        $password = $user->password;

        $this->actingAs($this->admin())->patch(route('admin.users.update', $user), $this->updateInput() + [
            'employee_id' => 'S9000', 'role' => 'admin', 'password' => 'x',
        ])
            ->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHas('status', 'ユーザー情報を更新しました。');

        $user->refresh();
        $this->assertSame('変更 花子', $user->full_name);
        $this->assertSame('ヘンコウ ハナコ', $user->full_name_kana);
        $this->assertSame('S0001', $user->employee_id);
        $this->assertSame('080-1111-2222', $user->phone_number);
        $this->assertSame('changed@example.com', $user->email);
        // 入力に含めても、社員ID・権限・パスワードは変わらない
        $this->assertSame('employee', $user->role);
        $this->assertSame($password, $user->password);
    }

    public function test_phone_number_can_be_cleared_and_same_values_can_be_kept(): void
    {
        $user = $this->employee(['employee_id' => 'S0001', 'email' => 'same@example.com', 'phone_number' => '090-0000-0000']);

        $this->actingAs($this->admin())->patch(route('admin.users.update', $user), $this->updateInput([
            'email' => 'same@example.com', 'phone_number' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->phone_number);
    }

    public function test_update_validates_input_and_reopens_the_popup(): void
    {
        $user = $this->employee(['full_name' => '元の 名前']);
        $this->employee(['employee_id' => 'TAKEN', 'email' => 'taken@example.com']);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.users.update', $user), [
            'full_name' => '', 'full_name_kana' => '', 'email' => 'bad', 'phone_number' => str_repeat('1', 21),
        ])->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHasErrorsIn('updateUser', ['full_name', 'full_name_kana', 'email', 'phone_number']);

        $this->actingAs($admin)->patch(route('admin.users.update', $user), $this->updateInput(['email' => 'taken@example.com']))
            ->assertSessionHasErrorsIn('updateUser', [
                'email' => 'このメールアドレスは既に使用されています。',
            ]);

        $this->assertSame('元の 名前', $user->fresh()->full_name);
        $response = $this->get(route('admin.users.show', $user));
        $this->assertMatchesRegularExpression('/<dialog id="user-edit"[^>]*data-reopen/', $response->getContent());
    }

    public function test_changing_the_email_expires_the_old_reset_link(): void
    {
        $user = $this->employee(['email' => 'before@example.com']);
        Password::broker()->createToken($user);
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', 'before@example.com')->count());

        $this->actingAs($this->admin())->patch(route('admin.users.update', $user), $this->updateInput());

        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'before@example.com')->count());
    }

    // ---- 削除 ----

    public function test_admin_deletes_an_employee_and_keeps_their_records(): void
    {
        $user = $this->employee(['employee_id' => 'S0001', 'full_name' => '削除 太郎']);
        $restaurant = Restaurant::factory()->create(['created_by' => $user->id]);
        $review = Review::factory()->create(['user_id' => $user->id, 'restaurant_id' => $restaurant->id]);
        $receipt = Receipt::factory()->create(['user_id' => $user->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', '削除 太郎さんを削除しました。');

        // 論理削除なので、行は残り、一覧からは消える
        $this->assertSoftDeleted($user);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertDontSee('S0001');

        // 登録済みの店舗情報・口コミ・領収書は削除しない
        $this->assertNotSoftDeleted($restaurant);
        $this->assertNotSoftDeleted($review);
        $this->assertModelExists($receipt);
    }

    public function test_list_and_show_pages_have_delete_and_reset_popups(): void
    {
        $user = $this->employee(['full_name' => '山田 太郎']);
        $admin = $this->admin();

        foreach ([route('admin.users.index'), route('admin.users.show', $user)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()
                ->assertSee('data-action="'.route('admin.users.destroy', $user).'"', false)
                ->assertSee('data-action="'.route('admin.users.password-reset.store', $user).'"', false)
                ->assertSee('data-name="山田 太郎"', false)
                ->assertSee('id="user-delete"', false)
                ->assertSee('id="user-password-reset"', false)
                ->assertDontSee('準備中');
        }
    }

    public function test_deleting_expires_the_reset_link(): void
    {
        $user = $this->employee(['email' => 'target@example.com']);
        Password::broker()->createToken($user);

        $this->actingAs($this->admin())->delete(route('admin.users.destroy', $user));

        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'target@example.com')->count());
    }

    public function test_deleted_employee_is_logged_out_on_the_next_request(): void
    {
        $user = $this->employee(['employee_id' => 'S0001', 'password' => Hash::make('secret-pass')]);
        $this->post(route('login.store'), ['employee_id' => 'S0001', 'password' => 'secret-pass']);
        $this->assertAuthenticatedAs($user);

        // 管理者が削除する（本人のセッションはそのまま残っている状態）
        $user->delete();
        Auth::forgetGuards();

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_and_deleted_users_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $deleted = $this->employee();
        $deleted->delete();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $otherAdmin))->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $deleted))->assertNotFound();

        $this->assertNotSoftDeleted($otherAdmin);
        $this->assertNotSoftDeleted($admin);
    }

    // ---- パスワード再設定メール ----

    public function test_admin_sends_a_password_reset_mail_from_the_show_page(): void
    {
        $user = $this->employee(['full_name' => '山田 太郎', 'email' => 'yamada@example.com']);
        $showUrl = route('admin.users.show', $user);

        $this->actingAs($this->admin())->from($showUrl)->post(route('admin.users.password-reset.store', $user))
            ->assertRedirect($showUrl)
            ->assertSessionHas('status', '山田 太郎さんにパスワード再設定メールを送信しました。');

        $mails = $this->sentMails();
        $this->assertCount(1, $mails);
        $this->assertSame('yamada@example.com', $mails[0]->getTo()[0]->getAddress());
        $this->assertSame('メグルメのパスワード再設定', $mails[0]->getSubject());
        $this->assertStringContainsString(url('/reset-password/'), $mails[0]->getHtmlBody());
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', 'yamada@example.com')->count());
    }

    public function test_reset_mail_from_the_list_returns_to_the_same_list(): void
    {
        $user = $this->employee();
        $listUrl = route('admin.users.index', ['keyword' => $user->employee_id, 'sort' => 'employee_id_desc']);

        $this->actingAs($this->admin())->from($listUrl)->post(route('admin.users.password-reset.store', $user))
            ->assertRedirect($listUrl)->assertSessionHas('status');
    }

    public function test_reset_mail_cannot_be_sent_again_right_away(): void
    {
        $user = $this->employee();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.password-reset.store', $user))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.users.password-reset.store', $user))
            ->assertSessionHasErrors('password_reset');

        $this->assertCount(1, $this->sentMails());
    }

    public function test_reset_mail_failure_is_shown_and_leaves_no_link(): void
    {
        config(['mail.default' => 'log']);
        $user = $this->employee(['email' => 'target@example.com']);

        $this->actingAs($this->admin())->post(route('admin.users.password-reset.store', $user))
            ->assertSessionHasErrors(['password_reset' => '再設定メールを送信できませんでした。メール設定を確認してください。']);

        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'target@example.com')->count());
    }

    public function test_reset_mail_is_only_for_existing_employees(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $deleted = $this->employee();
        $deleted->delete();

        $this->actingAs($admin)->post(route('admin.users.password-reset.store', $otherAdmin))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.users.password-reset.store', $deleted))->assertNotFound();
        $this->assertCount(0, $this->sentMails());
    }

    public function test_employee_cannot_delete_users_or_send_reset_mails(): void
    {
        $target = $this->employee();
        $employee = $this->employee();

        $this->actingAs($employee)->delete(route('admin.users.destroy', $target))->assertRedirect(route('home'));
        $this->actingAs($employee)->post(route('admin.users.password-reset.store', $target))->assertRedirect(route('home'));

        $this->assertNotSoftDeleted($target);
        $this->assertCount(0, $this->sentMails());
    }
}
