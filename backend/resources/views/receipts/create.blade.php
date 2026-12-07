<x-layouts.app title="領収書提出">
    <main class="mx-auto max-w-xl space-y-4 p-6">
        <a href="{{ route('receipts.index') }}" id="back" class="underline">← 戻る</a>
        <h1 class="text-center text-2xl font-bold">領収書提出</h1>
        <form action="{{ route('receipts.store') }}" method="post" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="image" class="block font-semibold">レシート・領収書の写真</label>
                <div class="mt-1 rounded border p-3">
                    <div id="photo" hidden>
                        <div class="relative mx-auto mb-2 w-fit">
                            <img id="preview" class="max-h-48 max-w-full" alt="選択した領収書">
                            <button type="button" id="clear-photo" aria-label="選択した写真を削除" class="absolute right-0 top-0 rounded border bg-white px-2 text-lg">×</button>
                        </div>
                    </div>
                    <input type="file" name="image" id="image" accept="image/jpeg,image/png" class="max-w-full">
                    <p class="mt-1 text-sm">JPEG・PNG、2 MiBまで</p>
                </div>
            </div>
            <div>
                <fieldset>
                    <legend class="font-semibold">店舗名</legend>
                    @if ($restaurants->isEmpty())
                        <p role="status" class="rounded border p-2">現在、選択できる健康ランチ対象店舗はありません。</p>
                    @else
                        @php
                            $initialStore = $restaurants->firstWhere('id', old('restaurant_id', $selected));
                            $nameCounts = $restaurants->countBy('name');
                        @endphp
                        <details id="store-picker" class="rounded border">
                            <summary class="cursor-pointer p-2"><span id="selected-store">{{ $initialStore?->name ?? '店舗を選択してください' }}</span></summary>
                            <div class="border-t p-2">
                                <input hidden id="store-search" type="search" aria-label="店舗名で絞り込み" placeholder="店舗名で絞り込み" autocomplete="off" class="mb-2 w-full rounded border p-2">
                                <div class="max-h-56 overflow-y-auto">
                                    @foreach ($restaurants as $restaurant)
                                        <div data-store-row>
                                            <label class="flex cursor-pointer items-center gap-2 p-2">
                                                <input type="radio" name="restaurant_id" value="{{ $restaurant->id }}" data-name="{{ $restaurant->name }}" @checked($initialStore?->id == $restaurant->id)>
                                                <span>{{ $restaurant->name }}@if ($nameCounts[$restaurant->name] > 1)（店舗ID {{ $restaurant->id }}）@endif</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                <p hidden id="no-match" role="status">一致する対象店舗はありません。検索文字を減らしてください。</p>
                            </div>
                        </details>
                    @endif
                </fieldset>
            </div>
            <div>
                <label for="amount" class="block font-semibold">金額</label>
                <input name="amount" id="amount" type="number" min="1" max="4294967295" step="1" value="{{ old('amount') }}" class="rounded border p-2"> 円
            </div>
            <div>
                <label for="receipt_date" class="block font-semibold">日付</label>
                <input name="receipt_date" id="receipt_date" type="date" value="{{ old('receipt_date') }}" class="rounded border p-2">
            </div>
            @foreach (array_unique($errors->all()) as $message)
                <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
            @endforeach
            <div class="text-center"><x-ui.button type="submit">提出</x-ui.button></div>
        </form>
    </main>
    @push('scripts')
        <script>
            {!! file_get_contents(resource_path('js/receipt-form.js')) !!}
        </script>
    @endpush
</x-layouts.app>
