<x-layouts.app title="領収書確認">
    <main class="mx-auto max-w-4xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">領収書確認・承認可否</h1>
            <x-ui.button variant="secondary" :href="route('admin.receipts.index')">一覧へ戻る</x-ui.button>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert tone="error">{{ session('error') }}</x-ui.alert>
        @endif

        <section data-detail-content class="space-y-5">
            <x-ui.panel class="space-y-3">
                <dl class="grid gap-2 sm:grid-cols-[8rem_minmax(0,1fr)] [&>dt]:font-semibold [&>dt]:text-stone-700">
                    <dt>提出者</dt>
                    <dd>{{ $receipt->user->full_name }}</dd>
                    <dt>店舗名</dt>
                    <dd>{{ $receipt->restaurant->name }}</dd>
                    <dt>金額</dt>
                    <dd>{{ number_format($receipt->amount) }}円</dd>
                    <dt>利用日</dt>
                    <dd>{{ $receipt->receipt_date->format('Y/m/d') }}</dd>
                    <dt>提出日</dt>
                    <dd>{{ $receipt->submitted_at->timezone('Asia/Tokyo')->format('Y/m/d') }}</dd>
                    <dt>支払日</dt>
                    <dd>{{ $receipt->paid_on?->format('Y/m/d') ?? '未払い' }}</dd>
                    <dt>承認状態</dt>
                    <dd>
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
                    </dd>
                    @if ($receipt->status === \App\Models\Receipt::STATUS_REJECTED)
                        <dt>却下コメント</dt>
                        <dd class="whitespace-pre-wrap wrap-anywhere">{{ $receipt->rejection_comment }}</dd>
                    @endif
                </dl>

                <h2 class="border-t border-stone-200 pt-4 text-lg font-semibold">レシート・領収書写真</h2>
                @if ($hasImage)
                    <img src="{{ route('admin.receipts.image', $receipt) }}" alt="領収書の写真"
                        class="max-h-[65dvh] max-w-full rounded-md border border-stone-200 object-contain">
                @else
                    <p class="text-stone-600">画像を表示できません。</p>
                @endif
            </x-ui.panel>

            @if ($receipt->status === \App\Models\Receipt::STATUS_APPROVED)
                <x-ui.panel>
                    <form method="POST" action="{{ route('admin.receipts.payment', $receipt) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <x-ui.input label="支払日" type="date" id="paid_on" name="paid_on"
                            :value="old('paid_on', $receipt->paid_on?->toDateString())" :error="$errors->first('paid_on')" required />
                        <x-ui.button type="submit">支払日を保存</x-ui.button>
                    </form>
                </x-ui.panel>
            @endif

            @if ($receipt->status !== \App\Models\Receipt::STATUS_REJECTED)
                @php($canApprove = $receipt->status === \App\Models\Receipt::STATUS_PENDING)
                @if ($canApprove)
                <form id="approve-form" method="POST" action="{{ route('admin.receipts.approve', $receipt) }}">
                    @csrf
                </form>
                @endif

                <form id="reject-form" method="POST" action="{{ route('admin.receipts.reject', $receipt) }}" class="space-y-2">
                    @csrf
                    <input type="hidden" name="expected_status" value="{{ $receipt->status }}">
                    <label for="rejection_comment" class="block text-sm font-semibold">却下コメント（却下するときは必須）</label>
                    <textarea id="rejection_comment" name="rejection_comment" rows="4" maxlength="500"
                        class="block w-full rounded-md border border-stone-400 bg-white px-3 py-2"
                        @error('rejection_comment') aria-invalid="true" aria-describedby="rejection-comment-error" @enderror>{{ old('rejection_comment') }}</textarea>
                    @error('rejection_comment')
                        <p id="rejection-comment-error" class="text-sm text-red-800" role="alert">{{ $message }}</p>
                    @enderror
                </form>

                <div class="flex flex-wrap justify-end gap-2">
                    @if ($canApprove)
                        <x-ui.button id="open-approve" data-receipt-confirm="approve-dialog">承認</x-ui.button>
                    @endif
                    <x-ui.button id="open-reject" data-receipt-confirm="reject-dialog" variant="secondary">却下</x-ui.button>
                </div>

                @if ($canApprove)
                <dialog id="approve-dialog" aria-labelledby="approve-dialog-title"
                    class="m-auto w-[calc(100%_-_2rem)] max-w-md space-y-4 rounded-md border border-stone-300 bg-white p-5 backdrop:bg-stone-900/40">
                    <p id="approve-dialog-title">この領収書を承認します。よろしいですか？</p>
                    <div class="flex flex-wrap justify-end gap-2">
                        <x-ui.button variant="secondary" data-receipt-close autofocus>キャンセル</x-ui.button>
                        <x-ui.button type="submit" form="approve-form">承認する</x-ui.button>
                    </div>
                </dialog>

                @endif

                <dialog id="reject-dialog" aria-labelledby="reject-dialog-title"
                    class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-md space-y-4 overflow-y-auto rounded-md border border-stone-300 bg-white p-5 backdrop:bg-stone-900/40">
                    <div class="flex items-center justify-between gap-3">
                        <p id="reject-dialog-title">この領収書を却下します。よろしいですか？</p>
                        <x-ui.button variant="secondary" data-receipt-close aria-label="却下確認を閉じる">×</x-ui.button>
                    </div>
                    <p id="reject-comment-preview" class="whitespace-pre-wrap wrap-anywhere rounded-md bg-stone-100 p-3"></p>
                    <div class="flex flex-wrap justify-end gap-2">
                        <x-ui.button variant="secondary" data-receipt-close autofocus>キャンセル</x-ui.button>
                        <x-ui.button type="submit" form="reject-form" variant="danger">却下する</x-ui.button>
                    </div>
                </dialog>

            @endif
        </section>
    </main>
    @push('scripts')
        <script src="{{ asset('js/admin-receipt-actions.js') }}" defer></script>
    @endpush
</x-layouts.app>
