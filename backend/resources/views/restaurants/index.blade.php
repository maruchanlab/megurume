<x-layouts.app :title="$isEmployee ? 'ホーム' : '管理者ホーム'">
    <main class="mx-auto max-w-7xl space-y-8 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">{{ $isEmployee ? 'ホーム' : '管理者ホーム' }}</h1>
            @if ($isEmployee)
                <x-ui.button :href="route('restaurants.create')">店舗登録</x-ui.button>
            @endif
        </div>

        @if (session('success'))
            <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
        @endif

        @if ($recommendations->isNotEmpty())
            <section data-recommendations aria-labelledby="recommendations-heading">
                <h2 id="recommendations-heading" class="mb-3 text-lg font-semibold">今日のおすすめ</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($recommendations as $recommendation)
                        <x-restaurant-card :restaurant="$recommendation->restaurant" :genre-names="$genreNames"
                            :is-favorite="in_array($recommendation->restaurant_id, $favoriteIds, true)" />
                    @endforeach
                </div>
            </section>
        @endif

        <section id="restaurant-list" aria-labelledby="restaurants-heading" class="space-y-4">
            <h2 id="restaurants-heading" class="text-lg font-semibold">店舗一覧</h2>
            <x-ui.panel>
                <form id="restaurant-filters" method="GET" action="{{ $listUrl }}" class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                        <x-ui.input label="店舗名" id="restaurant-keyword" name="keyword" type="search"
                            :value="old('keyword', $filters['keyword'] ?? '')" maxlength="150" />
                        <x-ui.button type="submit">検索</x-ui.button>
                    </div>

                    @php
                        $selectedGenreIds = array_map('intval', old('genres', $selectedGenres ?? []));
                        if (old('genre') !== null && old('genre') !== '') {
                            $selectedGenreIds[] = (int) old('genre');
                        }
                        $hasActiveFilters = collect($filters)
                            ->except('keyword')
                            ->filter(fn ($value) => $value !== null && $value !== '' && $value !== [])
                            ->isNotEmpty() || $selectedGenreIds !== [] || $errors->any();
                    @endphp
                    <details @if ($hasActiveFilters) open @endif>
                        <summary class="w-fit cursor-pointer rounded-md text-sm font-semibold text-stone-800
                            focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-amber-800">絞り込み</summary>
                        <fieldset class="mt-3 space-y-2">
                            <legend class="text-sm font-semibold text-stone-800">ジャンル（複数選択可）</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($genres as $genre)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" name="genres[]" value="{{ $genre->id }}" class="peer sr-only"
                                            @checked(in_array($genre->id, $selectedGenreIds, true))>
                                        <span class="inline-flex min-h-9 items-center rounded-full border border-stone-300 bg-white px-3.5 py-1.5 text-sm font-medium text-stone-800 transition-colors hover:bg-stone-100 peer-checked:border-amber-700 peer-checked:bg-amber-50 peer-checked:font-semibold peer-checked:text-amber-950 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-amber-800">
                                            {{ $genre->name }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            @foreach (['price_from' => '下限', 'price_to' => '上限'] as $field => $label)
                                <label for="{{ $field }}" class="grid gap-1.5 text-sm font-semibold">
                                    価格帯（{{ $label }}）
                                    <select id="{{ $field }}" name="{{ $field }}"
                                        class="min-h-11 rounded-md border border-stone-400 bg-white px-3 font-normal focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800">
                                        <option value="">指定なし</option>
                                        @foreach ($priceOptions as $price)
                                            <option value="{{ $price }}" @selected((int) old($field, $filters[$field] ?? 0) === $price)>{{ number_format($price) }}円</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endforeach
                            <label for="restaurant-sort" class="grid gap-1.5 text-sm font-semibold">
                                並び替え
                                <select id="restaurant-sort" name="sort"
                                    class="min-h-11 rounded-md border border-stone-400 bg-white px-3 font-normal focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800">
                                    @foreach ($sorts as $value => $label)
                                        <option value="{{ $value }}" @selected(old('sort', $filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <div class="mt-3 flex flex-wrap items-end gap-x-6 gap-y-2 text-sm">
                            <label for="healthy-lunch" class="grid gap-1.5 font-semibold">
                                健康ランチ手当
                                <select id="healthy-lunch" name="healthy_lunch"
                                    class="min-h-11 rounded-md border border-stone-400 bg-white px-3 font-normal">
                                    @foreach (['' => 'すべて', '1' => '対象', '0' => '対象外'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('healthy_lunch', $filters['healthy_lunch'] ?? '') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if ($isEmployee)
                                <label class="flex min-h-9 items-center gap-2">
                                    <input class="size-4 accent-stone-800" type="checkbox" name="favorite"
                                        value="1" @checked(old('favorite', $filters['favorite'] ?? false))>
                                    お気に入りのみ
                                </label>
                            @else
                                <label class="flex min-h-9 items-center gap-2">
                                    <input class="size-4 accent-stone-800" type="checkbox" name="deleted"
                                        value="1" @checked($filters['deleted'] ?? false)>
                                    削除済み店舗のみ
                                </label>
                            @endif
                        </div>
                    </details>

                    <x-ui.button variant="secondary" :href="$listUrl">検索・絞り込み解除</x-ui.button>
                    <div id="restaurant-search-error" role="alert" class="text-sm text-red-800" @if (! $errors->any()) hidden @endif>
                        {{ implode(' ', $errors->all()) }}
                    </div>
                </form>
            </x-ui.panel>

            <div id="restaurant-results" class="space-y-4">
                <p role="status" class="text-sm text-stone-600">{{ $restaurants->total() }}件</p>
                @if ($restaurants->isNotEmpty())
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($restaurants as $restaurant)
                            <x-restaurant-card :restaurant="$restaurant" :genre-names="$genreNames"
                                :is-favorite="in_array($restaurant->id, $favoriteIds, true)" />
                        @endforeach
                    </div>
                    {{ $restaurants->links('restaurants.pagination') }}
                @else
                    <p class="rounded-md border border-stone-300 bg-white p-5 text-stone-700">条件に合う店舗がありません。</p>
                @endif
            </div>
        </section>
    </main>

    @push('scripts')
        <script src="{{ asset('js/restaurant-search.js') }}" defer></script>
    @endpush
</x-layouts.app>
