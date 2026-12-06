<x-layouts.app title="領収書確認">
    <main class="mx-auto max-w-4xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">領収書確認・承認可否</h1>
            <x-ui.button variant="secondary" :href="route('admin.receipts.index')">一覧へ戻る</x-ui.button>
        </div>

        @if (session('error'))
            <x-ui.alert tone="error">{{ session('error') }}</x-ui.alert>
        @endif

        <x-ui.panel class="space-y-3">
            <dl class="grid gap-2 sm:grid-cols-[8rem_minmax(0,1fr)] [&>dt]:font-semibold [&>dt]:text-stone-700">
                <dt>提出者</dt>
                <dd>{{ $receipt->user->full_name }}</dd>
                <dt>店舗名</dt>
                <dd>{{ $receipt->restaurant->name }}</dd>
                <dt>金額</dt>
                <dd>{{ number_format($receipt->amount) }}円</dd>
                <dt>日付</dt>
                <dd>{{ $receipt->receipt_date->format('Y/m/d') }}</dd>
                <dt>承認状態</dt>
                <dd>
                    @switch($receipt->status)
                        @case(\App\Models\Receipt::STATUS_APPROVED) 承認 @break
                        @case(\App\Models\Receipt::STATUS_REJECTED) 却下 @break
                        @default 未承認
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

        @if ($receipt->status === \App\Models\Receipt::STATUS_PENDING)
            <form id="approve-form" method="POST" action="{{ route('admin.receipts.approve', $receipt) }}">
                @csrf
            </form>

            <form id="reject-form" method="POST" action="{{ route('admin.receipts.reject', $receipt) }}" class="space-y-2">
                @csrf
                <label for="rejection_comment" class="block text-sm font-semibold">却下コメント（却下するときは必須）</label>
                <textarea id="rejection_comment" name="rejection_comment" rows="4" maxlength="500"
                    class="block w-full rounded-md border border-stone-400 bg-white px-3 py-2"
                    @error('rejection_comment') aria-invalid="true" aria-describedby="rejection-comment-error" @enderror>{{ old('rejection_comment') }}</textarea>
                @error('rejection_comment')
                    <p id="rejection-comment-error" class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </form>

            <div class="flex flex-wrap justify-end gap-2">
                <x-ui.button id="open-approve">承認</x-ui.button>
                <x-ui.button id="open-reject" variant="secondary">却下</x-ui.button>
            </div>

            <dialog id="approve-dialog" aria-labelledby="approve-dialog-title"
                class="m-auto w-[calc(100%_-_2rem)] max-w-md space-y-4 rounded-md border border-stone-300 bg-white p-5 backdrop:bg-stone-900/40">
                <p id="approve-dialog-title">この領収書を承認します。よろしいですか？</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button variant="secondary" data-close autofocus>キャンセル</x-ui.button>
                    <x-ui.button type="submit" form="approve-form">承認する</x-ui.button>
                </div>
            </dialog>

            <dialog id="reject-dialog" aria-labelledby="reject-dialog-title"
                class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-md space-y-4 overflow-y-auto rounded-md border border-stone-300 bg-white p-5 backdrop:bg-stone-900/40">
                <p id="reject-dialog-title">この領収書を却下します。よろしいですか？</p>
                <p id="reject-comment-preview" class="whitespace-pre-wrap wrap-anywhere rounded-md bg-stone-100 p-3"></p>
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button variant="secondary" data-close autofocus>キャンセル</x-ui.button>
                    <x-ui.button type="submit" form="reject-form" variant="danger">却下する</x-ui.button>
                </div>
            </dialog>

            <script>
                (function () {
                    const approveDialog = document.getElementById('approve-dialog');
                    const rejectDialog = document.getElementById('reject-dialog');
                    const rejectForm = document.getElementById('reject-form');
                    const comment = document.getElementById('rejection_comment');

                    document.getElementById('open-approve').addEventListener('click', () => approveDialog.showModal());

                    document.getElementById('open-reject').addEventListener('click', () => {
                        // コメントが空のときは確認を出さず、サーバー側のエラーメッセージを表示する
                        if (comment.value.trim() === '') {
                            rejectForm.requestSubmit();
                            return;
                        }
                        document.getElementById('reject-comment-preview').textContent = comment.value;
                        rejectDialog.showModal();
                    });

                    document.querySelectorAll('dialog [data-close]').forEach((button) => {
                        button.addEventListener('click', () => button.closest('dialog').close());
                    });
                })();
            </script>
        @endif
    </main>
</x-layouts.app>
