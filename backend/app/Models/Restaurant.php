<?php

namespace App\Models;

use Database\Factories\RestaurantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Restaurant extends Model
{
    /** @use HasFactory<RestaurantFactory> */
    use HasFactory, SoftDeletes;

    public const MAX_GENRES = 5;

    public const PRICE_OPTIONS = [500, 1000, 1500, 2000, 2500, 3000, 4000, 5000];

    public const PER_PAGE = 30;

    /**
     * 一括代入を許可するカラム
     */
    protected $fillable = [
        'name',
        'address',
        'phone_number',
        'closed_days',
        'price_min',
        'price_max',
        'is_healthy_lunch_eligible',
        'genre_id_1',
        'genre_id_2',
        'genre_id_3',
        'genre_id_4',
        'genre_id_5',
        'store_image',
        'food_image_1',
        'food_image_2',
        'food_image_3',
        'food_image_4',
        'food_image_5',
    ];

    /**
     * カラムのデータ型を指定
     */
    protected $casts = [
        'price_min' => 'integer',
        'price_max' => 'integer',
        'is_healthy_lunch_eligible' => 'boolean',
        'genre_id_1' => 'integer',
        'genre_id_2' => 'integer',
        'genre_id_3' => 'integer',
        'genre_id_4' => 'integer',
        'genre_id_5' => 'integer',
        'created_by' => 'integer',
    ];

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return list<int> */
    public function genreIds(): array
    {
        $genres = [];
        for ($slot = 1; $slot <= self::MAX_GENRES; $slot++) {
            $id = $this->{"genre_id_{$slot}"};
            if ($id !== null) {
                $genres[] = $id;
            }
        }

        return $genres;
    }
}
