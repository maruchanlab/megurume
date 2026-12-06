<x-layouts.app title="提出領収書確認">
    <main class="mx-auto max-w-xl space-y-4 p-6">
        <h1 class="text-2xl font-bold">提出領収書確認</h1>
        @include('receipts.fields')
        <a class="underline" href="{{ route('receipts.index') }}">一覧に戻る</a>
    </main>
</x-layouts.app>
