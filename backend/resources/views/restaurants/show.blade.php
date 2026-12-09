<x-layouts.app title="店舗情報詳細">
    @php
        $min = $restaurant->price_min;
        $max = $restaurant->price_max;
        $price = match (true) {
            $min !== null && $max !== null => '¥'.number_format($min).'〜¥'.number_format($max),
            $min !== null => '¥'.number_format($min).'〜',
            $max !== null => '〜¥'.number_format($max),
            default => '未設定',
        };
    @endphp

    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">店舗情報詳細</h1>
            <x-ui.button variant="secondary" :href="route('home', $restaurant->trashed() ? ['deleted' => 1] : [])">一覧へ戻る</x-ui.button>
        </div>

        @if ($restaurant->trashed())
            <x-ui.alert>削除済みの店舗です。</x-ui.alert>
        @endif

        <x-ui.panel class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="min-w-0 wrap-anywhere text-xl font-semibold">{{ $restaurant->name }}</h2>
                @if (! $restaurant->trashed() && ($isAdmin || (int) $restaurant->created_by === (int) auth()->id()))
                    <x-ui.button variant="secondary" :href="route('restaurants.edit', $restaurant)">店舗編集</x-ui.button>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <figure class="space-y-2">
                    <figcaption class="text-sm font-semibold text-stone-700">店舗写真</figcaption>
                    @if ($restaurant->store_image)
                        <img src="{{ asset('storage/'.$restaurant->store_image) }}" alt="{{ $restaurant->name }}の店舗写真"
                            class="aspect-video w-full rounded-md border border-stone-200 bg-stone-50 object-contain">
                    @else
                        <div class="grid aspect-video place-items-center rounded-md border border-stone-200 bg-stone-50 text-sm text-stone-600">店舗写真なし</div>
                    @endif
                </figure>
                <figure class="space-y-2">
                    <figcaption class="text-sm font-semibold text-stone-700">料理写真</figcaption>
                    @if ($foodImages)
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($foodImages as $foodImage)
                                <img src="{{ asset('storage/'.$foodImage) }}" alt="{{ $restaurant->name }}の料理写真 {{ $loop->iteration }}"
                                    loading="lazy" class="aspect-square w-full rounded-md border border-stone-200 bg-stone-50 object-cover">
                            @endforeach
                        </div>
                    @else
                        <div class="grid aspect-video place-items-center rounded-md border border-stone-200 bg-stone-50 text-sm text-stone-600">料理写真なし</div>
                    @endif
                </figure>
            </div>

            <div class="grid gap-3 border-t border-stone-200 pt-4 text-sm text-stone-800 sm:grid-cols-2">
                <p class="wrap-anywhere">住所：{{ $restaurant->address }}</p>
                <p>電話番号：{{ $restaurant->phone_number ?? '未入力' }}</p>
                <p>店休日：{{ $restaurant->closed_days ?? '未設定' }}</p>
                <p>価格帯：{{ $price }}</p>
                <p class="wrap-anywhere">ジャンル：{{ $genres->implode('、') }}</p>
                <p class="flex flex-wrap items-center gap-2">
                    @if ($restaurant->is_healthy_lunch_eligible)
                        <x-ui.badge tone="success">健康ランチ手当対象：有</x-ui.badge>
                    @else
                        <x-ui.badge tone="neutral">健康ランチ手当対象：無</x-ui.badge>
                    @endif
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <span>評価：</span>
                    @if ($averageRating !== null)
                        <span class="inline-flex text-xl leading-none text-amber-600" aria-hidden="true">
                            @for ($i = 1; $i <= 5; $i++)
                                @php($fill = max(0, min(1, round($averageRating, 1) - ($i - 1))) * 100)
                                <span class="relative inline-block">
                                    ☆<span class="absolute inset-0 overflow-hidden whitespace-nowrap" style="width: {{ $fill }}%;">★</span>
                                </span>
                            @endfor
                        </span>
                        <span>{{ number_format($averageRating, 1) }}</span>
                    @else
                        <span>評価なし</span>
                    @endif
                </div>
            </div>

            @unless ($isAdmin)
                <div class="flex flex-wrap items-center gap-3 border-t border-stone-200 pt-4">
                    <form method="POST" action="{{ route($isFavorite ? 'restaurants.favorite.destroy' : 'restaurants.favorite.store', $restaurant) }}">
                        @csrf
                        @if ($isFavorite)
                            @method('DELETE')
                        @endif
                        <x-ui.button type="submit" variant="secondary">{{ $isFavorite ? 'お気に入り解除' : 'お気に入り登録' }}</x-ui.button>
                    </form>
                    <p class="text-sm text-stone-700">登録人数：{{ $favoriteCount }}人</p>
                    @if ($restaurant->is_healthy_lunch_eligible)
                        <x-ui.button class="sm:ml-auto"
                            :href="route('receipts.create', ['restaurant_id' => $restaurant->id])">領収書提出</x-ui.button>
                    @endif
                </div>
            @endunless
        </x-ui.panel>

        <section aria-labelledby="reviews-heading" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="reviews-heading" class="text-lg font-semibold">口コミ</h2>
                @if ($isAdmin)
                    <x-ui.button variant="secondary"
                        :href="route('restaurants.show', ['restaurant' => $restaurant, 'show_deleted_reviews' => $showDeletedReviews ? null : 1])">
                        {{ $showDeletedReviews ? '通常の口コミに戻る' : '削除済み口コミを表示' }}
                    </x-ui.button>
                @elseif ($myReview === null)
                    <x-ui.button id="open-review-create" aria-haspopup="dialog">口コミ登録</x-ui.button>
                    @include('restaurants.review-create-modal')
                @else
                    <x-ui.button id="open-review-edit" variant="secondary" aria-haspopup="dialog">口コミ編集</x-ui.button>
                    @include('restaurants.review-edit-modal')
                @endif
            </div>

            @if (! $isAdmin && $myReview !== null && $errors->getBag('reviewCreate')->any())
                <x-ui.alert tone="error">この店舗には既に口コミを登録しています。</x-ui.alert>
            @endif

            @forelse ($reviews as $review)
                <x-ui.panel class="space-y-2">
                    <p class="wrap-anywhere font-semibold">
                        @if (! $review->user || ($review->user->trashed() && ! $isAdmin))
                            削除済みユーザー
                        @else
                            {{ $review->user?->trashed() && ! $isAdmin ? '削除済みユーザー' : ($review->user?->username ?? 'ユーザー名未設定') }}
                            @if ($review->user->trashed())
                                <span class="ml-2 text-xs text-stone-600">削除済みユーザー</span>
                            @endif
                        @endif
                        @if ($review->trashed())
                            <span class="ml-2 text-xs text-stone-600">削除済み口コミ</span>
                        @endif
                    </p>
                    <p class="text-amber-700" aria-label="評価 {{ $review->rating }} / 5">
                        <span aria-hidden="true">
                            @for ($i = 1; $i <= 5; $i++)
                                {{ $i <= $review->rating ? '★' : '☆' }}
                            @endfor
                        </span>
                    </p>
                    <p class="whitespace-pre-wrap wrap-anywhere">{{ $review->comment }}</p>
                    @if ($isAdmin && ! $restaurant->trashed() && ! $review->trashed())
                        <div class="flex justify-end">
                            <x-ui.button variant="danger" aria-haspopup="dialog"
                                data-review-delete-open="review-delete-modal-{{ $review->id }}">削除</x-ui.button>
                        </div>
                        @include('restaurants.review-delete-modal', ['deleteReview' => $review])
                    @endif
                </x-ui.panel>
            @empty
                <x-ui.panel>{{ $showDeletedReviews ? '削除済みの口コミはありません。' : '口コミはありません。' }}</x-ui.panel>
            @endforelse
            {{ $reviews->links() }}
        </section>
    </main>
</x-layouts.app>
