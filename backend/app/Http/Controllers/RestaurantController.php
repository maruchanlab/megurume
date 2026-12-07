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
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class RestaurantController extends Controller
{
    public function index(RestaurantIndexRequest $request): View
    {
        $user = $request->user();
        $isEmployee = $user->role === 'employee';

        $filters = $request->validated();
        $genres = Genre::orderBy('display_order')->get();

        $restaurants = Restaurant::query()
            ->withAvg('reviews', 'rating')
            ->when($filters['keyword'] ?? null, function (Builder $query, string $keyword): void {
                // %と_は検索文字として扱い、ワイルドカードにしない
                $escaped = preg_replace('/[!%_]/', '!$0', $keyword);
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when($filters['genre'] ?? null, function (Builder $query, int|string $genreId): void {
                $query->where(function (Builder $query) use ($genreId): void {
                    foreach (range(1, Restaurant::MAX_GENRES) as $number) {
                        $query->orWhere("genre_id_{$number}", $genreId);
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
            ->when($request->boolean('healthy_lunch'), fn (Builder $query) => $query->where('is_healthy_lunch_eligible', true))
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

        $recommendations = DailyRecommendation::todayFor($user);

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
                $path = $photo->store('restaurants', 'public');
                if ($path === false) {
                    throw new RuntimeException('店舗の写真を保存できませんでした。');
                }
                $saved[$column] = $path;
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

        // 入力内容を取得
        $data = $request->validated();

        // 画面制御用の値を除外
        $removeStoreImage = $request->boolean('remove_store_image');
        $removeFoodImages = $data['remove_food_images'] ?? [];
        $newFoodImages = $request->file('food_images', []);

        unset(
            $data['remove_store_image'],
            $data['remove_food_images'],
            $data['food_images']
        );

        // 健康ランチ手当は管理者だけ変更できる
        if ($user->role !== 'admin') {
            unset($data['is_healthy_lunch_eligible']);
        }

        // 既存の料理写真を取得
        $oldFoodImages = [];

        for ($i = 1; $i <= 5; $i++) {
            $oldFoodImages[$i] = $restaurant->{'food_image_'.$i};
        }

        // 削除前の写真パスを保存
        $oldFoodImagePaths = array_filter($oldFoodImages);

        // 削除指定された料理写真を除外
        foreach ($removeFoodImages as $index) {
            $oldFoodImages[(int) $index] = null;
        }

        // 残す写真を配列にする
        $foodImagePaths = array_values(
            array_filter($oldFoodImages)
        );

        // 新しい写真を追加した場合の枚数を確認
        if (count($foodImagePaths) + count($newFoodImages) > 5) {
            return back()
                ->withInput()
                ->withErrors([
                    'food_images' => '料理写真は合計5枚まで登録できます。',
                ]);
        }

        // 更新前の写真パスを保存
        $oldStoreImage = $restaurant->store_image;

        $newlyStoredFiles = [];

        // 店舗写真の削除・差し替え
        if ($removeStoreImage) {
            $data['store_image'] = null;
        }

        if ($request->hasFile('store_image')) {
            $path = $request->file('store_image')
                ->store('restaurants', 'public');

            $data['store_image'] = $path;
            $newlyStoredFiles[] = $path;
        }

        // 新しい料理写真を保存
        foreach ($newFoodImages as $image) {
            $path = $image->store('restaurants', 'public');

            $foodImagePaths[] = $path;
            $newlyStoredFiles[] = $path;
        }

        // 料理写真を5つのカラムに振り分け
        for ($i = 1; $i <= 5; $i++) {
            $data['food_image_'.$i] = $foodImagePaths[$i - 1] ?? null;
        }

        try {
            // 店舗情報を更新
            $restaurant->fill($data);
            $restaurant->save();
        } catch (Throwable $e) {
            // 更新に失敗した場合、新しく保存した写真を削除
            Storage::disk('public')->delete($newlyStoredFiles);

            throw $e;
        }

        // 更新成功後、不要になった店舗写真を削除
        if (
            $oldStoreImage
            && $oldStoreImage !== $restaurant->store_image
        ) {
            Storage::disk('public')->delete($oldStoreImage);
        }

        // 更新成功後、不要になった料理写真を削除
        $remainingFoodImages = array_filter($foodImagePaths);

        $deletedFoodImages = array_diff(
            $oldFoodImagePaths,
            $remainingFoodImages
        );

        foreach ($deletedFoodImages as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()
            ->route('home')
            ->with('success', '店舗情報を更新しました。');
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
