<x-ui.dialog :id="'review-delete-modal-'.$deleteReview->id"
    :aria-labelledby="'review-delete-title-'.$deleteReview->id" width="max-w-md">

    <div class="flex items-center justify-between mb-5">

        <h2 id="review-delete-title-{{ $deleteReview->id }}"
            class="text-xl font-bold">
            口コミ削除確認
        </h2>

        <form method="dialog">
            <x-ui.button type="submit" variant="secondary"
                aria-label="削除確認画面を閉じる">
                ×
            </x-ui.button>
        </form>

    </div>

    <p class="text-center mb-6">
            <div class="rounded-md border border-stone-200 p-4 mb-4">

        <p class="text-amber-500">
            @for ($i = 1; $i <= 5; $i++)
                {{ $i <= $deleteReview->rating ? '★' : '☆' }}
            @endfor
        </p>

        <p class="mt-2 whitespace-pre-wrap break-words">{{ $deleteReview->comment }}</p>

    </div>
        この口コミを削除しますか？
    </p>

    <form method="POST"
        action="{{ route('restaurants.reviews.destroy', [$restaurant, $deleteReview]) }}">

        @csrf
        @method('DELETE')

        <div class="flex justify-center">
            <x-ui.button type="submit" variant="danger">
                削除
            </x-ui.button>
        </div>

    </form>

</x-ui.dialog>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-review-delete-open]')
                .forEach(button => {
                    button.addEventListener('click', () => {
                        const modal = document.getElementById(
                            button.dataset.reviewDeleteOpen
                        );

                        if (modal) {
                            modal.showModal();
                        }
                    });
                });
        </script>
    @endpush
@endonce