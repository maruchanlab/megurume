{{--
    ユーザー一覧・ユーザー参照で共通の確認ポップアップ（ユーザー情報削除・パスワードリセット）。
    data-confirm="user-delete" または "user-password-reset" を付けたボタンで開き、
    ボタンの data-action（送信先URL）と data-name（氏名）をポップアップに反映する。
--}}
@php
    $dialogClass = 'm-auto w-[calc(100%_-_2rem)] max-w-lg rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6';
    $resetMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
@endphp

{{-- ユーザー情報削除 --}}
<dialog id="user-delete" aria-labelledby="user-delete-title" class="{{ $dialogClass }}">
    <div class="mb-4 flex items-center justify-between gap-4">
        <h2 id="user-delete-title" class="text-xl font-semibold">ユーザー情報削除</h2>
        <form method="dialog">
            <x-ui.button type="submit" variant="secondary" class="size-11" aria-label="ユーザー情報削除を閉じる">×</x-ui.button>
        </form>
    </div>

    {{-- 削除確認メッセージ --}}
    <div class="space-y-2 text-sm leading-relaxed">
        <p class="text-base"><span data-confirm-name class="font-semibold"></span>さんの情報を削除しますか？</p>
        <p class="text-stone-600">登録済みの店舗情報・口コミ・領収書は削除されません。削除したユーザーはログインできなくなり、画面から元に戻すことはできません。</p>
        <p class="text-stone-600">削除したユーザーの社員ID・メールアドレスは、新しいユーザーの登録には使えません。</p>
    </div>

    <form method="POST" action="" data-confirm-form class="mt-5 flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
        @csrf
        @method('DELETE')
        <x-ui.button variant="secondary" data-confirm-cancel>キャンセル</x-ui.button>
        <x-ui.button type="submit" variant="danger">削除</x-ui.button>
    </form>
</dialog>

{{-- パスワードリセット --}}
<dialog id="user-password-reset" aria-labelledby="user-password-reset-title" class="{{ $dialogClass }}">
    <div class="mb-4 flex items-center justify-between gap-4">
        <h2 id="user-password-reset-title" class="text-xl font-semibold">パスワードリセット</h2>
        <form method="dialog">
            <x-ui.button type="submit" variant="secondary" class="size-11" aria-label="パスワードリセットを閉じる">×</x-ui.button>
        </form>
    </div>

    {{-- パスワードリセット案内 --}}
    <div class="space-y-2 text-sm leading-relaxed">
        <p class="text-base"><span data-confirm-name class="font-semibold"></span>さんのメールアドレスへ、パスワード再設定用のメールを送信します。</p>
        <p class="text-stone-600">本人がメールのリンクから新しいパスワードを設定します。リンクの有効期限は{{ $resetMinutes }}分です。</p>
    </div>

    <form method="POST" action="" data-confirm-form class="mt-5 flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
        @csrf
        <x-ui.button variant="secondary" data-confirm-cancel>キャンセル</x-ui.button>
        <x-ui.button type="submit">パスワードリセット</x-ui.button>
    </form>
</dialog>

@push('scripts')
    <script>
        document.querySelectorAll('[data-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                const dialog = document.getElementById(button.dataset.confirm);
                dialog.querySelector('[data-confirm-form]').action = button.dataset.action;
                dialog.querySelector('[data-confirm-name]').textContent = button.dataset.name;
                dialog.showModal();
            });
        });

        document.querySelectorAll('[data-confirm-cancel]').forEach((button) => {
            button.addEventListener('click', () => button.closest('dialog').close());
        });

        // 二重送信を防ぐ
        document.querySelectorAll('[data-confirm-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                form.querySelectorAll('button').forEach((button) => button.disabled = true);
            });
        });
    </script>
@endpush
