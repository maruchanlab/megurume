@props(['title'])

<header {{ $attributes->class("mb-6 flex flex-wrap items-center justify-between gap-x-5 gap-y-3 border-b border-stone-200 pb-4") }}>
    <x-ui.page-heading>{{ $title }}</x-ui.page-heading>

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</header>
