<x-layouts.app title="領収書提出一覧">
    <main class="mx-auto max-w-5xl space-y-5 p-6">
        <h1 class="text-center text-2xl font-bold">領収書提出一覧</h1>
        @if (session('success'))
            <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav aria-label="承認状況で絞り込み" class="flex flex-wrap">
                @foreach (['' => 'すべて'] + $statuses as $value => $label)
                    <a href="{{ route('receipts.index', $value === '' ? [] : ['status' => $value]) }}"
                       @if ((string) $status === $value) aria-current="page" @endif
                       class="border px-3 py-1 aria-[current=page]:bg-stone-800 aria-[current=page]:text-white">{{ $label }}</a>
                @endforeach
            </nav>
            <x-ui.button :href="route('receipts.create')">＋ 新規提出</x-ui.button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <caption class="mb-2 text-left font-semibold">提出した領収書一覧</caption>
                <thead class="bg-stone-100">
                    <tr>
                        @foreach (['店舗名', '利用日', '金額', '承認状況', '管理者からのコメント'] as $heading)
                            <th scope="col" class="whitespace-nowrap border p-2">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receipts as $receipt)
                        <tr>
                            <td class="border p-2">
                                <a href="{{ route('receipts.show', $receipt->id) }}" data-detail="detail-{{ $receipt->id }}" class="underline">{{ $receipt->restaurant_name }}</a>
                                <template id="detail-{{ $receipt->id }}">
                                    @include('receipts.fields')
                                </template>
                            </td>
                            <td class="whitespace-nowrap border p-2">{{ str_replace('-', '/', $receipt->receipt_date) }}</td>
                            <td class="whitespace-nowrap border p-2 text-right">{{ number_format($receipt->amount) }} 円</td>
                            <td class="whitespace-nowrap border p-2">{{ $statuses[$receipt->status] ?? $receipt->status }}</td>
                            <td class="whitespace-pre-line break-words border p-2">{{ $receipt->status === 'rejected' ? $receipt->rejection_comment : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="border p-4 text-center">該当する提出はありません。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($receipts->total())
            <p class="text-sm">全{{ $receipts->total() }}件中 {{ $receipts->firstItem() }}〜{{ $receipts->lastItem() }}件を表示（提出日の新しい順）</p>
        @endif
        {{ $receipts->links() }}
        <dialog id="receipt-dialog" aria-labelledby="detail-title" class="m-auto max-h-[90vh] w-11/12 max-w-xl overflow-y-auto rounded border p-5 backdrop:bg-black/40">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="detail-title" class="text-lg font-bold">提出領収書確認</h2>
                <form method="dialog"><button aria-label="閉じる" class="px-3 py-1 text-xl" autofocus>×</button></form>
            </div>
            <div id="receipt-content"></div>
        </dialog>
    </main>
    @push('scripts')
        <script>
            const dialog = document.getElementById('receipt-dialog');
            document.querySelectorAll('a[data-detail]').forEach(link => {
                link.addEventListener('click', event => {
                    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !dialog.showModal) return;
                    event.preventDefault();
                    const fields = document.getElementById(link.dataset.detail).content.cloneNode(true);
                    document.getElementById('receipt-content').replaceChildren(fields);
                    dialog.showModal();
                });
            });
        </script>
    @endpush
</x-layouts.app>
