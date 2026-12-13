@props(['title'])

<x-layouts.app :title="$title" :show-header="false">
    <main class="mx-auto max-w-md px-4 py-10 sm:py-20">
        <p class="mb-3 text-sm font-semibold text-stone-700">メグルメ</p>
        <x-ui.page-header :title="$title" />
        <x-ui.panel>
            <div class="space-y-5">{{ $slot }}</div>
        </x-ui.panel>
    </main>
</x-layouts.app>
