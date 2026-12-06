<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\Restaurant;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(
        StoreReviewRequest $request,
        Restaurant $restaurant
    ): RedirectResponse {
        $user = $request->user();
        $validated = $request->validated();

        $registered = DB::transaction(function () use (
            $user, $restaurant, $validated
        ) {
            // 同時登録による重複を防止する
            Restaurant::whereKey($restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $exists = Review::where('restaurant_id', $restaurant->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($exists) {
                return false;
            }

            $review = new Review;
            $review->restaurant_id = $restaurant->id;
            $review->user_id = $user->id;
            $review->rating = $validated['rating'];
            $review->comment = $validated['comment'] ?? null;
            $review->save();

            return true;
        });

        if (! $registered) {
            return redirect()
                ->route('restaurants.show', $restaurant)
                ->withErrors([
                    'rating' => 'この店舗には既に口コミを登録しています。',
                ], 'reviewCreate')
                ->withInput();
        }

        return redirect()->route('restaurants.show', $restaurant);
    }
        public function update(
        UpdateReviewRequest $request,
        Restaurant $restaurant,
        Review $review
    ): RedirectResponse {
        $validated = $request->validated();

        $review->rating = $validated['rating'];
        $review->comment = $validated['comment'] ?? null;
        $review->save();

        return redirect()->route('restaurants.show', $restaurant);
    }
        public function destroy(
        Request $request,
        Restaurant $restaurant,
        Review $review
    ): RedirectResponse {
        $user = $request->user();

        // 対象店舗の口コミであることを確認
        abort_unless(
            (int) $review->restaurant_id === (int) $restaurant->id,
            404
        );

        // 投稿者本人または管理者のみ削除可能
        abort_unless(
            $user->role === 'admin'
            || (
                $user->role === 'employee'
                && $user->is_initial_setup_completed
                && (int) $review->user_id === (int) $user->id
            ),
            403
        );

        $review->delete();

        return redirect()->route('restaurants.show', $restaurant);
    }
}