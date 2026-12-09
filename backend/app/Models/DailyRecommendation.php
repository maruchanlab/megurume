<?php

namespace App\Models;

use Database\Factories\DailyRecommendationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DailyRecommendation extends Model
{
    /** @use HasFactory<DailyRecommendationFactory> */
    use HasFactory;

    public const MAX_PER_DAY = 3;

    private const MINIMUM_RATING = 3;

    // 更新日時の列はない
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'restaurant_id',
        'recommendation_date',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recommendation_date' => 'date',
            'display_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Restaurant, $this>
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }

    /** @return Builder<Restaurant> */
    public static function eligibleRestaurants(): Builder
    {
        return Restaurant::query()
            ->where('is_healthy_lunch_eligible', true)
            ->where(function (Builder $query): void {
                // 口コミ未登録の店舗も含め、評価済みの店舗は平均評価3以上のみを対象にする
                $query->whereDoesntHave('reviews')
                    ->orWhereIn('restaurants.id', Review::query()
                        ->select('restaurant_id')
                        ->groupBy('restaurant_id')
                        ->havingRaw('AVG(rating) >= ?', [self::MINIMUM_RATING]));
            });
    }

    /**
     * 有効なおすすめを維持し、空いた枠に健康ランチ手当対象の店舗（未評価または平均評価3以上）を補う。
     *
     * 日付の切り替えは日本時間で行う（アプリのタイムゾーン設定はUTCのため）。
     *
     * @return Collection<int, DailyRecommendation>
     */
    public static function todayFor(User $user): Collection
    {
        $date = now('Asia/Tokyo')->toDateString();
        $recommendations = static::availableFor($user, $date);
        if ($recommendations->count() === self::MAX_PER_DAY) {
            return $recommendations;
        }

        return DB::transaction(function () use ($user, $date) {
            // 同じ利用者への同時リクエストでは、空き枠への追加を順に処理する。
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $recommendations = static::availableFor($user, $date);
            $slots = collect(range(1, self::MAX_PER_DAY))->diff($recommendations->pluck('display_order'))->values();
            if ($slots->isEmpty()) {
                return $recommendations;
            }

            $replacements = static::eligibleRestaurants()
                ->whereNotIn('id', $recommendations->pluck('restaurant_id'))
                ->inRandomOrder()
                ->limit($slots->count())
                ->pluck('id');
            if ($replacements->isEmpty()) {
                return $recommendations;
            }

            static::query()->where('user_id', $user->id)
                ->where('recommendation_date', $date)
                ->whereIn('display_order', $slots)
                ->delete();

            static::insert($replacements->map(
                fn (int $restaurantId, int $index): array => [
                    'user_id' => $user->id,
                    'restaurant_id' => $restaurantId,
                    'recommendation_date' => $date,
                    'display_order' => $slots[$index],
                    'created_at' => now(),
                ],
            )->all());

            return static::availableFor($user, $date);
        });
    }

    /** @return Collection<int, DailyRecommendation> */
    private static function availableFor(User $user, string $date): Collection
    {
        return static::with(['restaurant' => fn ($query) => $query->withAvg('reviews', 'rating')])
            ->where('user_id', $user->id)
            ->where('recommendation_date', $date)
            ->orderBy('display_order')
            ->get()
            ->filter(fn (DailyRecommendation $recommendation): bool => $recommendation->restaurant !== null
                && ! $recommendation->restaurant->trashed()
                && $recommendation->restaurant->is_healthy_lunch_eligible
                && ($recommendation->restaurant->reviews_avg_rating === null
                    || $recommendation->restaurant->reviews_avg_rating >= self::MINIMUM_RATING))
            ->values();
    }
}
