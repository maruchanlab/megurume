<x-layouts.app title="提出領収書確認">
    <main class="mx-auto max-w-3xl space-y-5 px-4 py-8 sm:px-6 sm:py-12">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <x-ui.page-heading>提出領収書確認</x-ui.page-heading>
            <x-ui.button variant="secondary" :href="route('receipts.index')">一覧へ戻る</x-ui.button>
        </div>
        <section data-detail-content>
            <x-ui.panel>
                @include('receipts.fields')
            </x-ui.panel>
        </section>
    </main>
</x-layouts.app>
