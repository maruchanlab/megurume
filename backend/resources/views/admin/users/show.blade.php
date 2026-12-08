{{-- 管理者のユーザー参照画面（基本設計書：画面設計(ユーザ一覧画面)（管理者）の参照・編集） --}}
<x-layouts.app title="ユーザー参照">
    @php
        $fields = [
            'username' => ['label' => 'ユーザー名'],
            'full_name' => ['label' => '氏名', 'type' => 'text', 'length' => 100, 'required' => true],
            'full_name_kana' => ['label' => 'フリガナ', 'type' => 'text', 'length' => 100, 'required' => true],
            'employee_id' => ['label' => '社員ID'],
            'phone_number' => ['label' => '電話番号', 'type' => 'tel', 'length' => 20, 'required' => false],
            'email' => ['label' => 'メールアドレス', 'type' => 'email', 'length' => 254, 'required' => true],
        ];
        $editErrors = $errors->getBag('updateUser');
    @endphp

    <main class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">ユーザー参照</h1>
            <x-ui.button variant="secondary" :href="route('admin.users.index')">ユーザー一覧へ戻る</x-ui.button>
        </div>

        <section data-detail-content class="space-y-5">
            @if ($user->trashed())
                <x-ui.alert>削除済みのユーザーです。</x-ui.alert>
            @endif

            @if (session('status'))
                <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
            @endif

            {{-- パスワードリセットのエラー（編集の入力エラーはポップアップ内に表示する） --}}
            @if ($errors->any())
                <x-ui.alert tone="error">{{ implode(' ', $errors->all()) }}</x-ui.alert>
            @endif

            <x-ui.panel>
                {{-- 参照のみ --}}
                <dl class="divide-y divide-stone-200">
                    @foreach ($fields as $name => $field)
                        <div class="grid gap-1 py-3 sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-4">
                            <dt class="font-medium text-stone-700">{{ $field['label'] }}</dt>
                            <dd class="min-w-0 wrap-anywhere">{{ $user->{$name} ?? '未登録' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @unless ($user->trashed())
                <div class="mt-5 flex flex-wrap gap-2">
                    {{-- ユーザー情報編集 --}}
                    <x-ui.button id="open-user-edit" aria-haspopup="dialog">ユーザー情報編集</x-ui.button>
                    {{-- パスワードリセット・ユーザー削除：確認ポップアップを開く --}}
                    <x-ui.button variant="secondary" aria-haspopup="dialog" data-confirm="user-password-reset"
                        :data-action="route('admin.users.password-reset.store', $user)"
                        :data-name="$user->full_name">パスワードリセット</x-ui.button>
                    <x-ui.button variant="secondary" aria-haspopup="dialog" data-confirm="user-delete"
                        :data-action="route('admin.users.destroy', $user)"
                        :data-name="$user->full_name">ユーザー削除</x-ui.button>
                </div>
                @endunless
            </x-ui.panel>

            @unless ($user->trashed())
            {{-- ユーザー情報編集ポップアップ（入力エラーで戻ったときは開いた状態にする） --}}
            <dialog id="user-edit" aria-labelledby="user-edit-title"
                @if ($editErrors->any()) data-reopen @endif
                class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-xl overflow-y-auto rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <h2 id="user-edit-title" class="text-xl font-semibold">ユーザー情報編集</h2>
                    {{-- × --}}
                    <form method="dialog">
                        <x-ui.button type="submit" variant="secondary" class="size-11"
                            aria-label="編集画面を閉じる">×</x-ui.button>
                    </form>
                </div>

                <form id="user-edit-form" method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="space-y-1">
                        <p class="text-sm font-semibold">社員ID</p>
                        <p>{{ $user->employee_id }}</p>
                    </div>

                    @foreach ($fields as $name => $field)
                        @continue(! isset($field['type']))
                        <x-ui.input :label="$field['label']" :id="'edit_'.$name" :name="$name"
                            :type="$field['type']" :maxlength="$field['length']" autocomplete="off"
                            :value="old($name, $user->{$name})" :error="$editErrors->first($name)"
                            :required="$field['required']" />
                    @endforeach

                    <div class="flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
                        {{-- キャンセル --}}
                        <x-ui.button variant="secondary" data-cancel>キャンセル</x-ui.button>
                        {{-- 完了 --}}
                        <x-ui.button type="submit">完了</x-ui.button>
                    </div>
                </form>
            </dialog>

            @endunless
        </section>

        @unless ($user->trashed())
            @include('admin.users.confirm-dialogs')
        @endunless
    </main>

    @unless ($user->trashed())
        @push('scripts')
            <script src="{{ asset('js/admin-user-edit.js') }}" defer></script>
        @endpush
    @endunless
</x-layouts.app>
