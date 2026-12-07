<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_view_deleted_restaurants_and_reviews(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => '削除した店舗']);
        $author = User::factory()->create(['username' => '投稿した社員']);
        $review = Review::factory()->for($restaurant)->for($author)->create(['comment' => '削除した口コミ']);
        $author->delete();
        $review->delete();
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->actingAs($employee)->get(route('restaurants.show', ['restaurant' => $restaurant, 'show_deleted_reviews' => 1]))
            ->assertOk()->assertDontSee('削除した口コミ');
        $this->actingAs($admin)->get(route('restaurants.show', ['restaurant' => $restaurant, 'show_deleted_reviews' => 1]))
            ->assertOk()->assertSee('削除した口コミ')->assertSee('投稿した社員')->assertSee('削除済みユーザー')
            ->assertDontSee('data-review-delete-open', false);

        $restaurant->delete();
        $this->actingAs($employee)->get(route('restaurants.show', $restaurant))->assertNotFound();
        $this->get(route('home', ['deleted' => 1]))->assertOk()->assertDontSee('削除した店舗');
        $this->actingAs($admin)->get(route('home'))->assertOk()->assertDontSee('削除した店舗');
        $this->get(route('home', ['deleted' => 1]))->assertOk()->assertSee('削除した店舗');
        $this->get(route('restaurants.show', $restaurant))->assertOk()->assertSee('削除済みの店舗です。')
            ->assertDontSee('店舗編集');
        $this->get(route('restaurants.edit', $restaurant))->assertNotFound();
    }

    public function test_price_range_formats_all_four_cases(): void
    {
        $user = User::factory()->create([
            'is_initial_setup_completed' => true,
        ]);

        $this->actingAs($user);

        foreach ([
            [null, null, '未設定'],
            [800, null, '¥800〜'],
            [null, 1000, '〜¥1,000'],
            [800, 1000, '¥800〜¥1,000'],
        ] as [$min, $max, $price]) {
            $restaurant = Restaurant::factory()->create([
                'phone_number' => '090-0000-0000',
                'price_min' => $min,
                'price_max' => $max,
            ]);

            $this->get(route('restaurants.show', $restaurant))
                ->assertOk()
                ->assertSee('価格帯：'.$price.'</p>', false)
                ->assertSee('電話番号：090-0000-0000');
        }
    }
}
