<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}