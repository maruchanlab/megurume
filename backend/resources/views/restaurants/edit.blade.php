<x-layouts.app title="店舗情報編集・削除">
    @push('styles')
        <style>
            @scope (.restaurant-form) {
        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal[hidden] {
            display: none;
        }

        .modal-content {
            position: relative;
            width: min(24rem, calc(100% - 2rem));
            border-radius: 0.5rem;
            max-height: 80vh;
            overflow-y: auto;
            padding: 20px;
            background: white;
            border: 1px solid #999;
            text-align: center;
        }

        .close-button {
            position: absolute;
            top: 8px;
            right: 10px;
            border: none;
            background: none;
            font-size: 24px;
            cursor: pointer;
        }

        .preview-area {
            width: 200px;
            height: 130px;
            margin: 20px auto;
            border: 2px solid #555;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .preview-area img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
        }

        .selected-file-row {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 5px 0;
        }

        .selected-file-row input {
            width: min(220px, 100%);
        }

        .remove-file {
            border: none;
            background: none;
            color: red;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }

        .genre-select-button {
            padding: 8px 16px;
            border: 1px solid #888;
            background: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .genre-list {
            display: none;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 10px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .genre-list.open {
            display: flex;
        }

        .genre-option {
            padding: 6px 12px;
            border: 1px solid #aaa;
            background: white;
            border-radius: 15px;
            cursor: pointer;
        }

        .genre-option.selected {
            background: #d6eaff;
            border-color: #4285c5;
            color: #17558c;
        }

        .selected-genres {
            margin-top: 10px;
        }

        /* 店休日ボタン */
        .closed-day-button {
            width: 100%;
            min-height: 44px;
            border: 1px solid #aaa;
            border-radius: 5px;
            background: white;
            cursor: pointer;
            font-size: 14px;
        }

        .closed-day-button.selected {
            background: #d6eaff;
            border-color: #4285c5;
            color: #17558c;
        }

        /* 登録済み写真 */
        .existing-image-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin: 10px 0;
        }

        .existing-image-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .existing-image-item img {
            width: 65px;
            height: 55px;
            object-fit: cover;
        }

        .error {
            color: red;
        }

        /* 各入力項目 */
        #editForm>div:not(.modal) {
            margin-bottom: 22px;
        }

        /* 項目名 */
        #editForm>div:not(.modal)>label:first-child {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        /* テキスト・数値入力欄 */
        #editForm input[type="text"],
        #editForm input[type="tel"],
        #editForm input[type="number"] {
            display: block;
            width: 100%;
            max-width: 400px;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        /* 健康ランチ手当 */
        .health-lunch-options {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .health-lunch-options label {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* 写真選択ボタン */
        #editForm button:not(.closed-day-button):not(.genre-option):not(.genre-select-button) {
            cursor: pointer;
        }

        /* 編集・キャンセル・削除ボタン */
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        /* キャンセル */
        .form-actions-left a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
        }

        .form-actions-left a:hover {
            text-decoration: underline;
        }

        /* 編集・削除 */
        .form-actions-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* 編集・削除ボタン */
        .form-actions-right>button,
        .form-actions-right form>button {
            padding: 10px 24px;
            border: 1px solid #888;
            border-radius: 5px;
            background: white;
            color: #333;
            font-size: 15px;
            cursor: pointer;
        }

        /* 編集・削除ボタンのホバー */
        .form-actions-right>button:hover,
        .form-actions-right form>button:hover {
            background: #eee;
        }

        /* 削除ボタン */
        .form-actions .delete-button {
            color: #d33;
            border-color: #d33;
        }

        .form-actions .delete-button:hover {
            background: #fff0f0;
        }

        /* 削除フォーム */
        .form-actions form {
            margin: 0;
        }

        /* エラー */
        .error {
            margin-top: 5px;
        }

        /* スマートフォン */
        @media (max-width: 600px) {
            .form-actions {
                flex-wrap: wrap;
            }
        }

        /* 必須マーク */
        .required-mark {
            color: red;
            font-size: 14px;
            font-weight: bold;
            vertical-align: super;
            margin-left: 3px;
        }

        .existing-image-item {
            position: relative;
            display: inline-flex;
            align-items: center;
            margin: 10px;
        }

        .existing-image-item img {
            width: 150px;
            height: 110px;
            object-fit: cover;
            border-radius: 5px;
        }

        .image-remove-button {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 28px;
            height: 28px;
            border: none;
            border-radius: 50%;
            background: #e53935;
            color: white;
            font-size: 21px;
            font-weight: bold;
            line-height: 1;
            cursor: pointer;
        }

        .image-remove-button:hover {
            background: #b71c1c;
        }
            }
        </style>
    @endpush

    <main class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <h1 class="border-b border-stone-300 pb-4 text-2xl font-semibold">店舗情報編集・削除</h1>

        <x-ui.panel class="restaurant-form">

        @if ($errors->any())
        <div class="error">
            <p>入力内容を確認してください。</p>

            @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
            @endforeach
        </div>
        @endif

        <form
            id="editForm"
            method="POST"
            action="{{ route('restaurants.update', $restaurant) }}"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- 店舗名 -->
            <div>
                <label for="name">
                    店舗名<span class="required-mark">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $restaurant->name) }}"
                    maxlength="150"
                    required>
                @error('name')
                <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <!-- 住所 -->
            <div>
                <label for="address">
                    住所<span class="required-mark">*</span>
                </label>
                <input
                    type="text"
                    id="address"
                    name="address"
                    value="{{ old('address', $restaurant->address) }}"
                    maxlength="255"
                    required>
                @error('address')
                <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <!-- 電話番号 -->
            <div>
                <label for="phone_number">電話番号</label>
                <input
                    type="tel"
                    id="phone_number"
                    name="phone_number"
                    value="{{ old('phone_number', $restaurant->phone_number) }}"
                    maxlength="20">
                @error('phone_number')
                <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <!-- 店休日 -->
            <div>
                <label>店休日</label>

                <div class="mt-2 grid max-w-xs grid-cols-7 gap-1 sm:gap-2">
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
                <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <!-- 価格帯 -->
            <div>
                <label>価格帯</label>

                <div class="grid max-w-sm grid-cols-[auto_minmax(0,1fr)_auto_auto_minmax(0,1fr)] items-center gap-1 sm:gap-2">
                    <label for="price_min">￥</label>
                    <input
                        type="number"
                        id="price_min"
                        aria-label="最低価格"
                        class="w-full min-w-0"
                        name="price_min"
                        value="{{ old('price_min', $restaurant->price_min) }}"
                        min="0">

                    <span>～</span>

                    <label for="price_max">￥</label>
                    <input
                        type="number"
                        id="price_max"
                        aria-label="最高価格"
                        class="w-full min-w-0"
                        name="price_max"
                        value="{{ old('price_max', $restaurant->price_max) }}"
                        min="0">
                </div>

                @error('price_min')
                <p class="error">{{ $message }}</p>
                @enderror

                @error('price_max')
                <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <!-- ジャンル -->
            <div>
                <label>
                    ジャンル<span class="required-mark">*</span>
                </label>

                <div>
                    <button
                        type="button"
                        class="genre-select-button"
                        onclick="toggleGenreList()">
                        ジャンルを選択
                    </button>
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
                    <p class="error">{{ $message }}</p>
                    @enderror
                    @endfor

                    <p id="genreError" class="error"></p>
            </div>

            <!-- 健康ランチ手当 -->
            <div>
                <label>健康ランチ手当対象</label>

                @if ($isAdmin)
                <div class="health-lunch-options">
                    <label>
                        <input
                            type="radio"
                            name="is_healthy_lunch_eligible"
                            value="1"
                            {{ (string) old(
                                'is_healthy_lunch_eligible',
                                (int) $restaurant->is_healthy_lunch_eligible
                            ) === '1' ? 'checked' : '' }}>
                        対象
                    </label>

                    <label>
                        <input
                            type="radio"
                            name="is_healthy_lunch_eligible"
                            value="0"
                            {{ (string) old(
                                'is_healthy_lunch_eligible',
                                (int) $restaurant->is_healthy_lunch_eligible
                            ) === '0' ? 'checked' : '' }}>
                        対象外
                    </label>
                </div>
                @else
                <p>
                    {{ $restaurant->is_healthy_lunch_eligible
                        ? '対象'
                        : '対象外' }}
                </p>
                <p>この項目は管理者のみ変更できます。</p>
                @endif
            </div>

            <!-- 店舗写真 -->
            <div>
                <label>店舗写真</label>

                @if ($restaurant->store_image)
                <div class="existing-image-list">
                    <div class="existing-image-item">
                        <img
                            src="{{ asset('storage/' . $restaurant->store_image) }}"
                            alt="現在の店舗写真">

                        <button
                            type="button"
                            class="image-remove-button"
                            onclick="removeExistingImage(this)">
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

                <p>新しい写真を選択すると差し替えられます。</p>

                <div id="storeFileList"></div>

                <button
                    type="button"
                    onclick="openPhotoDialog('store')">
                    ファイルを選択
                </button>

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

                <p class="photo-requirements mt-1 text-sm text-stone-600">JPEG・PNG・WebP（大きい写真は自動で圧縮されます／1枚5 MiBまで）</p>
                <p id="restaurant-photo-status" data-restaurant-photo-status role="status" class="photo-requirements mt-1 text-sm text-stone-600" hidden></p>
                <p id="restaurant-photo-error" data-restaurant-photo-error role="alert" class="mt-2 text-sm text-red-800" hidden></p>
                @error('store_image')
                <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <!-- 料理写真 -->
            <div>
                <label>料理写真（最大5枚）</label>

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
                                onclick="removeExistingImage(this)">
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

                <p>追加する料理写真を選択してください。</p>

                <button
                    type="button"
                    onclick="openPhotoDialog('food')">
                    ファイルを選択
                </button>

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

                @error('food_images')
                <p class="error">{{ $message }}</p>
                @enderror

                @error('food_images.*')
                <p class="error">{{ $message }}</p>
                @enderror
            </div>


            <!-- 編集確認ポップアップ -->
            <div id="editModal" class="modal" hidden>
                <div class="modal-content">

                    <button
                        type="button"
                        class="close-button"
                        onclick="closeEditModal()">
                        ×
                    </button>

                    <p>この店舗情報を編集します。</p>

                    <div class="modal-buttons">
                        <button type="button" onclick="closeEditModal()">
                            キャンセル
                        </button>

                        <button type="button" onclick="submitEditForm()">
                            編集する
                        </button>
                    </div>
                </div>
            </div>

            <!-- 写真確認ポップアップ -->
            <div id="photoModal" class="modal" hidden>
                <div class="modal-content">

                    <button
                        type="button"
                        class="close-button"
                        onclick="closePhotoDialog()">
                        ×
                    </button>

                    <h3 id="modalTitle">写真</h3>

                    <p id="restaurant-photo-modal-status" data-restaurant-photo-status role="status" class="photo-requirements mt-2 text-sm text-stone-600" hidden></p>
                    <p id="restaurant-photo-modal-error" data-restaurant-photo-error role="alert" class="mt-2 text-sm text-red-800" hidden></p>
                    <div class="preview-area">
                        <img
                            id="previewImage"
                            src=""
                            alt="選択した写真">
                    </div>

                    <div class="modal-buttons">
                        <button
                            type="button"
                            onclick="reselectPhoto()">
                            再選択
                        </button>

                        <button
                            type="button"
                            onclick="confirmPhoto()">
                            登録
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- 編集・キャンセル・削除ボタン -->
        <div class="form-actions">

            <!-- 左側：キャンセル -->
            <div class="form-actions-left">
                <a href="{{ route('home') }}">
                    キャンセル
                </a>
            </div>

            <!-- 右側：編集・削除 -->
            <div class="form-actions-right">

                <button type="button" onclick="openEditModal()">
                    編集
                </button>

                <!-- 削除フォーム -->
                <form
                    id="deleteForm"
                    method="POST"
                    action="{{ route('restaurants.destroy', $restaurant) }}">
                    @csrf
                    @method('DELETE')

                    <button
                        type="button"
                        class="delete-button"
                        onclick="openDeleteModal()">
                        削除
                    </button>

                    <!-- 削除確認ポップアップ -->
                    <div id="deleteModal" class="modal" hidden>
                        <div class="modal-content">

                            <button
                                type="button"
                                class="close-button"
                                onclick="closeDeleteModal()">
                                ×
                            </button>

                            <p>この店舗情報を削除します。</p>

                            <div class="modal-buttons">
                                <button type="button" onclick="closeDeleteModal()">
                                    キャンセル
                                </button>

                                <button type="submit">
                                    削除する
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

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
