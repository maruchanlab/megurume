<dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-2 [&>dt]:font-semibold [&>dt]:text-stone-700">
    <dt>店舗名</dt><dd class="break-words">{{ $receipt->restaurant_name }}</dd>
    <dt>金額</dt><dd>{{ number_format($receipt->amount) }} 円</dd>
    <dt>利用日</dt><dd>{{ str_replace('-', '/', $receipt->receipt_date) }}</dd>
</dl>
<figure class="my-4">
    <figcaption class="mb-1">レシート・領収書の写真</figcaption>
    <a href="{{ route('receipts.image', $receipt->id) }}" class="block rounded-md border border-stone-200 bg-stone-50 p-2">
        <img class="mx-auto max-h-80 max-w-full object-contain" src="{{ route('receipts.image', $receipt->id) }}" alt="提出した領収書の画像">
    </a>
</figure>
<h3 class="font-semibold">備考</h3>
<div class="mt-1 rounded-md border border-stone-200 bg-stone-50 p-3">
    <p>承認状況：{{ $statuses[$receipt->status] ?? $receipt->status }}</p>
    @if ($receipt->status === 'rejected')
        <p class="whitespace-pre-line break-words">却下理由：{{ $receipt->rejection_comment }}</p>
    @endif
</div>
