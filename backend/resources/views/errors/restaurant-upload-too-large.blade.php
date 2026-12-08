<x-layouts.app title="写真の容量を確認してください" :show-header="false">
    <main class="mx-auto max-w-3xl space-y-5 px-4 py-8 sm:px-6 sm:py-12">
        <x-ui.page-heading>写真の容量を確認してください</x-ui.page-heading>
        <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
        <x-ui.button variant="secondary" :href="$formUrl">入力画面へ戻る</x-ui.button>
    </main>
</x-layouts.app>
