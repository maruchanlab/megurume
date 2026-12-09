<dialog id="review-delete-modal-{{ $deleteReview->id }}"
    aria-labelledby="review-delete-title-{{ $deleteReview->id }}"
    class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6">

    <div class="mb-4 flex items-center justify-between gap-4">

        <h2 id="review-delete-title-{{ $deleteReview->id }}"
            class="text-xl font-semibold">
            口コミ削除確認
        </h2>

        <form method="dialog">
            <x-ui.button type="submit" variant="secondary" class="size-11"
                aria-label="削除確認画面を閉じる">
                ×
            </x-ui.button>
        </form>

    </div>

    <div class="space-y-4">
        <div class="rounded-md border border-stone-200 bg-stone-50 p-4">
            <p class="text-amber-600">
                @for ($i = 1; $i <= 5; $i++)
                    {{ $i <= $deleteReview->rating ? '★' : '☆' }}
                @endfor
            </p>
            @if ($deleteReview->comment)
                <p class="mt-2 whitespace-pre-wrap wrap-anywhere text-sm">{{ $deleteReview->comment }}</p>
            @endif
        </div>

        <p class="text-sm text-stone-800">この口コミを削除しますか？</p>
    </div>

    <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
        <form method="dialog">
            <x-ui.button type="submit" variant="secondary">キャンセル</x-ui.button>
        </form>

        <form method="POST"
            action="{{ route('restaurants.reviews.destroy', [$restaurant, $deleteReview]) }}">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="danger">
                削除
            </x-ui.button>
        </form>
    </div>

</dialog>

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