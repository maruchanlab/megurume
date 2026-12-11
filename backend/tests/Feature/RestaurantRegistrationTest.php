<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class RestaurantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_must_complete_initial_setup_before_registering_a_restaurant(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->actingAs($employee)->get(route('restaurants.create'))->assertRedirect(route('initial-setup'));
        $this->post(route('restaurants.store'), $this->restaurantInput())->assertRedirect(route('initial-setup'));
        $this->assertDatabaseCount('restaurants', 0);
    }

    public function test_employee_can_register_a_restaurant_with_only_a_maximum_price(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->actingAs($employee)->post(route('restaurants.store'), $this->restaurantInput() + ['price_max' => 1200])
            ->assertRedirect(route('home'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('restaurants', ['name' => '価格帯の確認用店舗', 'price_min' => null, 'price_max' => 1200]);
    }

    public function test_employee_cannot_register_a_restaurant_with_reversed_prices(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->actingAs($employee)->from(route('restaurants.create'))
            ->post(route('restaurants.store'), $this->restaurantInput() + ['price_min' => 1500, 'price_max' => 1200])
            ->assertRedirect(route('restaurants.create'))
            ->assertSessionHasErrors(['price_max' => '最高価格は最低価格以上にしてください。']);
        $this->assertDatabaseCount('restaurants', 0);
    }

    public function test_registration_form_has_a_separate_confirmation_dialog(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->actingAs($employee)->get(route('restaurants.create'))->assertOk()
            ->assertSee('id="create-confirmation"', false)->assertSee('id="confirm-create"', false)
            ->assertSee('この店舗情報を登録します。よろしいですか？');
        $this->assertDatabaseCount('restaurants', 0);
    }

    public function test_employee_cannot_change_healthy_lunch_eligibility_with_a_direct_update(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);
        foreach ([false, true] as $eligible) {
            $restaurant = Restaurant::factory()->create([
                'created_by' => $employee->id,
                'is_healthy_lunch_eligible' => $eligible,
            ]);

            $this->actingAs($employee)->put(route('restaurants.update', $restaurant), $this->restaurantInput() + [
                'is_healthy_lunch_eligible' => (int) ! $eligible,
            ])->assertSessionHasNoErrors();

            $this->assertSame($eligible, $restaurant->fresh()->is_healthy_lunch_eligible);
        }
    }

    public function test_failed_registration_removes_only_the_photos_saved_for_that_request(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $disk = Storage::fake('public');
        $disk->put('restaurants/existing.png', '既存の写真');
        $image = UploadedFile::fake()->createWithContent('store.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR2kAAAAASUVORK5CYII=',
        ));

        Restaurant::creating(static function (): void {
            throw new RuntimeException('店舗登録の失敗をテスト');
        });

        $this->actingAs($employee)->post(route('restaurants.store'), $this->restaurantInput() + ['store_image' => $image])
            ->assertServerError();

        $this->assertDatabaseCount('restaurants', 0);
        $this->assertSame(['restaurants/existing.png'], $disk->allFiles('restaurants'));
    }

    public function test_cancelled_update_preserves_existing_photos_and_removes_new_files(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $disk = Storage::fake('public');
        $disk->put('restaurants/store-old.png', '元の店舗写真');
        $disk->put('restaurants/food-old.png', '元の料理写真');
        $restaurant = Restaurant::factory()->create([
            'created_by' => $employee->id,
            'store_image' => 'restaurants/store-old.png',
            'food_image_1' => 'restaurants/food-old.png',
        ]);
        $image = UploadedFile::fake()->createWithContent('new.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR2kAAAAASUVORK5CYII=',
        ));
        Restaurant::updating(static fn (): bool => false);

        $this->actingAs($employee)->put(route('restaurants.update', $restaurant), $this->restaurantInput() + [
            'store_image' => $image,
            'remove_food_images' => [1],
        ])->assertServerError();

        $restaurant->refresh();
        $this->assertSame('restaurants/store-old.png', $restaurant->store_image);
        $this->assertSame('restaurants/food-old.png', $restaurant->food_image_1);
        $this->assertSame(['restaurants/food-old.png', 'restaurants/store-old.png'], $disk->allFiles('restaurants'));
    }

    public function test_photo_replacement_preserves_files_shared_with_another_restaurant(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $disk = Storage::fake('public');
        $disk->put('restaurants/shared.png', '別店舗も使っている料理写真');
        $disk->put('restaurants/old.png', '差し替え前の店舗写真');
        $restaurant = Restaurant::factory()->create([
            'created_by' => $employee->id,
            'store_image' => 'restaurants/old.png',
            'food_image_1' => 'restaurants/shared.png',
        ]);
        Restaurant::factory()->create(['food_image_2' => 'restaurants/shared.png'])->delete();
        $image = UploadedFile::fake()->createWithContent('new.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR2kAAAAASUVORK5CYII=',
        ));

        $this->actingAs($employee)->put(route('restaurants.update', $restaurant), $this->restaurantInput() + [
            'store_image' => $image,
            'remove_food_images' => [1],
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $restaurant->refresh();
        $this->assertNull($restaurant->food_image_1);
        $disk->assertExists($restaurant->store_image);
        $disk->assertExists('restaurants/shared.png');
        $disk->assertMissing('restaurants/old.png');
    }

    public function test_large_restaurant_requests_get_a_japanese_error_and_a_link_back_to_the_form(): void
    {
        foreach ([
            route('restaurants.store') => route('restaurants.create'),
            route('restaurants.update', 42) => route('restaurants.edit', 42),
        ] as $url => $form) {
            $this->withServerVariables(['CONTENT_LENGTH' => (string) (33 * 1024 * 1024)])
                ->post($url)->assertStatus(413)->assertSee('1枚5 MiB以内')->assertSee($form, false);
        }
    }

    public function test_photo_upload_forms_load_frontend_image_compressor(): void
    {
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $restaurant = Restaurant::factory()->create(['created_by' => $employee->id]);

        $this->actingAs($employee)->get(route('restaurants.create'))
            ->assertOk()
            ->assertSee('js/image-compressor.js', false);

        $this->actingAs($employee)->get(route('restaurants.edit', $restaurant))
            ->assertOk()
            ->assertSee('js/image-compressor.js', false);

        $this->actingAs($employee)->get(route('receipts.create'))
            ->assertOk()
            ->assertSee('js/image-compressor.js', false);
    }

    private function restaurantInput(): array
    {
        return [
            'name' => '価格帯の確認用店舗',
            'address' => '福岡県福岡市東区松香台',
            'genre_id_1' => Genre::factory()->create()->id,
        ];
    }
}
