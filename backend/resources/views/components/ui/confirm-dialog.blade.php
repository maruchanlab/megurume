@props(['title', 'headingId', 'closeAction'])

<x-ui.dialog :aria-labelledby="$headingId" :id="$attributes->get('id')">
    <header class="mb-4 flex items-center justify-between gap-3 border-b border-stone-200 pb-3">
        <h2 id="{{ $headingId }}" class="text-lg font-semibold">{{ $title }}</h2>
        <x-ui.button variant="secondary" class="size-11 shrink-0 px-0" aria-label="閉じる" :onclick="$closeAction">×</x-ui.button>
    </header>
    <div class="space-y-3">{{ $slot }}</div>
</x-ui.dialog>
