<x-layouts.page title="メールプレビュー" content-width="max-w-3xl">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('admin.users.index')">ユーザー一覧へ戻る</x-ui.button>
    </x-slot:actions>

    <x-ui.alert>デモモードです。メールは送信していません。</x-ui.alert>

    <x-ui.panel class="space-y-4">
        <dl class="grid gap-2 text-sm sm:grid-cols-[4rem_minmax(0,1fr)]">
            <dt class="font-semibold text-stone-700">宛先</dt>
            <dd class="wrap-anywhere">{{ $to }}</dd>
            <dt class="font-semibold text-stone-700">件名</dt>
            <dd class="wrap-anywhere">{{ $subject }}</dd>
        </dl>

        @php
            $policy = "<meta http-equiv=\"Content-Security-Policy\" content=\"default-src 'none'; style-src 'unsafe-inline'\">";
            $previewDocument = str_replace('<head>', '<head>'.$policy, $html);
        @endphp
        <iframe title="メール本文" sandbox referrerpolicy="no-referrer" srcdoc="{{ $previewDocument }}"
            class="h-[32rem] w-full rounded-md border border-stone-200 bg-white"></iframe>

        @if ($resetPath !== null)
            <x-ui.button :href="$resetPath" target="_blank" rel="noreferrer">パスワード再設定画面を開く</x-ui.button>
        @endif
    </x-ui.panel>
</x-layouts.page>
