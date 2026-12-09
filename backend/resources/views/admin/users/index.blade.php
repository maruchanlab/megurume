{{-- 管理者のユーザー一覧画面（基本設計書：画面設計(ユーザ一覧画面)（管理者）） --}}
<x-layouts.app title="ユーザー一覧">
    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">ユーザー一覧</h1>

            {{-- ユーザー登録：登録ポップアップを開く --}}
            <x-ui.button id="open-user-create" aria-haspopup="dialog">＋ユーザー登録</x-ui.button>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert tone="error">{{ implode(' ', $errors->all()) }}</x-ui.alert>
        @endif

        {{-- 絞り込み・並び替え --}}
        <x-ui.panel>
            <form method="GET" action="{{ route('admin.users.index') }}"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_auto_auto_auto] lg:items-end">
                <x-ui.input label="絞り込み" type="search" id="keyword" name="keyword"
                    placeholder="氏名または社員IDを入力" maxlength="100"
                    :value="$filters['keyword'] ?? ''" />

                <label for="sort" class="grid gap-1.5 text-sm font-semibold text-stone-800">
                    並び替え
                    <select id="sort" name="sort" class="min-h-11 rounded-md border border-stone-400 bg-white px-3 font-normal">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'kana_asc') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="deleted" value="1" class="size-4 accent-stone-800"
                        @checked($filters['deleted'] ?? false)>
                    削除済みのみ
                </label>
                <x-ui.button type="submit">検索</x-ui.button>
            </form>
        </x-ui.panel>

        {{-- ユーザー一覧 --}}
        @if ($users->isEmpty())
            <x-ui.panel>該当するユーザーはいません。</x-ui.panel>
        @else
            <p role="status" class="text-sm text-stone-600">{{ $users->total() }}件</p>

            <div class="overflow-x-auto rounded-md border border-stone-300 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-300 bg-stone-100 text-stone-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">氏名</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">社員ID</th>
                            <th scope="col" class="px-4 py-3">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @foreach ($users as $user)
                            <tr class="hover:bg-stone-50">
                                {{-- 氏名・社員ID --}}
                                <td class="px-4 py-2">
                                    {{ $user->full_name }}
                                    @if ($user->trashed())
                                        <x-ui.badge tone="neutral" class="ml-2">削除済み</x-ui.badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-2">{{ $user->employee_id }}</td>

                                <td class="px-4 py-2">
                                    <div class="flex flex-wrap gap-2">
                                        {{-- 参照 --}}
                                        <x-ui.button variant="secondary" :href="route('admin.users.show', $user)" class="whitespace-nowrap"
                                            aria-haspopup="dialog" data-open-detail>参照</x-ui.button>

                                        @unless ($user->trashed())
                                        <x-ui.button variant="secondary" class="whitespace-nowrap" aria-haspopup="dialog"
                                            data-confirm="user-delete" :data-action="route('admin.users.destroy', $user)"
                                            :data-name="$user->full_name">削除</x-ui.button>
                                        <x-ui.button variant="secondary" class="whitespace-nowrap" aria-haspopup="dialog"
                                            data-confirm="user-password-reset" :data-action="route('admin.users.password-reset.store', $user)"
                                            :data-name="$user->full_name">パスワードリセット</x-ui.button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- ページネーション（1ページ10件） --}}
            {{ $users->links() }}
        @endif

        {{-- ユーザー登録ポップアップ（入力エラーで戻ったときは開いた状態にする） --}}
        <dialog id="user-create" aria-labelledby="user-create-title"
            @if ($errors->getBag('createUser')->any()) data-reopen @endif
            class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-xl overflow-y-auto rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="user-create-title" class="text-xl font-semibold">ユーザー登録</h2>
                <form method="dialog">
                    <x-ui.button type="submit" variant="secondary" class="size-11"
                        aria-label="ユーザー登録を閉じる">×</x-ui.button>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf

                <x-ui.input label="氏名" id="create_full_name" name="full_name" maxlength="100"
                    autocomplete="off" required :value="old('full_name')"
                    :error="$errors->getBag('createUser')->first('full_name')" />
                <x-ui.input label="社員ID" id="create_employee_id" name="employee_id" maxlength="30"
                    autocomplete="off" required :value="old('employee_id')"
                    :error="$errors->getBag('createUser')->first('employee_id')" />
                <x-ui.input label="メールアドレス" id="create_email" name="email" type="email" maxlength="254"
                    autocomplete="off" required :value="old('email')"
                    :error="$errors->getBag('createUser')->first('email')" />

                <p class="text-sm text-stone-600">登録すると、初期パスワードを入力したメールアドレスへ送信します。</p>

                <div class="flex justify-end border-t border-stone-200 pt-4">
                    <x-ui.button type="submit" class="w-full sm:w-auto">登録</x-ui.button>
                </div>
            </form>
        </dialog>

        @include('admin.users.confirm-dialogs')
        <x-ui.detail-dialog title="ユーザー参照" />
    </main>

    @push('scripts')
        <script src="{{ asset('js/admin-user-edit.js') }}" defer></script>
        <script>
            const userCreate = document.getElementById('user-create');
            document.getElementById('open-user-create').addEventListener('click', () => userCreate.showModal());

            if (userCreate.hasAttribute('data-reopen')) {
                userCreate.showModal();
                userCreate.querySelector('[aria-invalid="true"]')?.focus();
            }
        </script>
    @endpush
</x-layouts.app>
