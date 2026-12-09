<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\ReceiptImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function employee(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'employee', 'is_initial_setup_completed' => true] + $attributes);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $receipt = Receipt::factory()->create();

        $this->get(route('admin.receipts.index'))->assertRedirect(route('login'));
        $this->get(route('admin.receipts.show', $receipt))->assertRedirect(route('login'));
        $this->post(route('admin.receipts.approve', $receipt))->assertRedirect(route('login'));
    }

    public function test_employee_cannot_use_any_admin_receipt_route(): void
    {
        $receipt = Receipt::factory()->create();
        $employee = $this->employee();

        $this->actingAs($employee)->get(route('admin.receipts.index'))->assertRedirect(route('home'));
        $this->actingAs($employee)->get(route('admin.receipts.show', $receipt))->assertRedirect(route('home'));
        $this->actingAs($employee)->get(route('admin.receipts.image', $receipt))->assertRedirect(route('home'));
        $this->actingAs($employee)->patch(route('admin.receipts.payment', $receipt), ['paid_on' => '2026-11-20'])
            ->assertRedirect(route('home'));
        $this->actingAs($employee)->post(route('admin.receipts.approve', $receipt))->assertRedirect(route('home'));
        $this->actingAs($employee)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => 'x'])->assertRedirect(route('home'));

        $this->assertSame(Receipt::STATUS_PENDING, $receipt->fresh()->status);
    }

    public function test_index_lists_newest_receipt_date_first_with_ten_per_page(): void
    {
        foreach (range(1, 12) as $day) {
            Receipt::factory()->create(['receipt_date' => sprintf('2026-11-%02d', $day)]);
        }

        $response = $this->actingAs($this->admin())->get(route('admin.receipts.index'));

        $response->assertOk()->assertSeeInOrder(['2026/11/12', '2026/11/11', '2026/11/03']);
        $response->assertDontSee('2026/11/02');
        $this->actingAs($this->admin())->get(route('admin.receipts.index', ['page' => 2]))
            ->assertSee('2026/11/02')->assertSee('2026/11/01');
    }

    public function test_index_filters_by_date_range_and_status_and_keeps_filters_in_page_links(): void
    {
        $inRangePending = Receipt::factory()->create(['receipt_date' => '2026-11-10']);
        $outOfRangePending = Receipt::factory()->create(['receipt_date' => '2026-11-01']);
        $inRangeApproved = Receipt::factory()->approved()->create(['receipt_date' => '2026-11-10', 'paid_on' => '2026-11-20']);
        $laterApproved = Receipt::factory()->approved()->create(['receipt_date' => '2026-11-20', 'paid_on' => '2026-11-25']);

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.index', [
            'date_from' => '2026-11-10',
            'date_to' => '2026-11-10',
            'status' => Receipt::STATUS_PENDING,
        ]))
            ->assertOk()->assertSee('2026/11/10')
            ->assertSee(route('admin.receipts.show', $inRangePending), false)
            ->assertDontSee(route('admin.receipts.show', $outOfRangePending), false)
            ->assertDontSee(route('admin.receipts.show', $inRangeApproved), false)
            ->assertDontSee(route('admin.receipts.show', $laterApproved), false);

        // 片方だけでも絞り込める
        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => '2026-11-15']))
            ->assertOk()
            ->assertSee(route('admin.receipts.show', $laterApproved), false)
            ->assertDontSee(route('admin.receipts.show', $inRangePending), false);

        $this->actingAs($admin)->get(route('admin.receipts.index', ['status' => Receipt::STATUS_APPROVED]))
            ->assertOk()
            ->assertSee(route('admin.receipts.show', $inRangeApproved), false)
            ->assertSee(route('admin.receipts.show', $laterApproved), false)
            ->assertDontSee(route('admin.receipts.show', $inRangePending), false);
    }

    public function test_admin_records_an_actual_payment_date_for_an_approved_receipt(): void
    {
        $approved = Receipt::factory()->approved()->create(['receipt_date' => '2026-11-10']);
        $pending = Receipt::factory()->create();
        $payment = ['paid_on' => '2026-11-18'];

        $this->actingAs($this->admin())->from(route('admin.receipts.show', $approved))
            ->patch(route('admin.receipts.payment', $approved), ['paid_on' => '2026-11-31'])
            ->assertSessionHasErrors('paid_on');

        $this->patch(route('admin.receipts.payment', $approved), $payment)
            ->assertRedirect(route('admin.receipts.show', $approved))
            ->assertSessionHas('status', '支払日を保存しました。');

        $this->patch(route('admin.receipts.payment', $pending), $payment)->assertSessionHas('error');
        $this->assertSame('2026-11-18', $approved->fresh()->paid_on->toDateString());
        $this->assertNull($pending->fresh()->paid_on);
    }

    public function test_index_page_links_keep_the_filters(): void
    {
        Receipt::factory()->count(11)->create();

        $this->actingAs($this->admin())->get(route('admin.receipts.index', ['status' => Receipt::STATUS_PENDING]))
            ->assertOk()->assertSee('status=pending', false);
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => '2026-11-10', 'date_to' => '2026-11-01']))
            ->assertSessionHasErrors('date_to');
        $this->actingAs($admin)->get(route('admin.receipts.index', ['status' => 'unknown']))
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => 'abc']))
            ->assertSessionHasErrors('date_from');
    }

    public function test_index_shows_a_message_when_there_is_no_receipt(): void
    {
        $this->actingAs($this->admin())->get(route('home'))
            ->assertOk()->assertSee('href="'.route('admin.receipts.index').'"', false);

        $this->get(route('admin.receipts.index'))
            ->assertOk()->assertSee('該当する領収書はありません');
    }

    public function test_deleted_user_and_restaurant_receipts_are_still_shown_with_the_original_name(): void
    {
        $user = User::factory()->create(['full_name' => '削除 太郎']);
        $restaurant = Restaurant::factory()->create(['name' => '閉店した店']);
        $receipt = Receipt::factory()->create(['user_id' => $user->id, 'restaurant_id' => $restaurant->id]);
        $user->delete();
        $restaurant->delete();

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.index'))->assertOk()->assertSee('削除 太郎');
        $this->actingAs($admin)->get(route('admin.receipts.show', $receipt))
            ->assertOk()->assertSee('削除 太郎')->assertSee('閉店した店');
    }

    public function test_show_displays_receipt_details_and_buttons_only_for_pending(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => '確認テスト食堂']);
        $pending = Receipt::factory()->create(['restaurant_id' => $restaurant->id, 'amount' => 1200, 'receipt_date' => '2026-11-10']);
        $rejected = Receipt::factory()->rejected("金額が違います\n再提出してください")->create();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.show', $pending))
            ->assertOk()->assertSee('確認テスト食堂')->assertSee('1,200円')->assertSee('2026/11/10')
            ->assertSee('承認する')->assertSee('却下する');

        $this->actingAs($admin)->get(route('admin.receipts.show', $rejected))
            ->assertOk()->assertSee('金額が違います')->assertDontSee('承認する');
    }

    public function test_show_returns_404_for_missing_receipt(): void
    {
        $this->actingAs($this->admin())->get(route('admin.receipts.show', 999999))->assertNotFound();
    }

    public function test_image_is_served_from_private_disk_to_admin_only(): void
    {
        Storage::fake(ReceiptImages::DISK);
        Storage::disk(ReceiptImages::DISK)->put('receipts/a.png', 'png-bytes');
        $receipt = Receipt::factory()->create(['image_key' => 'receipts/a.png']);

        $this->actingAs($this->admin())->get(route('admin.receipts.image', $receipt))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->employee())->get(route('admin.receipts.image', $receipt))
            ->assertRedirect(route('home'));
    }

    public function test_missing_image_shows_a_notice_and_image_route_is_404(): void
    {
        Storage::fake(ReceiptImages::DISK);
        $receipt = Receipt::factory()->create(['image_key' => 'receipts/none.png']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.show', $receipt))
            ->assertOk()->assertSee('画像を表示できません')->assertSee('承認する');
        $this->actingAs($admin)->get(route('admin.receipts.image', $receipt))->assertNotFound();
    }

    public function test_approve_saves_status_reviewer_and_time(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();

        $this->actingAs($admin)->post(route('admin.receipts.approve', $receipt))
            ->assertRedirect(route('admin.receipts.index'))
            ->assertSessionHas('status', '領収書を承認しました。');

        $receipt->refresh();
        $this->assertSame(Receipt::STATUS_APPROVED, $receipt->status);
        $this->assertNull($receipt->rejection_comment);
        $this->assertSame($admin->id, $receipt->reviewed_by);
        $this->assertNotNull($receipt->reviewed_at);
    }

    public function test_reject_saves_comment_reviewer_and_time(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();

        $this->actingAs($admin)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => '日付が読めません'])
            ->assertRedirect(route('admin.receipts.index'))
            ->assertSessionHas('status', '領収書を却下しました。');

        $receipt->refresh();
        $this->assertSame(Receipt::STATUS_REJECTED, $receipt->status);
        $this->assertSame('日付が読めません', $receipt->rejection_comment);
        $this->assertSame($admin->id, $receipt->reviewed_by);
        $this->assertNotNull($receipt->reviewed_at);
    }

    public function test_review_moves_receipts_between_status_lists_on_both_sides(): void
    {
        $employee = $this->employee();
        $approved = Receipt::factory()->for($employee, 'user')->create();
        $rejected = Receipt::factory()->for($employee, 'user')->create();

        $this->actingAs($this->admin());
        $this->get(route('admin.receipts.index', ['status' => Receipt::STATUS_PENDING]))
            ->assertSee(route('admin.receipts.show', $approved), false)
            ->assertSee(route('admin.receipts.show', $rejected), false);
        $this->post(route('admin.receipts.approve', $approved))->assertRedirect(route('admin.receipts.index'));
        $this->post(route('admin.receipts.reject', $rejected), ['rejection_comment' => '写真を確認できませんでした'])
            ->assertRedirect(route('admin.receipts.index'));

        foreach (['admin.receipts' => null, 'receipts' => $employee] as $namespace => $viewer) {
            if ($viewer) {
                $this->actingAs($viewer);
            }

            $approvedUrl = route($namespace.'.show', $approved);
            $rejectedUrl = route($namespace.'.show', $rejected);
            $this->get(route($namespace.'.index', ['status' => Receipt::STATUS_PENDING]))
                ->assertOk()->assertDontSee($approvedUrl, false)->assertDontSee($rejectedUrl, false);
            $this->get(route($namespace.'.index', ['status' => Receipt::STATUS_APPROVED]))
                ->assertOk()->assertSee($approvedUrl, false)->assertDontSee($rejectedUrl, false);
            $this->get(route($namespace.'.index', ['status' => Receipt::STATUS_REJECTED]))
                ->assertOk()->assertSee($rejectedUrl, false)->assertDontSee($approvedUrl, false);
            $this->get($rejectedUrl)->assertOk()->assertSee('写真を確認できませんでした');
        }
    }

    public function test_reject_requires_a_comment_up_to_500_characters_and_keeps_input(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();
        $show = route('admin.receipts.show', $receipt);

        $this->actingAs($admin)->from($show)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => ''])
            ->assertRedirect($show)->assertSessionHasErrors(['rejection_comment' => '却下する理由を入力してください。']);

        $this->actingAs($admin)->from($show)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => str_repeat('あ', 501)])
            ->assertRedirect($show)->assertSessionHasErrors(['rejection_comment' => '却下する理由は500文字以内で入力してください。'])
            ->assertSessionHasInput('rejection_comment');

        $this->assertSame(Receipt::STATUS_PENDING, $receipt->fresh()->status);

        $this->actingAs($admin)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => str_repeat('あ', 500)])
            ->assertSessionHasNoErrors();
        $this->assertSame(Receipt::STATUS_REJECTED, $receipt->fresh()->status);
    }

    public function test_only_an_explicit_rejection_can_change_an_approved_receipt(): void
    {
        $admin = $this->admin();
        $approved = Receipt::factory()->approved()->create();
        $rejected = Receipt::factory()->rejected('元の理由')->create();

        $this->actingAs($admin)->get(route('admin.receipts.show', $approved))
            ->assertSee('name="expected_status" value="approved"', false)
            ->assertDontSee('id="open-approve"', false);

        $this->actingAs($admin)->post(route('admin.receipts.reject', $approved), [
            'expected_status' => Receipt::STATUS_PENDING,
            'rejection_comment' => '古い画面からの操作',
        ])
            ->assertRedirect(route('admin.receipts.show', $approved))
            ->assertSessionHas('error', 'この領収書はすでに処理済みです。');
        $this->actingAs($admin)->post(route('admin.receipts.approve', $rejected))
            ->assertSessionHas('error', 'この領収書はすでに処理済みです。');

        $this->assertSame(Receipt::STATUS_APPROVED, $approved->fresh()->status);
        $this->assertNull($approved->fresh()->rejection_comment);
        $this->actingAs($admin)->post(route('admin.receipts.reject', $approved), [
            'expected_status' => Receipt::STATUS_APPROVED,
            'rejection_comment' => '再確認の結果、対象外',
        ])->assertRedirect(route('admin.receipts.index'));
        $this->assertSame(Receipt::STATUS_REJECTED, $approved->fresh()->status);
        $this->assertSame('再確認の結果、対象外', $approved->fresh()->rejection_comment);
        $this->assertSame(Receipt::STATUS_REJECTED, $rejected->fresh()->status);
        $this->assertSame('元の理由', $rejected->fresh()->rejection_comment);
    }

    public function test_second_review_does_not_overwrite_the_first_reviewer(): void
    {
        $first = $this->admin();
        $second = $this->admin();
        $receipt = Receipt::factory()->create();

        $this->actingAs($first)->post(route('admin.receipts.approve', $receipt));
        $this->actingAs($second)->post(route('admin.receipts.approve', $receipt));

        $this->assertSame($first->id, $receipt->fresh()->reviewed_by);
    }

    public function test_index_renders_validation_errors_inside_alert_without_list_nesting(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();

        $response = $this->actingAs($admin)
            ->from(route('admin.receipts.index'))
            ->followingRedirects()
            ->post(route('admin.receipts.reject', $receipt), [
                'expected_status' => Receipt::STATUS_PENDING,
                'rejection_comment' => '',
            ]);

        $response->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('却下する理由を入力してください。')
            ->assertDontSee('<ul>', false);
    }
}
