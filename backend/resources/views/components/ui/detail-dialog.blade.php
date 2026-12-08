@props(['title'])

<dialog id="detail-dialog" aria-labelledby="detail-dialog-title"
    class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-3xl overflow-y-auto rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6">
    <div class="mb-5 flex items-center justify-between gap-3">
        <h2 id="detail-dialog-title" class="text-xl font-semibold">{{ $title }}</h2>
        <form method="dialog">
            <x-ui.button type="submit" variant="secondary" class="size-11" aria-label="閉じる" autofocus>×</x-ui.button>
        </form>
    </div>
    <div data-detail-target></div>
</dialog>

@push('scripts')
    <script src="{{ asset('js/detail-dialog.js') }}" defer></script>
@endpush
