<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestaurantIndexRequest;
use App\Http\Requests\StoreRestaurantRequest;
use App\Http\Requests\UpdateRestaurantRequest;
use App\Models\DailyRecommendation;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Restaurant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RestaurantController extends Controller
{
    public function index(RestaurantIndexRequest $request): View
    {
        $user = $request->user();
        $isEmployee = $user->role === 'employee';
        $showDeleted = $user->role === 'admin' && $request->boolean('deleted');

        $filters = $request->validated();
        $selectedGenres = $request->selectedGenreIds();
        $genres = Genre::orderBy('display_order')->get();

        $restaurants = Restaurant::query()
            ->when($showDeleted, fn (Builder $query) => $query->onlyTrashed())
            ->withAvg('reviews', 'rating')
            ->when($filters['keyword'] ?? null, function (Builder $query, string $keyword): void {
                // %と_は検索文字として扱い、ワイルドカードにしない
                $escaped = preg_replace('/[!%_]/', '!$0', $keyword);
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when($selectedGenres !== [], function (Builder $query) use ($selectedGenres): void {
                // 複数ジャンル選択時はいずれかのジャンル枠に一致する店舗を表示する（OR検索）
                $query->where(function (Builder $query) use ($selectedGenres): void {
                    foreach (range(1, Restaurant::MAX_GENRES) as $number) {
                        $query->orWhereIn("genre_id_{$number}", $selectedGenres);
                    }
                });
            })
            // 指定した価格帯と、店舗の価格帯が重なる店舗を表示する。
            // 最低値だけの店舗は上限なし、最大値だけの店舗は下限なしとして扱い、どちらも未設定の店舗は含めない
            ->when($filters['price_from'] ?? null, fn (Builder $query, int|string $from) => $query->where(
                fn (Builder $query) => $query->where('price_max', '>=', $from)
                    ->orWhere(fn (Builder $query) => $query->whereNull('price_max')->whereNotNull('price_min')),
            ))
            ->when($filters['price_to'] ?? null, fn (Builder $query, int|string $to) => $query->where(
                fn (Builder $query) => $query->where('price_min', '<=', $to)
                    ->orWhere(fn (Builder $query) => $query->whereNull('price_min')->whereNotNull('price_max')),
            ))
            ->when(isset($filters['healthy_lunch']), fn (Builder $query) => $query->where(
                'is_healthy_lunch_eligible',
                (bool) $filters['healthy_lunch'],
            ))
            ->when($isEmployee && $request->boolean('favorite'), fn (Builder $query) => $query->whereIn(
                'id',
                Favorite::where('user_id', $user->id)->select('restaurant_id'),
            ));

        // 並び替えは許可した選択肢だけを使い、評価・価格が未設定の店舗は最後に表示する
        match ($filters['sort'] ?? 'newest') {
            'rating_desc' => $restaurants->orderByRaw('reviews_avg_rating is null')->orderByDesc('reviews_avg_rating'),
            'rating_asc' => $restaurants->orderByRaw('reviews_avg_rating is null')->orderBy('reviews_avg_rating'),
            'price_asc' => $restaurants->orderByRaw('price_min is null')->orderBy('price_min'),
            'price_desc' => $restaurants->orderByRaw('price_min is null')->orderByDesc('price_min'),
            default => $restaurants->orderByDesc('created_at'),
        };
        $restaurants = $restaurants->orderByDesc('id')
            ->paginate(Restaurant::PER_PAGE)
            ->withQueryString();

        $recommendations = $showDeleted ? collect() : DailyRecommendation::todayFor($user);

        return view('restaurants.index', [
            'isEmployee' => $isEmployee,
            'listUrl' => route($request->routeIs('home') ? 'home' : 'restaurants.index'),
            'restaurants' => $restaurants,
            'recommendations' => $recommendations,
            'genres' => $genres,
            'genreNames' => $genres->pluck('name', 'id'),
            // 一覧に出ている店舗と、今日のおすすめの店舗の両方で、お気に入りの星を表示する
            'favoriteIds' => $isEmployee ? Favorite::where('user_id', $user->id)
                ->whereIn('restaurant_id', $restaurants->pluck('id')->merge($recommendations->pluck('restaurant_id')))
                ->pluck('restaurant_id')
                ->all() : [],
            'filters' => $filters,
            'selectedGenres' => $selectedGenres,
            'sorts' => RestaurantIndexRequest::SORTS,
            'priceOptions' => Restaurant::PRICE_OPTIONS,
        ]);
    }

    /**
     * 店舗登録画面を表示する
     */
    public function create(): View
    {
        $genres = Genre::orderBy('display_order')->get();

        return view('restaurants.create', compact('genres'));
    }

    /**
     * 店舗情報を登録する
     */
    public function store(StoreRestaurantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['food_images']);
        $photos = [];
        if ($request->hasFile('store_image')) {
            $photos['store_image'] = $request->file('store_image');
        }
        foreach ($request->file('food_images', []) as $index => $photo) {
            $photos['food_image_'.($index + 1)] = $photo;
        }

        $saved = [];
        try {
            foreach ($photos as $column => $photo) {
                $saved[$column] = $this->storePhoto($photo);
            }

            $restaurant = new Restaurant(array_replace($data, $saved));
            $restaurant->created_by = $request->user()->id;
            if (! $restaurant->saveOrFail()) {
                throw new RuntimeException('店舗情報を登録できませんでした。');
            }
        } catch (Throwable $exception) {
            if ($saved !== [] && ! Storage::disk('public')->delete(array_values($saved))) {
                report(new RuntimeException('登録失敗後の店舗写真を削除できませんでした。'));
            }
            throw $exception;
        }

        return redirect()
            ->route('home')
            ->with('success', '店舗情報を登録しました。');
    }

    /**
     * 店舗情報編集画面を表示する
     */
    public function edit(Request $request, Restaurant $restaurant): View
    {
        $user = $request->user();

        // 管理者、または初期設定が完了した登録者本人か確認
        abort_unless(
            $user->role === 'admin'
                || (
                    $user->is_initial_setup_completed
                    && (int) $restaurant->created_by === (int) $user->id
                ),
            403
        );

        // ジャンル一覧を取得
        $genres = Genre::orderBy('display_order')->get();

        // 管理者かどうか
        $isAdmin = $user->role === 'admin';

        return view('restaurants.edit', compact(
            'restaurant',
            'genres',
            'isAdmin'
        ));
    }

    /**
     * 店舗情報を更新する
     */
    public function update(
        UpdateRestaurantRequest $request,
        Restaurant $restaurant
    ): RedirectResponse {
        $user = $request->user();

        // 管理者、または初期設定が完了した登録者本人か確認
        abort_unless(
            $user->role === 'admin'
                || (
                    $user->is_initial_setup_completed
                    && (int) $restaurant->created_by === (int) $user->id
                ),
            403
        );

        $data = $request->validated();
        $newStoreImage = $request->file('store_image');
        $newFoodImages = $request->file('food_images', []);
        $removeStoreImage = $request->boolean('remove_store_image');
        $removeFoodImages = array_map('intval', $data['remove_food_images'] ?? []);
        unset($data['store_image'], $data['food_images'], $data['remove_store_image'], $data['remove_food_images']);

        if ($user->role !== 'admin') {
            unset($data['is_healthy_lunch_eligible']);
        }

        $saved = [];
        try {
            $retired = DB::transaction(function () use (
                $restaurant, $data, $newStoreImage, $newFoodImages, $removeStoreImage, $removeFoodImages, &$saved,
            ): array {
                $current = Restaurant::query()->lockForUpdate()->findOrFail($restaurant->getKey());
                $oldFoodImages = [];
                foreach (range(1, 5) as $slot) {
                    $oldFoodImages[$slot] = $current->{"food_image_{$slot}"};
                }

                $oldStoreImage = $current->store_image;
                $storeImage = $removeStoreImage ? null : $oldStoreImage;
                $foodImages = array_values(array_filter(array_diff_key($oldFoodImages, array_flip($removeFoodImages))));
                if (count($foodImages) + count($newFoodImages) > 5) {
                    throw ValidationException::withMessages(['food_images' => '料理写真は合計5枚まで登録できます。']);
                }

                if ($newStoreImage !== null) {
                    $saved[] = $storeImage = $this->storePhoto($newStoreImage);
                }
                foreach ($newFoodImages as $photo) {
                    $saved[] = $foodImages[] = $this->storePhoto($photo);
                }

                $current->fill($data);
                $current->store_image = $storeImage;
                if ($newFoodImages !== [] || $removeFoodImages !== []) {
                    foreach (range(1, 5) as $slot) {
                        $current->{"food_image_{$slot}"} = $foodImages[$slot - 1] ?? null;
                    }
                }
                if (! $current->save()) {
                    throw new RuntimeException('店舗情報を更新できませんでした。');
                }

                $original = array_filter([$oldStoreImage, ...array_values($oldFoodImages)]);
                $remaining = array_filter([$storeImage, ...$foodImages]);

                return array_values(array_unique(array_diff($original, $remaining)));
            });
        } catch (Throwable $exception) {
            if ($saved !== [] && ! Storage::disk('public')->delete($saved)) {
                report(new RuntimeException('更新失敗後の店舗写真を削除できませんでした。'));
            }
            throw $exception;
        }

        // 旧データで同じファイルを共有している店舗があっても、参照中は削除しない。
        $unreferenced = array_filter($retired, fn (string $path): bool => ! Restaurant::withTrashed()
            ->whereAny(['store_image', 'food_image_1', 'food_image_2', 'food_image_3', 'food_image_4', 'food_image_5'], '=', $path)
            ->exists());
        if ($unreferenced !== [] && ! Storage::disk('public')->delete(array_values($unreferenced))) {
            report(new RuntimeException('差し替え後に不要になった店舗写真を削除できませんでした。'));
        }

        return redirect()
            ->route('home')
            ->with('success', '店舗情報を更新しました。');
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $path = $photo->store('restaurants', 'public');
        if ($path === false) {
            throw new RuntimeException('店舗の写真を保存できませんでした。');
        }

        return $path;
    }

    /**
     * 店舗情報を削除する
     */
    public function destroy(
        Request $request,
        Restaurant $restaurant
    ): RedirectResponse {
        $user = $request->user();

        // 管理者、または初期設定が完了した登録者本人か確認
        abort_unless(
            $user->role === 'admin'
                || (
                    $user->is_initial_setup_completed
                    && (int) $restaurant->created_by === (int) $user->id
                ),
            403
        );

        // 店舗を論理削除
        $restaurant->delete();

        return redirect()
            ->route('home')
            ->with('success', '店舗情報を削除しました。');
    }
}
