<dialog id="review-edit-modal"
    aria-labelledby="review-edit-title"
    @if ($errors->getBag('reviewUpdate')->any()) data-reopen @endif
    class="m-auto w-[90%] max-w-lg rounded-md border border-stone-300 bg-white p-6 backdrop:bg-stone-900/40">

    <div class="flex items-center justify-between mb-5">

        <h2 id="review-edit-title" class="text-xl font-bold">
            口コミ編集
        </h2>

        <form method="dialog">
            <x-ui.button type="submit" variant="secondary"
                aria-label="口コミ編集画面を閉じる">
                ×
            </x-ui.button>
        </form>

    </div>

    <form method="POST"
        action="{{ route('restaurants.reviews.update', [$restaurant, $myReview]) }}"
        class="space-y-4">

        @csrf
        @method('PATCH')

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
                        @checked((int) ($errors->getBag('reviewUpdate')->any() ? old('rating', $myReview->rating) : $myReview->rating) === $i)>

                    <span data-rating="{{ $i }}"
                        class="text-3xl text-amber-500 peer-focus-visible:outline">
                        ☆
                    </span>

                    </label>
                    @endfor

            </div>

            @error('rating', 'reviewUpdate')
            <p class="text-sm text-red-600">
                {{ $message }}
            </p>
            @enderror

        </fieldset>

        {{-- コメント --}}
        <div>

            <label for="review-edit-comment" class="font-bold">
                コメント
            </label>

            <textarea id="review-edit-comment"
                name="comment"
                rows="5"
                maxlength="500"
                class="mt-2 w-full rounded-md border border-stone-300 p-3">{{ $errors->getBag('reviewUpdate')->any() ? old('comment', $myReview->comment) : $myReview->comment }}</textarea>

            @error('comment', 'reviewUpdate')
            <p class="text-sm text-red-600">
                {{ $message }}
            </p>
            @enderror

        </div>

        {{-- 完了・削除ボタン --}}
        <div class="flex justify-center gap-4">

            <x-ui.button type="submit">
                完了
            </x-ui.button>

            <x-ui.button type="button"
                variant="danger"
                data-review-delete-open="review-delete-modal-{{ $myReview->id }}">
                削除
            </x-ui.button>

        </div>

    </form>
    @include('restaurants.review-delete-modal', [
    'deleteReview' => $myReview
    ])

</dialog>

@push('scripts')
<script>
    (() => {
        const modal = document.getElementById('review-edit-modal');
        const openButton = document.getElementById('open-review-edit');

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