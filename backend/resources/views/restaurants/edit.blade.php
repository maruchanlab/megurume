<x-layouts.app title="店舗情報編集・削除">
    @push('styles')
        <style>
            @scope (.restaurant-form) {
                .modal {
                    position: fixed;
                    inset: 0;
                    background: rgba(28, 25, 23, 0.4);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    padding: 1rem;
                    z-index: 1000;
                }

                .modal[hidden] {
                    display: none;
                }

                .modal-content {
                    position: relative;
                    width: min(28rem, 100%);
                    max-height: 90dvh;
                    overflow-y: auto;
                    border-radius: 0.375rem;
                    padding: 1.5rem;
                    background: #ffffff;
                    border: 1px solid #d6d3d1;
                    color: #1c1917;
                }

                .preview-area {
                    width: 100%;
                    height: 14rem;
                    margin: 1rem 0;
                    border-radius: 0.375rem;
                    border: 1px solid #e7e5e4;
                    background: #fafaf9;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    overflow: hidden;
                }

                .preview-area img {
                    max-width: 100%;
                    max-height: 100%;
                    object-fit: contain;
                }

                .selected-file-row {
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                    margin: 0.375rem 0;
                }

                .selected-file-row input {
                    flex: 1 1 auto;
                    max-width: 20rem;
                    min-height: 2.5rem;
                    padding: 0.375rem 0.75rem;
                    border: 1px solid #d6d3d1;
                    border-radius: 0.375rem;
                    background: #fafaf9;
                    color: #1c1917;
                    font-size: 0.875rem;
                }

                .remove-file {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: 2.25rem;
                    height: 2.25rem;
                    border: 1px solid #d6d3d1;
                    border-radius: 0.375rem;
                    background: #ffffff;
                    color: #991b1b;
                    font-size: 1.125rem;
                    font-weight: 600;
                    cursor: pointer;
                }

                .remove-file:hover {
                    background: #fef2f2;
                    border-color: #fca5a5;
                }

                .genre-list {
                    display: none;
                    flex-wrap: wrap;
                    gap: 0.5rem;
                    margin-top: 0.75rem;
                    padding: 0.75rem;
                    border: 1px solid #d6d3d1;
                    border-radius: 0.375rem;
                    background: #fafaf9;
                }

                .genre-list.open {
                    display: flex;
                }

                .genre-option {
                    min-height: 2.25rem;
                    padding: 0.375rem 0.875rem;
                    border: 1px solid #d6d3d1;
                    background: #ffffff;
                    color: #292524;
                    border-radius: 9999px;
                    font-size: 0.875rem;
                    font-weight: 500;
                    cursor: pointer;
                    transition: background-color 150ms, border-color 150ms, color 150ms;
                }

                .genre-option:hover {
                    background: #f5f5f4;
                }

                .genre-option.selected {
                    background: #fffbeb;
                    border-color: #b45309;
                    color: #78350f;
                    font-weight: 600;
                }

                .closed-day-button {
                    width: 100%;
                    min-height: 2.75rem;
                    border: 1px solid #a8a29e;
                    border-radius: 0.375rem;
                    background: #ffffff;
                    color: #292524;
                    cursor: pointer;
                    font-size: 0.875rem;
                    font-weight: 500;
                    transition: background-color 150ms, border-color 150ms, color 150ms;
                }

                .closed-day-button:hover {
                    background: #f5f5f4;
                }

                .closed-day-button.selected {
                    background: #fffbeb;
                    border-color: #b45309;
                    color: #78350f;
                    font-weight: 600;
                }

                .existing-image-list {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 0.75rem;
                    margin: 0.5rem 0;
                }

                .existing-image-item {
                    position: relative;
                    display: inline-flex;
                    align-items: center;
                }

                .existing-image-item img {
                    width: 9rem;
                    height: 6.5rem;
                    object-fit: cover;
                    border-radius: 0.375rem;
                    border: 1px solid #d6d3d1;
                }

                .image-remove-button {
                    position: absolute;
                    top: -0.5rem;
                    right: -0.5rem;
                    width: 1.75rem;
                    height: 1.75rem;
                    border: none;
                    border-radius: 9999px;
                    background: #991b1b;
                    color: #ffffff;
                    font-size: 1.125rem;
                    font-weight: 700;
                    line-height: 1;
                    cursor: pointer;
                }

                .image-remove-button:hover {
                    background: #7f1d1d;
                }
            }
        </style>
    @endpush

    <main class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">店舗情報編集・削除</h1>
            <x-ui.button variant="secondary" :href="route('restaurants.show', $restaurant)">詳細へ戻る</x-ui.button>
        </div>

        @if ($errors->any())
            <x-ui.alert tone="error">
                入力内容を確認してください。
                @foreach ($errors->all() as $error)
                    <br>{{ $error }}
                @endforeach
            </x-ui.alert>
        @endif

        <x-ui.panel class="restaurant-form">

        <form
            id="editForm"
            method="POST"
            action="{{ route('restaurants.update', $restaurant) }}"
            enctype="multipart/form-data"
            class="space-y-6">
            @csrf
            @method('PUT')

            <!-- 店舗名 -->
            <div class="space-y-1.5">
                <label for="name" class="block text-sm font-semibold text-stone-800">
                    店舗名 <span class="text-red-700">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $restaurant->name) }}"
                    maxlength="150"
                    class="block min-h-11 w-full rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                    required>
                @error('name')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <!-- 住所 -->
            <div class="space-y-1.5">
                <label for="address" class="block text-sm font-semibold text-stone-800">
                    住所 <span class="text-red-700">*</span>
                </label>
                <input
                    type="text"
                    id="address"
                    name="address"
                    value="{{ old('address', $restaurant->address) }}"
                    maxlength="255"
                    class="block min-h-11 w-full rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                    required>
                @error('address')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <!-- 電話番号 -->
            <div class="space-y-1.5">
                <label for="phone_number" class="block text-sm font-semibold text-stone-800">電話番号</label>
                <input
                    type="tel"
                    id="phone_number"
                    name="phone_number"
                    value="{{ old('phone_number', $restaurant->phone_number) }}"
                    maxlength="20"
                    class="block min-h-11 w-full rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 sm:max-w-sm">
                @error('phone_number')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <!-- 店休日 -->
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-stone-800">店休日</label>

                <div class="grid max-w-xs grid-cols-7 gap-1 sm:gap-2">
                    @foreach (['月', '火', '水', '木', '金', '土', '日'] as $day)
                    <button
                        type="button"
                        class="closed-day-button"
                        data-day="{{ $day }}"
                        onclick="toggleClosedDay(this)">
                        {{ $day }}
                    </button>
                    @endforeach
                </div>

                <input
                    type="hidden"
                    id="closed_days"
                    name="closed_days"
                    value="{{ old('closed_days', $restaurant->closed_days) }}">

                @error('closed_days')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <!-- 価格帯 -->
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-stone-800">価格帯</label>

                <div class="grid max-w-sm grid-cols-[auto_minmax(0,1fr)_auto_auto_minmax(0,1fr)] items-center gap-1.5 sm:gap-2">
                    <label for="price_min" class="text-sm font-medium text-stone-700">￥</label>
                    <input
                        type="number"
                        id="price_min"
                        aria-label="最低価格"
                        class="block min-h-11 w-full min-w-0 rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                        name="price_min"
                        value="{{ old('price_min', $restaurant->price_min) }}"
                        min="0">

                    <span class="text-stone-600">～</span>

                    <label for="price_max" class="text-sm font-medium text-stone-700">￥</label>
                    <input
                        type="number"
                        id="price_max"
                        aria-label="最高価格"
                        class="block min-h-11 w-full min-w-0 rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                        name="price_max"
                        value="{{ old('price_max', $restaurant->price_max) }}"
                        min="0">
                </div>

                @error('price_min')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror

                @error('price_max')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <!-- ジャンル -->
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-stone-800">
                    ジャンル <span class="text-red-700">*</span>
                </label>

                <div>
                    <x-ui.button variant="secondary" onclick="toggleGenreList()">ジャンルを選択</x-ui.button>
                </div>

                <div id="genreList" class="genre-list">
                    @foreach ($genres as $genre)
                    <button
                        type="button"
                        class="genre-option"
                        data-id="{{ $genre->id }}"
                        data-name="{{ $genre->name }}"
                        onclick="toggleGenre(this)">
                        {{ $genre->name }}
                    </button>
                    @endforeach
                </div>

                @for ($i = 1; $i <= 5; $i++)
                    <input
                    type="hidden"
                    id="genre_id_{{ $i }}"
                    name="genre_id_{{ $i }}"
                    value="{{ old('genre_id_' . $i, $restaurant->{'genre_id_' . $i}) }}">

                    @error('genre_id_' . $i)
                    <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                    @enderror
                    @endfor

                    <p id="genreError" class="text-sm text-red-800" role="alert"></p>
            </div>

            <!-- 健康ランチ手当 -->
            <div class="space-y-1.5 border-t border-stone-200 pt-5">
                <label class="block text-sm font-semibold text-stone-800">健康ランチ手当対象</label>

                @if ($isAdmin)
                <div class="flex flex-wrap items-center gap-5 pt-1 text-sm">
                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <input
                            type="radio"
                            name="is_healthy_lunch_eligible"
                            value="1"
                            class="size-4 accent-amber-800"
                            {{ (string) old(
                                'is_healthy_lunch_eligible',
                                (int) $restaurant->is_healthy_lunch_eligible
                            ) === '1' ? 'checked' : '' }}>
                        対象
                    </label>

                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <input
                            type="radio"
                            name="is_healthy_lunch_eligible"
                            value="0"
                            class="size-4 accent-amber-800"
                            {{ (string) old(
                                'is_healthy_lunch_eligible',
                                (int) $restaurant->is_healthy_lunch_eligible
                            ) === '0' ? 'checked' : '' }}>
                        対象外
                    </label>
                </div>
                @else
                <div class="space-y-1 text-sm">
                    <p>
                        @if ($restaurant->is_healthy_lunch_eligible)
                            <x-ui.badge tone="success">対象</x-ui.badge>
                        @else
                            <x-ui.badge tone="neutral">対象外</x-ui.badge>
                        @endif
                    </p>
                    <p class="text-stone-600">この項目は管理者のみ変更できます。</p>
                </div>
                @endif
            </div>

            <!-- 店舗写真 -->
            <div class="space-y-1.5 border-t border-stone-200 pt-5">
                <label class="block text-sm font-semibold text-stone-800">店舗写真</label>

                <div class="rounded-md border border-stone-200 bg-stone-50 p-3 space-y-2">
                    @if ($restaurant->store_image)
                    <div class="existing-image-list">
                        <div class="existing-image-item">
                            <img
                                src="{{ asset('storage/' . $restaurant->store_image) }}"
                                alt="現在の店舗写真">

                            <button
                                type="button"
                                class="image-remove-button"
                                onclick="removeExistingImage(this)"
                                aria-label="現在の店舗写真を削除">
                                ×
                            </button>

                            <input
                                type="checkbox"
                                name="remove_store_image"
                                value="1"
                                hidden
                                {{ old('remove_store_image') ? 'checked' : '' }}>
                        </div>
                    </div>
                    @endif

                    <p class="text-sm text-stone-600">新しい写真を選択すると差し替えられます。</p>

                    <div id="storeFileList"></div>

                    <x-ui.button variant="secondary" onclick="openPhotoDialog('store')">ファイルを選択</x-ui.button>

                    <input
                        type="file"
                        id="store_image"
                        name="store_image"
                        accept="image/jpeg,image/png,image/webp"
                        hidden>

                    <input
                        type="file"
                        id="store_picker"
                        accept="image/jpeg,image/png,image/webp"
                        hidden>

                    <p class="photo-requirements text-sm text-stone-600">JPEG・PNG・WebP（大きい写真は自動で圧縮されます／1枚5 MiBまで）</p>
                    <p id="restaurant-photo-status" data-restaurant-photo-status role="status" class="photo-requirements text-sm text-stone-600" hidden></p>
                    <p id="restaurant-photo-error" data-restaurant-photo-error role="alert" class="text-sm text-red-800" hidden></p>
                </div>
                @error('store_image')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <!-- 料理写真 -->
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-stone-800">料理写真（最大5枚）</label>

                <div class="rounded-md border border-stone-200 bg-stone-50 p-3 space-y-2">
                    <div class="existing-image-list">
                        @for ($i = 1; $i <= 5; $i++)
                            @php
                            $column='food_image_' . $i;
                            $image=$restaurant->$column;
                            @endphp

                            @if ($image)
                            <div class="existing-image-item">
                                <img
                                    src="{{ asset('storage/' . $image) }}"
                                    alt="料理写真{{ $i }}">

                                <button
                                    type="button"
                                    class="image-remove-button"
                                    onclick="removeExistingImage(this)"
                                    aria-label="料理写真{{ $i }}を削除">
                                    ×
                                </button>

                                <input
                                    type="checkbox"
                                    class="existing-food-remove"
                                    name="remove_food_images[]"
                                    value="{{ $i }}"
                                    hidden
                                    {{ in_array(
                            (string) $i,
                            old('remove_food_images', [])
                        ) ? 'checked' : '' }}
                                    onchange="updateFoodPhotoCount()">
                            </div>
                            @endif
                            @endfor
                    </div>

                    <div id="foodFileList"></div>

                    <p class="text-sm text-stone-600">追加する料理写真を選択してください。</p>

                    <x-ui.button variant="secondary" onclick="openPhotoDialog('food')">ファイルを選択</x-ui.button>

                    <input
                        type="file"
                        id="food_images"
                        name="food_images[]"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        hidden>

                    <input
                        type="file"
                        id="food_picker"
                        accept="image/jpeg,image/png,image/webp"
                        hidden>
                </div>

                @error('food_images')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror

                @error('food_images.*')
                <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>


            <!-- 編集確認ポップアップ -->
            <div id="editModal" class="modal" hidden>
                <div class="modal-content">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h3 class="text-xl font-semibold">店舗情報の編集確認</h3>
                        <x-ui.button variant="secondary" class="size-11" onclick="closeEditModal()" aria-label="編集確認を閉じる">×</x-ui.button>
                    </div>

                    <p class="text-sm text-stone-800">この店舗情報を編集します。</p>

                    <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
                        <x-ui.button variant="secondary" onclick="closeEditModal()">キャンセル</x-ui.button>
                        <x-ui.button onclick="submitEditForm()">編集する</x-ui.button>
                    </div>
                </div>
            </div>

            <!-- 写真確認ポップアップ -->
            <div id="photoModal" class="modal" hidden>
                <div class="modal-content">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 id="modalTitle" class="text-xl font-semibold">写真</h3>
                        <x-ui.button variant="secondary" class="size-11" onclick="closePhotoDialog()" aria-label="写真確認を閉じる">×</x-ui.button>
                    </div>

                    <p id="restaurant-photo-modal-status" data-restaurant-photo-status role="status" class="photo-requirements mt-2 text-sm text-stone-600" hidden></p>
                    <p id="restaurant-photo-modal-error" data-restaurant-photo-error role="alert" class="mt-2 text-sm text-red-800" hidden></p>
                    <div class="preview-area">
                        <img
                            id="previewImage"
                            src=""
                            alt="選択した写真">
                    </div>

                    <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
                        <x-ui.button variant="secondary" onclick="reselectPhoto()">再選択</x-ui.button>
                        <x-ui.button onclick="confirmPhoto()">登録</x-ui.button>
                    </div>
                </div>
            </div>
        </form>

        <!-- 編集・キャンセル・削除ボタン -->
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-5">

            <!-- 左側：キャンセル -->
            <div>
                <x-ui.button variant="secondary" :href="route('home')">キャンセル</x-ui.button>
            </div>

            <!-- 右側：編集・削除 -->
            <div class="flex flex-wrap items-center gap-2">

                <!-- 削除フォーム -->
                <form
                    id="deleteForm"
                    method="POST"
                    action="{{ route('restaurants.destroy', $restaurant) }}">
                    @csrf
                    @method('DELETE')

                    <x-ui.button variant="danger" onclick="openDeleteModal()">削除</x-ui.button>

                    <!-- 削除確認ポップアップ -->
                    <div id="deleteModal" class="modal" hidden>
                        <div class="modal-content">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <h3 class="text-xl font-semibold">店舗情報の削除確認</h3>
                                <x-ui.button variant="secondary" class="size-11" onclick="closeDeleteModal()" aria-label="削除確認を閉じる">×</x-ui.button>
                            </div>

                            <p class="text-sm text-stone-800">「{{ $restaurant->name }}」の店舗情報を削除します。</p>

                            <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-4">
                                <x-ui.button variant="secondary" onclick="closeDeleteModal()">キャンセル</x-ui.button>
                                <x-ui.button type="submit" variant="danger">削除する</x-ui.button>
                            </div>
                        </div>
                    </div>
                </form>

                <x-ui.button onclick="openEditModal()">編集</x-ui.button>
            </div>
        </div>
        </x-ui.panel>
    </main>

    @push('scripts')
        <script src="{{ asset('js/image-compressor.js') }}"></script>
        <script src="{{ asset('js/restaurant-photo-input.js') }}"></script>
        <script>
            const storeInput = document.getElementById('store_image');
            const foodInput = document.getElementById('food_images');

            const storePicker = document.getElementById('store_picker');
            const foodPicker = document.getElementById('food_picker');

            let storeFile = null;
            let foodFiles = [];

            let pendingStore = null;
            let pendingFood = null;

            let currentType = null;
            let previewUrls = [];
            let photoSelectionSeq = 0;

            // 既存料理写真のうち残す枚数
            function remainingExistingFoodCount() {
                const total = document.querySelectorAll(
                    '.existing-food-remove'
                ).length;

                const removed = document.querySelectorAll(
                    '.existing-food-remove:checked'
                ).length;

                return total - removed;
            }

            // 料理写真の合計枚数を確認
            function updateFoodPhotoCount() {
                const total =
                    remainingExistingFoodCount() + foodFiles.length;

                if (total > 5) {
                    showRestaurantPhotoError('料理写真は合計5枚までです。');
                }
            }

            // 写真選択画面を開く
            function openPhotoDialog(type) {
                photoSelectionSeq++;
                cancelRestaurantPhotoPreparation();
                showRestaurantPhotoError();
                currentType = type;

                if (type === 'food') {
                    const total =
                        remainingExistingFoodCount() + foodFiles.length;

                    if (total >= 5) {
                        showRestaurantPhotoError('料理写真は合計5枚までです。');
                        return;
                    }

                    pendingFood = null;
                } else {
                    pendingStore = storeFile;
                }

                document.getElementById('modalTitle').textContent =
                    type === 'store' ? '店舗写真' : '料理写真';

                reselectPhoto();
            }

            // ファイルを選択
            function reselectPhoto() {
                const picker = currentType === 'store' ?
                    storePicker :
                    foodPicker;

                picker.value = '';

                picker.onchange = async function() {
                    if (this.files.length === 0) {
                        return;
                    }

                    const seq = ++photoSelectionSeq;
                    const selectedType = currentType;
                    const prepared = await prepareRestaurantPhoto(this.files[0]);
                    if (!prepared || seq !== photoSelectionSeq || selectedType !== currentType) {
                        return;
                    }

                    if (selectedType === 'store') {
                        pendingStore = prepared;
                    } else {
                        pendingFood = prepared;
                    }

                    showPreview();
                };

                picker.click();
            }

            // 写真プレビュー
            function showPreview() {
                clearPreviewUrls();

                const previewImage =
                    document.getElementById('previewImage');

                const file = currentType === 'store' ?
                    pendingStore :
                    pendingFood;

                if (!file) {
                    return;
                }

                const url = URL.createObjectURL(file);
                previewUrls.push(url);

                previewImage.src = url;

                document.getElementById('photoModal').hidden = false;
            }

            // 写真を確定
            function confirmPhoto() {
                if (currentType === 'store') {
                    if (!pendingStore) {
                        return;
                    }

                    storeFile = pendingStore;

                    syncStoreInput();
                    renderStoreFile();

                } else {
                    if (!pendingFood) {
                        return;
                    }

                    const total =
                        remainingExistingFoodCount() + foodFiles.length;

                    if (total >= 5) {
                        showRestaurantPhotoError('料理写真は合計5枚までです。');
                        return;
                    }

                    foodFiles.push(pendingFood);

                    syncFoodInput();
                    renderFoodFiles();
                }

                closeModal();
            }

            // 店舗写真を送信用入力欄に反映
            function syncStoreInput() {
                const data = new DataTransfer();

                if (storeFile) {
                    data.items.add(storeFile);
                }

                storeInput.files = data.files;
            }

            // 料理写真を送信用入力欄に反映
            function syncFoodInput() {
                const data = new DataTransfer();

                foodFiles.forEach(file => {
                    data.items.add(file);
                });

                foodInput.files = data.files;
            }

            // 店舗写真の表示
            function renderStoreFile() {
                const area = document.getElementById('storeFileList');
                area.innerHTML = '';

                if (!storeFile) {
                    return;
                }

                const item = createFileItem(storeFile.name, () => {
                    storeFile = null;

                    syncStoreInput();
                    renderStoreFile();
                });

                area.appendChild(item);
            }

            // 料理写真の表示
            function renderFoodFiles() {
                const area = document.getElementById('foodFileList');
                area.innerHTML = '';

                foodFiles.forEach((file, index) => {
                    const item = createFileItem(file.name, () => {
                        foodFiles.splice(index, 1);

                        syncFoodInput();
                        renderFoodFiles();
                    });

                    area.appendChild(item);
                });
            }

            // ファイル名と削除ボタンを作成
            function createFileItem(fileName, removeFunction) {
                const item = document.createElement('div');
                item.className = 'selected-file-row';

                const name = document.createElement('input');
                name.type = 'text';
                name.value = fileName;
                name.readOnly = true;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'remove-file';
                remove.textContent = '×';
                remove.title = '写真を削除';

                remove.addEventListener('click', removeFunction);

                item.appendChild(name);
                item.appendChild(remove);

                return item;
            }

            // ポップアップを閉じる
            function closePhotoDialog() {
                closeModal();
            }

            function closeModal() {
                photoSelectionSeq++;
                cancelRestaurantPhotoPreparation();
                showRestaurantPhotoError();
                document.getElementById('photoModal').hidden = true;

                clearPreviewUrls();

                document.getElementById('previewImage').src = '';

                pendingStore = null;
                pendingFood = null;
                currentType = null;
            }

            // プレビューURLを解放
            function clearPreviewUrls() {
                previewUrls.forEach(url => {
                    URL.revokeObjectURL(url);
                });

                previewUrls = [];
            }

            // 最初の表示
            renderStoreFile();
            renderFoodFiles();

            // ジャンル
            let selectedGenreIds = [];

            function toggleGenreList() {
                document.getElementById('genreList')
                    .classList.toggle('open');
            }

            function toggleGenre(button) {
                const id = button.dataset.id;

                if (selectedGenreIds.includes(id)) {
                    selectedGenreIds = selectedGenreIds.filter(
                        genreId => genreId !== id
                    );

                    button.classList.remove('selected');

                } else {
                    if (selectedGenreIds.length >= 5) {
                        alert('ジャンルは最大5つまでです。');
                        return;
                    }

                    selectedGenreIds.push(id);
                    button.classList.add('selected');
                }

                updateSelectedGenres();
            }

            function updateSelectedGenres() {
                for (let i = 1; i <= 5; i++) {
                    document.getElementById(`genre_id_${i}`).value =
                        selectedGenreIds[i - 1] || '';
                }

                document.getElementById('genreError').textContent = '';
            }

            function initializeGenres() {
                for (let i = 1; i <= 5; i++) {
                    const id = document.getElementById(
                        `genre_id_${i}`
                    ).value;

                    if (id && !selectedGenreIds.includes(String(id))) {
                        selectedGenreIds.push(String(id));

                        const button = document.querySelector(
                            `.genre-option[data-id="${id}"]`
                        );

                        if (button) {
                            button.classList.add('selected');
                        }
                    }
                }

                updateSelectedGenres();
            }

            // 店休日
            let selectedClosedDays = [];

            function toggleClosedDay(button) {
                const day = button.dataset.day;

                if (selectedClosedDays.includes(day)) {
                    selectedClosedDays = selectedClosedDays.filter(
                        selectedDay => selectedDay !== day
                    );

                    button.classList.remove('selected');

                } else {
                    selectedClosedDays.push(day);
                    button.classList.add('selected');
                }

                updateClosedDays();
            }

            function updateClosedDays() {
                document.getElementById('closed_days').value =
                    selectedClosedDays.join('、');
            }

            function initializeClosedDays() {
                const oldValue =
                    document.getElementById('closed_days').value;

                if (oldValue) {
                    selectedClosedDays = oldValue.split('、');
                }

                document.querySelectorAll(
                    '.closed-day-button'
                ).forEach(button => {
                    if (selectedClosedDays.includes(button.dataset.day)) {
                        button.classList.add('selected');
                    }
                });
            }

            // 編集確認
            function openEditModal() {
                if (selectedGenreIds.length === 0) {
                    document.getElementById('genreError').textContent =
                        'ジャンルを1つ以上選択してください。';
                    return;
                }

                const form = document.getElementById('editForm');

                if (!form.reportValidity()) {
                    return;
                }

                document.getElementById('editModal').hidden = false;
            }

            function closeEditModal() {
                document.getElementById('editModal').hidden = true;
            }

            function submitEditForm() {
                document.getElementById('editForm').submit();
            }

            // 削除確認
            function openDeleteModal() {
                document.getElementById('deleteModal').hidden = false;
            }

            function closeDeleteModal() {
                document.getElementById('deleteModal').hidden = true;
            }
            // 削除対象にした画像を画面上で非表示にする
            function toggleImageRemoval(checkbox) {
                const imageItem = checkbox.closest('.existing-image-item');

                if (!imageItem) {
                    return;
                }

                imageItem.style.display = checkbox.checked ? 'none' : '';
            }
            // 既存画像の削除指定
            function removeExistingImage(button) {
                const item = button.closest('.existing-image-item');

                if (!item) return;

                // 削除指定のチェックボックスをオンにする
                const checkbox = item.querySelector('input[type="checkbox"]');

                if (checkbox) {
                    checkbox.checked = true;
                    checkbox.dispatchEvent(new Event('change'));
                }

                // 画面から画像を非表示にする
                item.style.display = 'none';
            }
            // バリデーションエラーなどで再表示された場合の復元
            document.querySelectorAll(
                '.existing-image-item input[type="checkbox"]'
            ).forEach(checkbox => {
                toggleImageRemoval(checkbox);
            });
            // 価格帯の入力チェック
            const priceMin = document.getElementById('price_min');
            const priceMax = document.getElementById('price_max');

            // 下限の入力に合わせて上限の最小値を変更
            priceMin.addEventListener('input', function() {
                priceMax.min = priceMin.value || 0;
            });

            // 上限の入力に合わせて下限の最大値を変更
            priceMax.addEventListener('input', function() {
                priceMin.max = priceMax.value || '';
            });

            initializeClosedDays();
            initializeGenres();
        </script>
    @endpush
</x-layouts.app>
