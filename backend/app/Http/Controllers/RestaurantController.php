<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestaurantRequest;
use App\Http\Requests\UpdateRestaurantRequest;
use App\Models\Genre;
use App\Models\Restaurant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RestaurantController extends Controller
{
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
        // 入力内容を取得
        $data = $request->validated();

        // 店舗写真を保存
        if ($request->hasFile('store_image')) {
            $data['store_image'] = $request->file('store_image')
                ->store('restaurants', 'public');
        }

        // 料理写真を取得
        $foodImages = $request->file('food_images', []);

        // 料理写真の配列を登録データから除外
        unset($data['food_images']);

        // 料理写真を1枚ずつ保存
        foreach ($foodImages as $index => $image) {
            $column = 'food_image_'.($index + 1);

            $data[$column] = $image->store(
                'restaurants',
                'public'
            );
        }

        // 店舗情報を登録
        $restaurant = new Restaurant($data);
        $restaurant->created_by = $request->user()->id;
        $restaurant->save();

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

        // 管理者または店舗を登録した社員本人か確認
        abort_unless(
            $user->role === 'admin'
            || (int) $restaurant->created_by === (int) $user->id,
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

        // 管理者または店舗を登録した社員本人か確認
        abort_unless(
            $user->role === 'admin'
            || (int) $restaurant->created_by === (int) $user->id,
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
        $oldFoodImagePaths = array_filter($oldFoodImages);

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
        } catch (\Throwable $e) {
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

        // 管理者または店舗を登録した社員本人か確認
        abort_unless(
            $user->role === 'admin'
            || (int) $restaurant->created_by === (int) $user->id,
            403
        );

        // 店舗を論理削除
        $restaurant->delete();

        return redirect()
            ->route('home')
            ->with('success', '店舗情報を削除しました。');
    }

}
