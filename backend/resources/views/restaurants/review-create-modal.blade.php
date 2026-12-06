<dialog id="review-create-modal"
    aria-labelledby="review-create-title"
    @if ($errors->getBag('reviewCreate')->any()) data-reopen @endif
    class="m-auto w-[90%] max-w-lg rounded-md border border-stone-300 bg-white p-6 backdrop:bg-stone-900/40">

    <div class="flex items-center justify-between mb-5">

        <h2 id="review-create-title" class="text-xl font-bold">
            口コミ登録
        </h2>

        <form method="dialog">
            <x-ui.button type="submit" variant="secondary"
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

            <legend class="font-bold">
                評価 <span class="text-red-600">*</span>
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
                            class="text-3xl text-amber-500 peer-focus-visible:outline">
                            ☆
                        </span>

                    </label>
                @endfor

            </div>

            @error('rating', 'reviewCreate')
                <p class="text-sm text-red-600">
                    {{ $message }}
                </p>
            @enderror

        </fieldset>

        {{-- コメント --}}
        <div>

            <label for="review-comment" class="font-bold">
                コメント
            </label>

            <textarea id="review-comment"
                name="comment"
                rows="5"
                maxlength="500"
                class="mt-2 w-full rounded-md border border-stone-300 p-3">{{ old('comment') }}</textarea>

            @error('comment', 'reviewCreate')
                <p class="text-sm text-red-600">
                    {{ $message }}
                </p>
            @enderror

        </div>

        {{-- 登録ボタン --}}
        <div class="flex justify-center">

            <x-ui.button type="submit">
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