<dialog id="review-create-modal"
    aria-labelledby="review-create-title"
    @if ($errors->getBag('reviewCreate')->any()) data-reopen @endif
    class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-lg overflow-y-auto rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6">

    <div class="mb-5 flex items-center justify-between gap-4">

        <h2 id="review-create-title" class="text-xl font-semibold">
            口コミ登録
        </h2>

        <form method="dialog">
            <x-ui.button type="submit" variant="secondary" class="size-11"
                aria-label="口コミ登録画面を閉じる">
                ×
            </x-ui.button>
        </form>

    </div>

    <form method="POST"
        action="{{ route('restaurants.reviews.store', $restaurant) }}"
        class="space-y-4">

        @csrf

        {{-- 星評価 --}}
        <fieldset>

            <legend class="text-sm font-semibold text-stone-800">
                評価 <span class="text-red-700">*</span>
            </legend>

            <div class="flex justify-center gap-3 py-3">

                @for ($i = 1; $i <= 5; $i++)
                    <label class="cursor-pointer">

                        <input type="radio"
                            name="rating"
                            value="{{ $i }}"
                            class="sr-only peer"
                            aria-label="星{{ $i }}個"
                            @checked((int) old('rating') === $i)>

                        <span data-rating="{{ $i }}"
                            class="rounded-sm text-3xl text-amber-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-amber-800">
                            ☆
                        </span>

                    </label>
                @endfor

            </div>

            @error('rating', 'reviewCreate')
                <p class="text-sm text-red-800" role="alert">
                    {{ $message }}
                </p>
            @enderror

        </fieldset>

        {{-- コメント --}}
        <div class="space-y-1.5">

            <label for="review-comment" class="block text-sm font-semibold text-stone-800">
                コメント
            </label>

            <textarea id="review-comment"
                name="comment"
                rows="5"
                maxlength="500"
                class="block w-full rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800">{{ old('comment') }}</textarea>

            @error('comment', 'reviewCreate')
                <p class="text-sm text-red-800" role="alert">
                    {{ $message }}
                </p>
            @enderror

        </div>

        {{-- 登録ボタン --}}
        <div class="flex justify-end border-t border-stone-200 pt-4">

            <x-ui.button type="submit" class="w-full sm:w-auto">
                登録
            </x-ui.button>

        </div>

    </form>

</dialog>

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('review-create-modal');
            const openButton = document.getElementById('open-review-create');

            if (!modal || !openButton) {
                return;
            }

            const inputs = modal.querySelectorAll('input[name="rating"]');
            const stars = modal.querySelectorAll('[data-rating]');

            function updateStars() {
                const selected = modal.querySelector(
                    'input[name="rating"]:checked'
                );

                const rating = selected ? Number(selected.value) : 0;

                stars.forEach(star => {
                    star.textContent =
                        Number(star.dataset.rating) <= rating ? '★' : '☆';
                });
            }

            openButton.addEventListener('click', () => {
                modal.showModal();
            });

            inputs.forEach(input => {
                input.addEventListener('change', updateStars);
            });

            updateStars();

            if (modal.hasAttribute('data-reopen')) {
                modal.showModal();
            }
        })();
    </script>
@endpush