<x-layouts.app title="領収書提出一覧">
    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <h1 class="border-b border-stone-300 pb-4 text-2xl font-semibold">領収書提出一覧</h1>

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert tone="error">
                @foreach ($errors->all() as $message)
                    @if (! $loop->first)<br>@endif{{ $message }}
                @endforeach
            </x-ui.alert>
        @endif

        <x-ui.panel>
            <form method="GET" action="{{ route('admin.receipts.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
                <x-ui.input label="利用日（開始）" type="date" id="date_from" name="date_from"
                    :value="$filters['date_from'] ?? ''" />
                <x-ui.input label="利用日（終了）" type="date" id="date_to" name="date_to"
                    :value="$filters['date_to'] ?? ''" />

                <label for="status" class="grid gap-1.5 text-sm font-semibold text-stone-800">
                    承認状態
                    <select id="status" name="status" class="min-h-11 rounded-md border border-stone-400 bg-white px-3 font-normal focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800">
                        <option value="">すべて</option>
                        @foreach ([\App\Models\Receipt::STATUS_PENDING => '未承認', \App\Models\Receipt::STATUS_APPROVED => '承認', \App\Models\Receipt::STATUS_REJECTED => '却下'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <x-ui.button type="submit">絞り込む</x-ui.button>
            </form>
        </x-ui.panel>

        @if ($receipts->isEmpty())
            <x-ui.panel>該当する領収書はありません。</x-ui.panel>
        @else
            <p role="status" class="text-sm text-stone-600">{{ $receipts->total() }}件</p>

            <div class="overflow-x-auto rounded-md border border-stone-300 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-300 bg-stone-100 text-stone-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">提出者</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">店舗名</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">金額</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">利用日</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">提出日</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">支払日</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">承認状態</th>
                            <th scope="col" class="px-4 py-3">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @foreach ($receipts as $receipt)
                            <tr class="hover:bg-stone-50">
                                {{-- 削除済みの提出者も、削除前の氏名をそのまま表示する --}}
                                <td class="px-4 py-2">{{ $receipt->user->full_name }}</td>
                                <td class="px-4 py-2">{{ $receipt->restaurant->name }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right">{{ number_format($receipt->amount) }}円</td>
                                <td class="whitespace-nowrap px-4 py-2">{{ $receipt->receipt_date->format('Y/m/d') }}</td>
                                <td class="whitespace-nowrap px-4 py-2">{{ $receipt->submitted_at->timezone('Asia/Tokyo')->format('Y/m/d') }}</td>
                                <td class="whitespace-nowrap px-4 py-2">{{ $receipt->paid_on?->format('Y/m/d') ?? '未払い' }}</td>
                                <td class="whitespace-nowrap px-4 py-2">
                                    @switch($receipt->status)
                                        @case(\App\Models\Receipt::STATUS_APPROVED)
                                            <x-ui.badge tone="success">承認</x-ui.badge>
                                            @break
                                        @case(\App\Models\Receipt::STATUS_REJECTED)
                                            <x-ui.badge tone="danger">却下</x-ui.badge>
                                            @break
                                        @default
                                            <x-ui.badge tone="warning">未承認</x-ui.badge>
                                    @endswitch
                                </td>
                                <td class="px-4 py-2">
                                    <x-ui.button variant="secondary" :href="route('admin.receipts.show', $receipt)" class="whitespace-nowrap"
                                        aria-haspopup="dialog" data-open-detail>確認</x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $receipts->links() }}
        @endif
        <x-ui.detail-dialog title="領収書確認・承認可否" />
    </main>
    @push('scripts')
        <script src="{{ asset('js/admin-receipt-actions.js') }}" defer></script>
    @endpush
</x-layouts.app>
