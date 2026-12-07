<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class EmployeeReceiptTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private int $restaurantId;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if (! app()->environment('testing') || $connection->getDriverName() !== 'sqlite'
            || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('領収書テストは testing 環境のメモリ内SQLiteでのみ実行できます。');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $genre = DB::table('genres')->insertGetId(['name' => '和食', 'display_order' => 1]);
        $this->restaurantId = DB::table('restaurants')->insertGetId([
            'name' => '対象店舗', 'address' => '福岡市', 'created_by' => $this->employee->id,
            'genre_id_1' => $genre, 'is_healthy_lunch_eligible' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function submission(): array
    {
        // GD拡張の有無に依存しない1ピクセルのPNG。
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jBrkAAAAASUVORK5CYII=');

        return [
            'restaurant_id' => $this->restaurantId,
            'receipt_date' => '2026-12-01', 'amount' => 1000,
            'image' => UploadedFile::fake()->createWithContent('receipt.png', $png),
        ];
    }

    public function test_employee_submits_a_private_receipt_and_sees_the_review(): void
    {
        $this->actingAs($this->employee)->get(route('receipts.create', ['restaurant_id' => $this->restaurantId]))
            ->assertOk()->assertViewHas('selected', $this->restaurantId);
        $this->post(route('receipts.store'), $this->submission() + ['status' => 'approved'])
            ->assertRedirect(route('receipts.index'))->assertSessionHas('success', '提出完了');
        $receipt = DB::table('receipts')->sole();
        $this->assertSame('pending', $receipt->status);
        $this->assertEquals($this->employee->id, $receipt->user_id);
        Storage::disk('local')->assertExists($receipt->image_key);
        $this->get(route('receipts.image', $receipt->id))->assertOk()->assertHeader('Content-Type', 'image/png');
        DB::table('receipts')->where('id', $receipt->id)->update(['status' => 'rejected', 'rejection_comment' => '画像が不鮮明なため']);
        $this->get(route('receipts.index', ['status' => 'rejected']))->assertSee('画像が不鮮明なため');
        $this->get(route('receipts.show', $receipt->id))->assertSee('却下')->assertSee('画像が不鮮明なため')->assertSee('1,000');
        $this->get(route('receipts.index', ['status' => 'approved']))->assertSee('該当する提出はありません');
        $other = User::factory()->create(['is_initial_setup_completed' => true]);
        $this->actingAs($other)->get(route('receipts.index'))->assertSee('該当する提出はありません');
        $this->get(route('receipts.show', $receipt->id))->assertNotFound();
        $this->get(route('receipts.image', $receipt->id))->assertNotFound();
    }

    public function test_incomplete_submission_invalid_image_and_ineligible_store_are_refused(): void
    {
        $this->actingAs($this->employee)->post(route('receipts.store'))
            ->assertSessionHasErrors(['restaurant_id', 'amount', 'receipt_date', 'image']);
        // 拡張子がPNGでも、中身がテキストの実ファイルは受け付けない。
        $file = tmpfile();
        try {
            fwrite($file, 'plain text');
            $image = new UploadedFile(stream_get_meta_data($file)['uri'], 'image.png', 'image/png', null, true);
            $this->post(route('receipts.store'), array_replace($this->submission(), ['image' => $image]))
                ->assertSessionHasErrors('image');
        } finally {
            fclose($file);
        }

        DB::table('restaurants')->where('id', $this->restaurantId)->update(['is_healthy_lunch_eligible' => false]);
        $this->post(route('receipts.store'), $this->submission())->assertSessionHasErrors('restaurant_id');
        $this->assertDatabaseCount('receipts', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_employee_can_filter_receipts_by_a_single_use_date_and_status(): void
    {
        $this->actingAs($this->employee);
        $this->post(route('receipts.store'), $this->submission());
        $this->post(route('receipts.store'), array_replace($this->submission(), ['receipt_date' => '2026-12-02']));
        $expected = DB::table('receipts')->where('receipt_date', '2026-12-01')->value('id');

        $response = $this->get(route('receipts.index', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
            'status' => 'pending',
        ]))->assertOk();
        $this->assertEquals([$expected], $response->viewData('receipts')->pluck('id')->all());

        $this->from(route('receipts.index'))->get(route('receipts.index', [
            'date_from' => '2026-12-02',
            'date_to' => '2026-12-01',
        ]))->assertSessionHasErrors('date_to');
    }

    public function test_list_paginates_submissions_in_newest_first_order(): void
    {
        $this->actingAs($this->employee);
        $ids = [];
        for ($i = 0; $i < 12; $i++) {
            $ids[] = DB::table('receipts')->insertGetId([
                'user_id' => $this->employee->id, 'restaurant_id' => $this->restaurantId,
                'amount' => 1000, 'receipt_date' => '2026-12-01', 'image_key' => 'test.png',
                'submitted_at' => now()->startOfDay()->addMinutes($i), 'status' => 'pending',
            ]);
        }
        foreach ([1, 2] as $page) {
            $list = $this->get(route('receipts.index', ['page' => $page, 'status' => 'pending']))
                ->assertOk()->viewData('receipts');
            $this->assertEquals(array_slice(array_reverse($ids), ($page - 1) * 10, 10), $list->pluck('id')->all());
        }
    }
}
