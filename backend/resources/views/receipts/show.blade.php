<x-layouts.page title="提出領収書確認" content-width="max-w-3xl">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('receipts.index')">一覧へ戻る</x-ui.button>
    </x-slot:actions>

    <section data-detail-content>
        <x-ui.panel>
            @include('receipts.fields')
        </x-ui.panel>
    </section>
</x-layouts.page>
