<x-layouts.app title="領収書提出一覧">
    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">領収書提出一覧</h1>
            <x-ui.button :href="route('receipts.create')">＋ 新規提出</x-ui.button>
        </div>

        @if (session('success'))
            <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
        @endif

        <x-ui.panel>
            <form method="GET" action="{{ route('receipts.index') }}"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
                <x-ui.input label="利用日（開始）" type="date" id="date_from" name="date_from"
                    :value="old('date_from', $filters['date_from'] ?? '')" :error="$errors->first('date_from')" />
                <x-ui.input label="利用日（終了）" type="date" id="date_to" name="date_to"
                    :value="old('date_to', $filters['date_to'] ?? '')" :error="$errors->first('date_to')" />
                <label for="status" class="grid gap-1.5 text-sm font-semibold text-stone-800">
                    承認状況
                    <select id="status" name="status" class="min-h-11 rounded-md border border-stone-400 bg-white px-3 font-normal focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800">
                        @foreach (['' => 'すべて'] + $statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <span class="text-sm text-red-800" role="alert">{{ $message }}</span>
                    @enderror
                </label>
                <x-ui.button type="submit">絞り込む</x-ui.button>
            </form>
        </x-ui.panel>

        @if ($receipts->isEmpty())
            <x-ui.panel>該当する提出はありません。</x-ui.panel>
        @else
            <div class="overflow-x-auto rounded-md border border-stone-300 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-300 bg-stone-100 text-stone-700">
                        <tr>
                            @foreach (['店舗名', '利用日', '金額', '承認状況', '管理者からのコメント'] as $heading)
                                <th scope="col" class="whitespace-nowrap px-4 py-3 {{ $heading === '金額' ? 'text-right' : '' }}">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @foreach ($receipts as $receipt)
                            @php
                                $badgeTone = match ($receipt->status) {
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr class="hover:bg-stone-50">
                                <td class="px-4 py-2">
                                    <a href="{{ route('receipts.show', $receipt->id) }}" data-open-detail
                                        aria-haspopup="dialog" class="font-semibold underline underline-offset-4">{{ $receipt->restaurant_name }}</a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-2">{{ str_replace('-', '/', $receipt->receipt_date) }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right">{{ number_format($receipt->amount) }} 円</td>
                                <td class="whitespace-nowrap px-4 py-2">
                                    <x-ui.badge :tone="$badgeTone">{{ $statuses[$receipt->status] ?? $receipt->status }}</x-ui.badge>
                                </td>
                                <td class="min-w-40 whitespace-pre-wrap wrap-anywhere px-4 py-2">{{ $receipt->status === 'rejected' ? $receipt->rejection_comment : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-sm text-stone-600">全{{ $receipts->total() }}件中 {{ $receipts->firstItem() }}〜{{ $receipts->lastItem() }}件を表示（提出日の新しい順）</p>
            {{ $receipts->links() }}
        @endif

        <x-ui.detail-dialog title="提出領収書確認" />
    </main>
</x-layouts.app>
