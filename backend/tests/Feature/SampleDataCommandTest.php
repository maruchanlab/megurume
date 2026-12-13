<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SampleData;
use Database\Seeders\EmployeeSampleSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\SystemTestSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SampleDataCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');

        // 公開リンクの実ファイルをテストで変更しない。
        $this->app->usePublicPath(Storage::disk('public')->path('test-public'));
        File::ensureDirectoryExists(public_path('storage'));
    }

    public function test_basic_matches_the_original_system_test_accounts(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'basic'])->assertSuccessful();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('restaurants', 1);
        $this->assertDatabaseCount('genres', 12);
        $this->assertDatabaseCount('receipts', 0);
        $this->assertDatabaseHas('users', ['employee_id' => 'shokai', 'is_initial_setup_completed' => false]);
        $this->assertDatabaseHas('users', ['employee_id' => 'syain1', 'email' => 'test01@maruchan.dev']);
        $this->assertDatabaseHas('users', ['employee_id' => 'shokai', 'email' => 'test02@maruchan.dev']);
        $this->assertDatabaseHas('users', ['employee_id' => 'admin', 'email' => 'test03@maruchan.dev', 'role' => 'admin', 'is_initial_setup_completed' => true]);
        $this->assertTrue(Hash::check('1234', User::where('employee_id', 'syain1')->firstOrFail()->password));
        $this->assertTrue(Hash::check('megurume-admin-!', User::where('employee_id', 'admin')->firstOrFail()->password));
    }

    public function test_legacy_admin_keeps_its_id_and_receipt_history_without_resetting_password_on_later_seeds(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'demo'])->assertSuccessful();
        $admin = User::where('employee_id', 'admin')->firstOrFail();
        DB::table('users')->where('id', $admin->id)->update([
            'employee_id' => 'kanri1', 'password' => Hash::make('legacy-password'),
        ]);
        $receipts = DB::table('receipts')->orderBy('id')->get();

        $this->seed(SystemTestSeeder::class);

        $renamed = User::where('employee_id', 'admin')->firstOrFail();
        $this->assertSame($admin->id, $renamed->id);
        $this->assertTrue(Hash::check('megurume-admin-!', $renamed->password));
        $this->assertDatabaseMissing('users', ['employee_id' => 'kanri1']);
        $this->assertDatabaseCount('users', 16);
        $this->assertEquals($receipts, DB::table('receipts')->orderBy('id')->get());

        $renamed->update(['password' => 'changed-app-password']);
        $this->seed(SystemTestSeeder::class);
        $this->assertTrue(Hash::check('changed-app-password', $renamed->fresh()->password));
    }

    public function test_demo_recommendations_point_to_eligible_restaurants_and_use_the_japan_date(): void
    {
        $this->travelTo('2026-12-02 15:00:00');
        $this->artisan('sample:setup', ['--pattern' => 'demo', '--restaurants' => 8])->assertSuccessful();

        $recommendations = DB::table('daily_recommendations')->join('restaurants', 'restaurants.id', '=', 'daily_recommendations.restaurant_id');
        $this->assertGreaterThan(0, $recommendations->count());
        $this->assertSame(0, (clone $recommendations)->where('restaurants.is_healthy_lunch_eligible', false)->count());
        $this->assertSame(['2026-12-03'], $recommendations->distinct()->pluck('recommendation_date')->all());
    }

    public function test_system_test_pattern_uses_the_fixed_accounts_restaurants_and_genres(): void
    {
        $this->artisan('sample:setup')->assertSuccessful();

        $this->assertDatabaseCount('users', 14);
        $this->assertDatabaseCount('restaurants', 10);
        $this->assertDatabaseCount('reviews', 0);
        $this->assertDatabaseCount('genres', 12);
        $this->assertDatabaseCount('receipts', 0);
        $this->assertSame([
            'からから', 'がっちゃん', 'ちゃんちゃんこ', 'ぱんや', '１３',
            'かりーや', 'さらすぱ', 'ぴっざ', '担々麺始めました', 'きっとかっと',
        ], DB::table('restaurants')->orderBy('id')->pluck('name')->all());
        $storeOrder = [
            '担々麺始めました', 'からから', 'さらすぱ', 'ぴっざ', '１３',
            'ちゃんちゃんこ', 'ぱんや', 'かりーや', 'きっとかっと', 'がっちゃん',
        ];
        $employee = User::where('employee_id', 'shain3')->sole();
        $this->actingAs($employee)->get(route('home'))
            ->assertOk()->assertSeeInOrder($storeOrder)
            ->assertViewHas('restaurants', fn ($restaurants) => $restaurants->pluck('name')->all() === $storeOrder);

        foreach (['から', 'ぱん'] as $keyword) {
            $this->get(route('home'))->assertViewHas('restaurants', fn ($restaurants) => $restaurants->count() === 10);
            $this->get(route('home', ['keyword' => $keyword]))->assertOk()
                ->assertViewHas('restaurants', fn ($restaurants) => $restaurants->count() === 1);
        }

        $this->assertSame(0, DB::table('restaurants')->whereNotNull('phone_number')->count());
        $this->assertSame(0, DB::table('restaurants')->whereNotNull('deleted_at')->count());
        $this->assertSame(0, DB::table('restaurants')->where('is_healthy_lunch_eligible', true)->count());
        $photos = DB::table('restaurants')->get(['store_image', 'food_image_1', 'food_image_2', 'food_image_3']);
        $this->assertCount(10, $photos->pluck('food_image_1')->map(fn (string $path) => basename($path))->unique());
        $this->assertCount(4, $photos->pluck('store_image')->map(fn (string $path) => basename($path))->unique());
        $this->assertCount(40, $photos->flatMap(fn (object $row) => array_values((array) $row))->unique());
        $this->assertDatabaseHas('users', ['employee_id' => 'admin', 'username' => 'かんり', 'phone_number' => null]);
        $this->assertEquals(['shain1', 'shain5'], User::where('is_initial_setup_completed', false)
            ->orderBy('employee_id')->pluck('employee_id')->all());
        $this->assertDatabaseHas('users', ['employee_id' => 'lock01', 'failed_login_attempts' => 0]);
        $employee = User::where('employee_id', 'reset01')->firstOrFail();
        $this->assertSame('test11@maruchan.dev', $employee->email);
        $this->assertTrue(Hash::check('Test-login-01!', $employee->password));

        $restaurant = DB::table('restaurants')->where('name', 'ちゃんちゃんこ')->first();
        $this->assertSame('月', $restaurant->closed_days);
        $this->assertSame('2026-05-09 00:00:00', $restaurant->updated_at);
        $this->assertSame(2000, $restaurant->price_max);
        $this->assertSame(0, (int) $restaurant->is_healthy_lunch_eligible);
        $genres = DB::table('genres')->pluck('name', 'id');
        $this->assertSame('その他', $genres[$restaurant->genre_id_1]);
        $this->assertStringEndsWith('/grilled-mackerel.jpg', $restaurant->food_image_1);
        $this->assertNull($restaurant->genre_id_2);
        $this->assertDatabaseHas('restaurants', [
            'name' => 'からから',
            'genre_id_1' => $genres->search('肉料理', true),
            'genre_id_2' => $genres->search('揚げ物', true),
            'genre_id_3' => $genres->search('定食・丼もの', true),
        ]);
        $images = [$restaurant->store_image, $restaurant->food_image_1, $restaurant->food_image_2, $restaurant->food_image_3];
        foreach ($images as $image) {
            $this->assertStringEndsWith('.jpg', $image);
            $this->assertSame('image/jpeg', getimagesizefromstring(Storage::disk('public')->get($image))['mime']);
        }
        $this->assertNull($restaurant->food_image_4);
        $this->assertNull($restaurant->food_image_5);

        $sameSourcePhoto = DB::table('restaurants')->where('name', 'からから')->value('store_image');
        $this->assertSame(basename($restaurant->store_image), basename($sameSourcePhoto));
        Storage::disk('public')->delete($sameSourcePhoto);
        Storage::disk('public')->assertExists($restaurant->store_image);

        $admin = User::where('employee_id', 'admin')->firstOrFail();
        $admin->update(['full_name' => '変更した管理者', 'password' => 'changed-password']);
        $this->artisan('sample:setup', ['--reset' => true, '--yes' => true])->assertSuccessful();
        $this->assertSame('変更した管理者', $admin->fresh()->full_name);
        $this->assertTrue(Hash::check('changed-password', $admin->fresh()->password));
        $this->assertCount(1, Storage::disk('public')->directories('sample-data'));
    }

    public function test_new_store_precedes_seeded_stores_and_seed_uses_single_character_holidays(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 09:00:00'));
        $this->artisan('sample:setup', ['--pattern' => 'system-test'])->assertSuccessful();

        $seeded = DB::table('restaurants')->get();
        foreach ($seeded as $restaurant) {
            $this->assertContains($restaurant->closed_days, ['月', '火', '水', '木', '金', '土', '日']);
            $this->assertLessThan(now()->toDateTimeString(), $restaurant->created_at);
            $this->assertLessThan(now()->toDateTimeString(), $restaurant->updated_at);
        }

        $employee = User::where('employee_id', 'shain3')->firstOrFail();
        $this->actingAs($employee)->post(route('restaurants.store'), [
            'name' => '新しく登録した店舗',
            'address' => '福岡市東区',
            'genre_id_1' => DB::table('genres')->first()->id,
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertOk()
            ->assertViewHas('restaurants', fn ($page) => $page->first()->name === '新しく登録した店舗');
    }

    public function test_system_test_start_has_accounts_and_genres_but_no_registered_restaurants(): void
    {
        $this->seed(GenreSeeder::class);

        $this->artisan('sample:setup', ['--pattern' => 'system-test-start'])->assertSuccessful();

        $this->assertDatabaseCount('users', 14);
        $this->assertDatabaseHas('users', ['employee_id' => 'shain1', 'is_initial_setup_completed' => false]);
        $this->assertDatabaseCount('genres', 12);
        $this->assertDatabaseCount('restaurants', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles('sample-data'));
    }

    public function test_demo_has_statuses_relations_and_real_placeholder_images(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'demo'])->assertSuccessful();

        $this->assertDatabaseCount('users', 16);
        $this->assertSame(15, DB::table('users')->where('role', 'employee')->count());
        $this->assertSame(1, DB::table('users')->where('role', 'admin')->count());
        $this->assertDatabaseCount('restaurants', 8);
        $this->assertDatabaseCount('receipts', 24);
        foreach (['pending', 'approved', 'rejected'] as $status) {
            $this->assertSame(8, DB::table('receipts')->where('status', $status)->count());
        }
        $this->assertSame(0, DB::table('receipts')->where('status', 'pending')->whereNotNull('reviewed_by')->count());
        $this->assertSame(0, DB::table('receipts')->where('status', 'rejected')->whereNull('rejection_comment')->count());
        $this->assertDatabaseHas('restaurants', ['is_healthy_lunch_eligible' => false]);
        $this->assertDatabaseHas('restaurants', ['food_image_5' => null]);
        $this->assertGreaterThan(0, DB::table('restaurants')->whereNotNull('food_image_5')->count());
        $this->assertGreaterThan(0, DB::table('favorites')->count());
        $this->assertGreaterThan(0, DB::table('daily_recommendations')->count());
        $this->assertSame(1, DB::table('restaurants')->whereNotIn('id', DB::table('reviews')->select('restaurant_id'))->count());

        $receipt = DB::table('receipts')->first();
        Storage::disk('local')->assertExists($receipt->image_key);
        Storage::disk('public')->assertMissing($receipt->image_key);
        $image = getimagesizefromstring(Storage::disk('local')->get($receipt->image_key));
        $this->assertSame([160, 100], [$image[0], $image[1]]);
        $this->assertSame('image/png', $image['mime']);
        Storage::disk('public')->assertExists(DB::table('restaurants')->whereNotNull('store_image')->value('store_image'));
    }

    public function test_custom_counts_and_seed_can_rebuild_changed_or_deleted_records(): void
    {
        $options = ['--pattern' => 'demo', '--users' => 10, '--restaurants' => 12, '--seed' => 42];
        $this->artisan('sample:setup', $options)->assertSuccessful();
        $originalName = DB::table('users')->where('employee_id', 'sample0002')->value('full_name');
        $originalAddress = DB::table('restaurants')->where('name', 'サンプル店舗0001')->value('address');
        $user = User::where('employee_id', 'syain1')->firstOrFail();
        $user->update(['password' => 'changed']);
        $user->delete();

        $this->artisan('sample:setup', [...$options, '--reset' => true, '--yes' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('restaurants', 12);
        $this->assertDatabaseHas('users', ['employee_id' => 'sample0002', 'full_name' => $originalName]);
        $this->assertDatabaseHas('restaurants', ['name' => 'サンプル店舗0001', 'address' => $originalAddress]);
        $this->assertTrue(Hash::check('1234', User::where('employee_id', 'syain1')->firstOrFail()->password));
        $this->assertCount(1, Storage::disk('public')->directories('sample-data'));
        $this->assertCount(1, Storage::disk('local')->directories('sample-data'));
    }

    public function test_existing_data_is_preserved_without_explicit_reset(): void
    {
        $user = User::factory()->create(['full_name' => '手入力の社員']);
        $user->delete();

        $this->artisan('sample:setup')->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('genres', 0);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'full_name' => '手入力の社員']);
        $this->assertCount(0, Storage::disk('public')->allFiles('sample-data'));
    }

    public function test_failed_rebuild_restores_old_data_and_removes_only_new_images(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'demo'])->assertSuccessful();
        $originalUser = User::where('employee_id', 'syain1')->firstOrFail();
        $originalImage = DB::table('receipts')->value('image_key');
        $originalUser->update(['full_name' => '変更した氏名']);
        DB::listen(function (QueryExecuted $query): void {
            if (str_starts_with($query->sql, 'insert') && str_contains($query->sql, 'receipts')) {
                throw new RuntimeException('テスト用の保存失敗');
            }
        });

        $this->artisan('sample:setup', ['--pattern' => 'demo', '--reset' => true, '--yes' => true])->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $originalUser->id, 'full_name' => '変更した氏名']);
        $this->assertDatabaseCount('receipts', 24);
        Storage::disk('local')->assertExists($originalImage);
        $this->assertCount(1, Storage::disk('public')->directories('sample-data'));
        $this->assertCount(1, Storage::disk('local')->directories('sample-data'));
    }

    public function test_deleted_pattern_retains_receipt_history_but_hides_deleted_user(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'deleted'])->assertSuccessful();

        $this->assertSame(1, User::onlyTrashed()->count());
        $this->assertSame(1, DB::table('restaurants')->whereNotNull('deleted_at')->count());
        $this->assertSame(1, DB::table('reviews')->whereNotNull('deleted_at')->count());
        $deletedUser = User::onlyTrashed()->firstOrFail();
        $this->assertNull(User::find($deletedUser->id));
        $this->assertGreaterThan(0, DB::table('receipts')->where('user_id', $deletedUser->id)->count());
    }

    public function test_reset_keeps_admin_and_physically_deletes_other_business_rows_and_login_data(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'deleted'])->assertSuccessful();
        DB::table('password_reset_tokens')->insert(['email' => 'syain1@example.com', 'token' => 'sample']);
        DB::table('sessions')->insert(['id' => 'sample', 'payload' => '', 'last_activity' => time()]);
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class, 'tokenable_id' => DB::table('users')->min('id'),
            'name' => 'sample', 'token' => str_repeat('a', 64),
        ]);
        Storage::disk('public')->put('manual-upload.png', 'keep');
        $migrationCount = DB::table('migrations')->count();

        $this->artisan('sample:reset', ['--yes' => true])->assertSuccessful();

        foreach (SampleData::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table));
            $this->assertDatabaseCount($table, $table === 'users' ? 1 : 0);
        }
        $this->assertDatabaseHas('users', ['employee_id' => 'admin', 'role' => 'admin', 'deleted_at' => null]);
        $this->assertDatabaseCount('migrations', $migrationCount);
        $this->assertCount(0, Storage::disk('public')->allFiles('sample-data'));
        $this->assertCount(0, Storage::disk('local')->allFiles('sample-data'));
        Storage::disk('public')->assertExists('manual-upload.png');
        $this->artisan('sample:setup', ['--pattern' => 'basic'])->assertSuccessful();
        $this->assertDatabaseCount('users', 3);
    }

    public function test_declining_reset_leaves_existing_data_untouched(): void
    {
        User::factory()->create();

        $this->artisan('sample:reset')
            ->expectsConfirmation('管理者adminを残し、社員・店舗・領収書など（手入力分を含む）を完全に削除しますか？', 'no')
            ->assertSuccessful();
        $this->artisan('sample:setup', ['--reset' => true])
            ->expectsConfirmation('管理者adminを残し、社員・店舗・領収書など（手入力分を含む）を削除して作り直しますか？', 'no')
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_pattern_or_counts_do_not_reset_existing_data(): void
    {
        User::factory()->create();
        foreach ([
            ['--pattern' => 'typo'],
            ['--pattern' => 'demo', '--users' => 'abc'],
            ['--pattern' => 'demo', '--restaurants' => 0],
            ['--pattern' => 'demo', '--seed' => -1],
            ['--pattern' => 'basic', '--users' => 10],
            ['--seed' => 42],
        ] as $options) {
            $this->artisan('sample:setup', [...$options, '--reset' => true, '--yes' => true])->assertFailed();
        }
        $this->assertDatabaseCount('users', 1);
    }

    public function test_many_pattern_has_enough_rows_to_check_pagination(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'many'])->assertSuccessful();

        $this->assertDatabaseCount('users', 50);
        $this->assertDatabaseCount('restaurants', 100);
        $this->assertDatabaseCount('receipts', 300);
        $this->assertSame(3, DB::table('users')->where('email', 'like', '%@maruchan.dev')->count());
        $this->assertDatabaseHas('users', ['employee_id' => 'sample0001', 'email' => 'sample0001@example.com']);
    }

    public function test_employee_top_up_reaches_fifteen_without_changing_existing_users_or_receipts(): void
    {
        $this->artisan('sample:setup', ['--pattern' => 'demo', '--users' => 8])->assertSuccessful();
        $originalUsers = DB::table('users')->orderBy('id')->get();
        $originalReceipts = DB::table('receipts')->orderBy('id')->get();

        $this->seed(EmployeeSampleSeeder::class);
        $this->seed(EmployeeSampleSeeder::class);

        $this->assertSame(15, DB::table('users')->where('role', 'employee')->whereNull('deleted_at')->count());
        $this->assertSame(1, DB::table('users')->where('role', 'admin')->count());
        $this->assertDatabaseCount('users', 16);
        $this->assertEquals($originalUsers, DB::table('users')->whereIn('id', $originalUsers->pluck('id'))->orderBy('id')->get());
        $this->assertEquals($originalReceipts, DB::table('receipts')->orderBy('id')->get());
        $this->assertDatabaseCount('restaurants', 8);
        $this->assertDatabaseHas('users', ['employee_id' => 'sample0008', 'is_initial_setup_completed' => false]);
        $this->assertTrue(Hash::check('1234', User::where('employee_id', 'sample0013')->firstOrFail()->password));
        $this->assertSame(3, DB::table('users')->where('email', 'like', '%@maruchan.dev')->count());
    }

    public function test_employee_top_up_skips_deleted_ids_and_existing_email_addresses(): void
    {
        User::factory()->create(['employee_id' => 'sample0001', 'email' => 'deleted@example.com'])->delete();
        User::factory()->create(['employee_id' => 'custom-id', 'email' => 'sample0002@example.com']);

        $this->seed(EmployeeSampleSeeder::class);

        $this->assertSame(15, User::where('role', 'employee')->count());
        $this->assertSame(1, User::onlyTrashed()->count());
        $this->assertDatabaseMissing('users', ['employee_id' => 'sample0002']);
        $this->assertSame(1, DB::table('users')->where('email', 'sample0002@example.com')->count());
    }

    public function test_commands_are_blocked_outside_development_environments(): void
    {
        User::factory()->create();
        $this->app->instance('env', 'production');

        $this->artisan('sample:setup', ['--reset' => true, '--yes' => true])->assertFailed();
        $this->artisan('sample:reset', ['--yes' => true])->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
