<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Restaurant;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestaurantDetailController extends Controller
{
    public function show(Request $request, Restaurant $restaurant)
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        abort_if($restaurant->trashed() && ! $isAdmin, 404);

        $showDeletedReviews = $isAdmin && $request->boolean('show_deleted_reviews');

        abort_unless(
            in_array($user->role, ['employee', 'admin'], true),
            403
        );

        if (
            $user->role === 'employee'
            && ! $user->is_initial_setup_completed
        ) {
            return redirect()->route('initial-setup');
        }

        $genreIds = [
            $restaurant->genre_id_1,
            $restaurant->genre_id_2,
            $restaurant->genre_id_3,
            $restaurant->genre_id_4,
            $restaurant->genre_id_5,
        ];

        $genres = Genre::whereIn('id', array_filter($genreIds))
            ->orderBy('display_order')
            ->pluck('name');

        $foodImages = array_filter([
            $restaurant->food_image_1,
            $restaurant->food_image_2,
            $restaurant->food_image_3,
            $restaurant->food_image_4,
            $restaurant->food_image_5,
        ]);

        // 対象店舗の平均評価を取得
        $averageRating = Review::where('restaurant_id', $restaurant->id)
            ->avg('rating');

        // 対象店舗の口コミと投稿者情報を10件ずつ取得
        $reviews = Review::with('user')
            ->when($showDeletedReviews, fn ($query) => $query->onlyTrashed())
            ->where('restaurant_id', $restaurant->id)
            ->orderBy('id')
            ->paginate(10)->withQueryString();

        // 自分が登録した口コミを取得
        $myReview = Review::where('restaurant_id', $restaurant->id)
            ->where('user_id', $user->id)
            ->first();

        // お気に入り登録状態
        $isFavorite = DB::table('favorites')
            ->where('restaurant_id', $restaurant->id)
            ->where('user_id', $user->id)
            ->exists();

        // お気に入り登録人数
        $favoriteCount = DB::table('favorites')
            ->where('restaurant_id', $restaurant->id)
            ->count();

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'genres' => $genres,
            'foodImages' => $foodImages,
            'averageRating' => $averageRating,
            'reviews' => $reviews,
            'isAdmin' => $isAdmin,
            'showDeletedReviews' => $showDeletedReviews,
            'myReview' => $myReview,
            'isFavorite' => $isFavorite,
            'favoriteCount' => $favoriteCount,
        ]);
    }
}
