<x-layouts.app title="領収書提出">
    <main class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">領収書提出</h1>
            <x-ui.button id="back" variant="secondary" :href="route('receipts.index')">戻る</x-ui.button>
        </div>
        <x-ui.panel>
            <form action="{{ route('receipts.store') }}" method="post" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div>
                    <label for="image" class="block text-sm font-semibold text-stone-800">レシート・領収書の写真</label>
                    <div class="mt-1.5 rounded-md border border-stone-300 bg-stone-50 p-3">
                        <div id="photo" hidden>
                            <div class="relative mx-auto mb-2 w-fit">
                                <img id="preview" class="max-h-48 max-w-full rounded-md border border-stone-200" alt="選択した領収書">
                                <button type="button" id="clear-photo" aria-label="選択した写真を削除" class="absolute right-1 top-1 inline-flex size-8 cursor-pointer items-center justify-center rounded-md border border-stone-300 bg-white text-base font-semibold text-stone-800 hover:bg-stone-100">×</button>
                            </div>
                        </div>
                        <input type="file" name="image" id="image" accept="image/jpeg,image/png" class="max-w-full text-sm text-stone-700 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-stone-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-stone-800 hover:file:bg-stone-100" required>
                        <p class="mt-1.5 text-sm text-stone-600">JPEG・PNG（大きい写真は自動で圧縮されます／2 MiBまで）</p>
                        <p id="receipt-photo-status" role="status" class="mt-1 text-sm text-stone-600" hidden></p>
                        <p id="receipt-photo-error" role="alert" class="mt-1 text-sm text-red-800" hidden></p>
                    </div>
                </div>
                <div>
                    <fieldset>
                        <legend class="text-sm font-semibold text-stone-800">店舗名</legend>
                        @if ($restaurants->isEmpty())
                            <p role="status" class="mt-1.5 rounded-md border border-stone-300 bg-stone-50 p-3 text-sm text-stone-700">現在、選択できる健康ランチ対象店舗はありません。</p>
                        @else
                            @php
                                $initialStore = $restaurants->firstWhere('id', old('restaurant_id', $selected));
                                $nameCounts = $restaurants->countBy('name');
                            @endphp
                            <details id="store-picker" class="mt-1.5 rounded-md border border-stone-400 bg-white">
                                <summary class="min-h-11 cursor-pointer px-3 py-2.5 text-stone-900"><span id="selected-store">{{ $initialStore?->name ?? '店舗を選択してください' }}</span></summary>
                                <div class="border-t border-stone-200 p-2">
                                    <input hidden id="store-search" type="search" aria-label="店舗名で絞り込み" placeholder="店舗名で絞り込み" autocomplete="off" class="mb-2 min-h-11 w-full rounded-md border border-stone-400 px-3 py-2 text-sm focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800">
                                    <div class="max-h-56 overflow-y-auto">
                                        @foreach ($restaurants as $restaurant)
                                            <div data-store-row>
                                                <label class="flex cursor-pointer items-center gap-2 rounded-md p-2 hover:bg-stone-50">
                                                    <input type="radio" name="restaurant_id" value="{{ $restaurant->id }}" data-name="{{ $restaurant->name }}" class="size-4 accent-amber-800" @checked($initialStore?->id == $restaurant->id)>
                                                    <span>{{ $restaurant->name }}@if ($nameCounts[$restaurant->name] > 1)（店舗ID {{ $restaurant->id }}）@endif</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <p hidden id="no-match" role="status" class="p-2 text-sm text-stone-600">一致する対象店舗はありません。検索文字を減らしてください。</p>
                                </div>
                            </details>
                        @endif
                    </fieldset>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="金額（円）" id="amount" name="amount" type="number"
                        min="1" max="4294967295" step="1" :value="old('amount')" required />
                    <x-ui.input label="利用日" id="receipt_date" name="receipt_date" type="date"
                        :value="old('receipt_date')" required />
                </div>
                @foreach (array_unique($errors->all()) as $message)
                    <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
                @endforeach
                <div class="flex justify-end border-t border-stone-200 pt-4">
                    <x-ui.button type="submit" :disabled="$restaurants->isEmpty()">提出</x-ui.button>
                </div>
            </form>
        </x-ui.panel>
    </main>
    @push('scripts')
        <script src="{{ asset('js/image-compressor.js') }}"></script>
        <script>
            {!! file_get_contents(resource_path('js/receipt-form.js')) !!}
        </script>
    @endpush
</x-layouts.app>
