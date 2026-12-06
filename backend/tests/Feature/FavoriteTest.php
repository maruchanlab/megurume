<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_add_and_remove_a_favorite(): void
    {
        $user = User::factory()->create([
            'is_initial_setup_completed' => true,
        ]);

        $restaurant = Restaurant::factory()->create();

        $favorite = [
            'user_id' => $user->id,
            'restaurant_id' => $restaurant->id,
        ];

        $this->actingAs($user)
            ->post(route('restaurants.favorite.store', $restaurant))
            ->assertRedirect(route('restaurants.show', $restaurant));

        $this->assertDatabaseHas('favorites', $favorite);

        $this->delete(route('restaurants.favorite.destroy', $restaurant))
            ->assertRedirect(route('restaurants.show', $restaurant));

        $this->assertDatabaseMissing('favorites', $favorite);
    }
}
