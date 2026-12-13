@props(['title', 'contentWidth' => null, 'showMenu' => true, 'showHeader' => true])

<x-layouts.app :title="$title" :show-menu="$showMenu" :show-header="$showHeader">
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        <x-ui.page-header :title="$title" :class="$contentWidth">{{ $actions ?? '' }}</x-ui.page-header>

        <div @class(['space-y-5', $contentWidth])>{{ $slot }}</div>
    </main>
</x-layouts.app>
