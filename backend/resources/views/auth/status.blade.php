<x-layouts.page title="ホーム" content-width="max-w-3xl">
    <x-ui.alert tone="success">{{ $message }}</x-ui.alert>

    <x-ui.panel>
        <h2 class="mb-3 text-lg font-semibold">ログイン情報</h2>
        <dl class="divide-y divide-stone-200">
            <div class="grid gap-1 py-3 sm:grid-cols-[9rem_minmax(0,1fr)]">
                <dt class="text-sm font-medium text-stone-700">氏名</dt>
                <dd class="wrap-anywhere">{{ $user->full_name }}</dd>
            </div>
            <div class="grid gap-1 py-3 sm:grid-cols-[9rem_minmax(0,1fr)]">
                <dt class="text-sm font-medium text-stone-700">社員ID</dt>
                <dd class="wrap-anywhere">{{ $user->employee_id }}</dd>
            </div>
        </dl>
    </x-ui.panel>
</x-layouts.page>
