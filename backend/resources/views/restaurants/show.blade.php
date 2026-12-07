<x-layouts.app title="店舗情報詳細">

    <main class="max-w-6xl mx-auto px-6 py-4">

        {{-- 戻るボタン --}}
        <a href="{{ route('home') }}"
            class="inline-block rounded-lg border border-stone-300 px-4 py-2">
            ← 戻る
        </a>

        {{-- 画面タイトル --}}
        <h1 class="text-xl font-bold text-center my-6">
            店舗情報詳細画面
        </h1>

        {{-- 店舗名・店舗編集ボタン --}}

        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold">
                {{ $restaurant->name }}
            </h2>

            @if (auth()->user()->role === 'admin'
            || (int) $restaurant->created_by === (int) auth()->id())

            @if (\Illuminate\Support\Facades\Route::has('restaurants.edit'))

            <x-ui.button
                :href="route('restaurants.edit', $restaurant)"
                variant="secondary">
                店舗編集
            </x-ui.button>

            @else

            <x-ui.button variant="secondary" disabled>
                店舗編集
            </x-ui.button>

            @endif

            @endif
        </div>


        {{-- 店舗写真・料理写真 --}}
        <div class="grid grid-cols-2 gap-6 mb-6">

            {{-- 店舗写真 --}}
            <div class="flex flex-col items-center justify-center">

                @if ($restaurant->store_image)
                <img
                    src="{{ asset('storage/' . $restaurant->store_image) }}"
                    alt="店舗写真"
                    class="w-full h-48 object-contain">
                @else
                <div class="h-48 flex items-center justify-center">
                    <span class="text-stone-400">PHOTO</span>
                </div>
                @endif

                <p>店舗写真</p>

            </div>

            {{-- 料理写真 --}}
            <div class="flex flex-col items-center justify-center">

                @if (count($foodImages) > 0)
                <div class="flex flex-wrap justify-center gap-2">

                    @foreach ($foodImages as $foodImage)
                    <img
                        src="{{ asset('storage/' . $foodImage) }}"
                        alt="料理写真"
                        class="w-32 h-32 object-contain">
                    @endforeach

                </div>
                @else
                <div class="h-48 flex items-center justify-center">
                    <span class="text-stone-400">PHOTO</span>
                </div>
                @endif

                <p>料理写真</p>

            </div>

        </div>


        {{-- 店舗基本情報 --}}
        <div class="space-y-2 mb-6">

            <p>住所：{{ $restaurant->address }}</p>

            <p>店休日：{{ $restaurant->closed_days ?? '未設定' }}</p>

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

            <p>価格帯：{{ $price }}</p>
            <p>ジャンル：{{ $genres->implode('、') }}</p>

            <p>
                健康ランチ手当対象：
                {{ $restaurant->is_healthy_lunch_eligible ? '有' : '無' }}
            </p>
            {{-- 平均評価 --}}
            <div class="flex items-center gap-2">
                <span>評価：</span>

                @if ($averageRating !== null)
                <span class="inline-flex text-xl leading-none" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        @php
                        $fill = max(0, min(1, round($averageRating, 1) - ($i - 1))) * 100;
                        @endphp

                        <span class="relative inline-block">
                        <span class="text-amber-500">☆</span>
                        <span class="absolute inset-0 overflow-hidden whitespace-nowrap text-amber-500"
                            style="width: {{ $fill }}%;">★</span>
                </span>
                @endfor
                </span>

                <span>{{ number_format($averageRating, 1) }}</span>
                @else
                <span>評価なし</span>
                @endif
            </div>

        </div>


        {{-- お気に入り・領収書提出の表示領域 --}}
        <div class="border-y border-stone-200 py-4">

            @if (auth()->user()->role === 'employee')

            <div class="flex items-center gap-3">

                @if ($isFavorite)

                <form method="POST"
                    action="{{ route('restaurants.favorite.destroy', $restaurant) }}">

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                        class="border border-stone-300 rounded-lg px-4 py-2">
                        お気に入り解除
                    </button>

                </form>

                @else

                <form method="POST"
                    action="{{ route('restaurants.favorite.store', $restaurant) }}">

                    @csrf

                    <button type="submit"
                        class="border border-stone-300 rounded-lg px-4 py-2">
                        お気に入り登録
                    </button>

                </form>

                @endif

                <p>登録人数：{{ $favoriteCount }}人</p>
                {{-- 領収書提出ボタン --}}
                @if ($restaurant->is_healthy_lunch_eligible)

                @if (\Illuminate\Support\Facades\Route::has('receipts.create'))

                <x-ui.button
                    class="ml-auto"
                    :href="route('receipts.create', ['restaurant_id' => $restaurant->id])">
                    領収書提出
                </x-ui.button>

                @else

                <x-ui.button class="ml-auto" disabled>
                    領収書提出
                </x-ui.button>

                @endif

                @endif

            </div>

            @endif

        </div>



        {{-- 口コミ表示領域 --}}
        <section class="mt-6">

            <h2 class="text-lg font-bold mb-3">
                口コミ
            </h2>

            @if (auth()->user()->role === 'employee')

            @if ($myReview === null)

            <x-ui.button id="open-review-create" class="mb-4">
                口コミ登録
            </x-ui.button>

            @include('restaurants.review-create-modal')

            @else

            @if ($errors->getBag('reviewCreate')->any())
            <p role="alert" class="mb-4 text-sm text-red-600">
                この店舗には既に口コミを登録しています。
            </p>
            @endif

            <x-ui.button id="open-review-edit" class="mb-4">
                口コミ編集
            </x-ui.button>

            @include('restaurants.review-edit-modal')

            @endif

            @endif

            @forelse ($reviews as $review)

            <div class="border border-stone-200 rounded-lg p-4 mb-3">

                {{-- ユーザー名 --}}
                <p class="font-bold">
                    @if (!$review->user || $review->user->trashed())
                    削除済みユーザー
                    @else
                    {{ $review->user->username ?? 'ユーザー名未設定' }}
                    @endif
                </p>

                {{-- 星評価 --}}
                <p class="text-amber-500">
                    @for ($i = 1; $i <= 5; $i++)
                        {{ $i <= $review->rating ? '★' : '☆' }}
                        @endfor
                        </p>

                        {{-- 口コミ内容 --}}
                        <p class="mt-2 whitespace-pre-wrap break-words">{{ $review->comment }}</p>
                        {{-- 管理者用口コミ削除ボタン --}}
                        @if (auth()->user()->role === 'admin')

                        <div class="flex justify-end mt-3">

                            <x-ui.button type="button"
                                variant="danger"
                                data-review-delete-open="review-delete-modal-{{ $review->id }}">
                                削除
                            </x-ui.button>

                        </div>

                        @include('restaurants.review-delete-modal', [
                        'deleteReview' => $review
                        ])

                        @endif
            </div>

            @empty

            <p>口コミはありません。</p>

            @endforelse

            {{-- 口コミのページ切替 --}}
            {{ $reviews->links() }}

        </section>



    </main>

</x-layouts.app>