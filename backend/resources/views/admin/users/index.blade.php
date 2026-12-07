{{-- 管理者のユーザー一覧画面（基本設計書：画面設計(ユーザ一覧画面)（管理者）） --}}
<x-layouts.app title="ユーザー一覧">
    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">ユーザー一覧</h1>

            {{-- ユーザー登録：登録機能のPRでルートができるまでは準備中として表示する --}}
            @if (Route::has('admin.users.create'))
                <x-ui.button :href="route('admin.users.create')">＋ユーザー登録</x-ui.button>
            @else
                <x-ui.button disabled title="準備中">＋ユーザー登録</x-ui.button>
            @endif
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
                class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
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
                    <thead class="border-b border-stone-300 bg-stone-100">
                        <tr>
                            <th scope="col" class="px-4 py-3">氏名</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">社員ID</th>
                            <th scope="col" class="px-4 py-3">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @foreach ($users as $user)
                            <tr>
                                {{-- 氏名・社員ID --}}
                                <td class="px-4 py-2">{{ $user->full_name }}</td>
                                <td class="whitespace-nowrap px-4 py-2">{{ $user->employee_id }}</td>

                                <td class="px-4 py-2">
                                    <div class="flex flex-wrap gap-2">
                                        {{-- 参照：参照画面のPRでルートができるまでは準備中 --}}
                                        @if (Route::has('admin.users.show'))
                                            <x-ui.button variant="secondary" :href="route('admin.users.show', $user)" class="whitespace-nowrap">参照</x-ui.button>
                                        @else
                                            <x-ui.button variant="secondary" disabled title="準備中" class="whitespace-nowrap">参照</x-ui.button>
                                        @endif

                                        {{-- 削除・パスワードリセット：確認ポップアップと一緒に、それぞれのPRで作る --}}
                                        <x-ui.button variant="secondary" disabled title="準備中" class="whitespace-nowrap">削除</x-ui.button>
                                        <x-ui.button variant="secondary" disabled title="準備中" class="whitespace-nowrap">パスワードリセット</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links() }}
        @endif
    </main>
</x-layouts.app>