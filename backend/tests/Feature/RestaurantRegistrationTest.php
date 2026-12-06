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

    private function restaurantInput(): array
    {
        return [
            'name' => '価格帯の確認用店舗',
            'address' => '福岡県福岡市東区松香台',
            'genre_id_1' => Genre::factory()->create()->id,
        ];
    }
}
