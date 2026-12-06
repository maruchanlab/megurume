<dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
    <dt>店舗名</dt><dd class="break-words">{{ $receipt->restaurant_name }}</dd>
    <dt>金額</dt><dd>{{ number_format($receipt->amount) }} 円</dd>
    <dt>日付</dt><dd>{{ str_replace('-', '/', $receipt->receipt_date) }}</dd>
</dl>
<figure class="my-4">
    <figcaption class="mb-1">レシート・領収書の写真</figcaption>
    <a href="{{ route('receipts.image', $receipt->id) }}" class="block rounded border p-2">
        <img class="mx-auto max-h-80 max-w-full object-contain" src="{{ route('receipts.image', $receipt->id) }}" alt="提出した領収書の画像">
    </a>
</figure>
<h3 class="font-semibold">備考</h3>
<div class="rounded border p-2">
    <p>承認状況：{{ $statuses[$receipt->status] ?? $receipt->status }}</p>
    @if ($receipt->status === 'rejected')
        <p class="whitespace-pre-line break-words">却下理由：{{ $receipt->rejection_comment }}</p>
    @endif
</div>
