@props(['restaurant', 'genreNames', 'isFavorite' => false])

@php
    $min = $restaurant->price_min;
    $max = $restaurant->price_max;
    $price = match (true) {
        $min !== null && $max !== null => '¥'.number_format($min).'〜¥'.number_format($max),
        $min !== null => '¥'.number_format($min).'〜',
        $max !== null => '〜¥'.number_format($max),
        default => '価格未設定',
    };
    $names = collect($restaurant->genreIds())->map(fn (int $id): ?string => $genreNames[$id] ?? null)->filter();
    $detailUrl = \Illuminate\Support\Facades\Route::has('restaurants.show')
        ? route('restaurants.show', $restaurant)
        : null;
@endphp

<article class="relative overflow-hidden rounded-md border border-stone-300 bg-white">
    @if ($restaurant->food_image_1)
        <img src="{{ asset('storage/'.ltrim($restaurant->food_image_1, '/')) }}" alt="{{ $restaurant->name }}の料理写真"
            class="aspect-video w-full border-b border-stone-200 object-cover" loading="lazy">
    @else
        <div class="grid aspect-video place-items-center border-b border-stone-200 bg-stone-100 text-sm text-stone-600">写真なし</div>
    @endif

    @if ($isFavorite)
        <span class="absolute right-2 top-2 rounded-md border border-amber-300 bg-white px-2 py-1 text-amber-800"
            role="img" aria-label="お気に入り">★</span>
    @endif

    <div class="space-y-2 p-4">
        <h3 class="wrap-anywhere font-semibold">
            @if ($detailUrl)
                <a href="{{ $detailUrl }}" class="rounded-sm underline-offset-4 hover:underline
                    after:absolute after:inset-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800">
                    {{ $restaurant->name }}
                </a>
            @else
                {{ $restaurant->name }}
            @endif
        </h3>
        @if ($restaurant->trashed())
            <div><x-ui.badge tone="neutral">削除済み店舗</x-ui.badge></div>
        @endif
        <p class="text-sm font-medium">{{ $price }}</p>
        <p class="text-sm text-stone-700">{{ $names->implode('・') }}</p>
        <p class="text-sm text-stone-700">
            @if ($restaurant->reviews_avg_rating !== null)
                評価 {{ number_format($restaurant->reviews_avg_rating, 1) }}
            @else
                評価なし
            @endif
        </p>
        @if ($restaurant->is_healthy_lunch_eligible)
            <div><x-ui.badge tone="success">健康ランチ手当あり</x-ui.badge></div>
        @endif
    </div>
</article>
