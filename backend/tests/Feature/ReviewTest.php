<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_submission_shows_saved_review(): void
    {
        $user = User::factory()->create([
            'is_initial_setup_completed' => true,
        ]);

        $restaurant = Restaurant::factory()->create();

        $review = Review::factory()->for($restaurant)->for($user)->create([
            'rating' => 2,
            'comment' => '保存済みの口コミ',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('restaurants.reviews.store', $restaurant), [
                'rating' => 5,
                'comment' => '別タブで再送信した口コミ',
            ]);

        $response->assertOk()
            ->assertSee('この店舗には既に口コミを登録しています。')
            ->assertSee('id="review-edit-modal"', false)
            ->assertDontSee('id="review-create-modal"', false)
            ->assertSee('>保存済みの口コミ</textarea>', false)
            ->assertDontSee('別タブで再送信した口コミ');

        $this->assertMatchesRegularExpression(
            '/name="rating"\s+value="2"[^>]*\bchecked\b/',
            $response->getContent()
        );

        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame(2, $review->fresh()->rating);
        $this->assertSame('保存済みの口コミ', $review->fresh()->comment);
    }

    public function test_update_validation_error_preserves_input(): void
    {
        $user = User::factory()->create([
            'is_initial_setup_completed' => true,
        ]);

        $restaurant = Restaurant::factory()->create();

        $review = Review::factory()->for($restaurant)->for($user)->create([
            'rating' => 2,
            'comment' => '保存済みの口コミ',
        ]);

        $url = route('restaurants.show', $restaurant);

        $response = $this->actingAs($user)
            ->from($url)
            ->followingRedirects()
            ->patch(route('restaurants.reviews.update', [$restaurant, $review]), [
                'rating' => 9,
                'comment' => '編集中の口コミ',
            ]);

        $response->assertOk()
            ->assertSee('星評価は1～5の範囲で選択してください。')
            ->assertSee('>編集中の口コミ</textarea>', false);

        $this->assertSame('保存済みの口コミ', $review->fresh()->comment);
    }
}
