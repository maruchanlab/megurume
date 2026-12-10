<x-layouts.page title="写真の容量を確認してください" :show-header="false" content-width="max-w-3xl">
    <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
    <x-ui.button variant="secondary" :href="$formUrl">入力画面へ戻る</x-ui.button>
</x-layouts.page>
