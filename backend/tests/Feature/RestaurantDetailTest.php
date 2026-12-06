<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantDetailTest extends TestCase
{
    use RefreshDatabase;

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
                'price_min' => $min,
                'price_max' => $max,
            ]);

            $this->get(route('restaurants.show', $restaurant))
                ->assertOk()
                ->assertSee('価格帯：'.$price.'</p>', false);
        }
    }
}
