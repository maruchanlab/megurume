@props(['title'])

<x-ui.dialog id="detail-dialog" aria-labelledby="detail-dialog-title" width="max-w-3xl">
    <div class="mb-5 flex items-center justify-between gap-3">
        <h2 id="detail-dialog-title" class="text-xl font-semibold">{{ $title }}</h2>
        <form method="dialog">
            <x-ui.button type="submit" variant="secondary" class="size-11" aria-label="閉じる" autofocus>×</x-ui.button>
        </form>
    </div>
    <div data-detail-target></div>
</x-ui.dialog>

@push('scripts')
    <script src="{{ asset('js/detail-dialog.js') }}" defer></script>
@endpush
