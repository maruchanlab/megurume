<x-layouts.app title="店舗情報登録">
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
            }
        </style>
    @endpush

    <main class="mx-auto max-w-3xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
            <h1 class="text-2xl font-semibold">店舗情報登録</h1>
            <x-ui.button variant="secondary" :href="route('home')">一覧へ戻る</x-ui.button>
        </div>

        <x-ui.panel class="restaurant-form">

        <form
            id="createForm"
            method="POST"
            action="{{ route('restaurants.store') }}"
            enctype="multipart/form-data"
            class="space-y-6">
            @csrf

            <!-- 店舗名 -->
            <div class="space-y-1.5">
                <label for="name" class="block text-sm font-semibold text-stone-800">
                    店舗名 <span class="text-red-700">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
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
                    value="{{ old('address') }}"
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
                    value="{{ old('phone_number') }}"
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

                <!-- Laravelに送信する値 -->
                <input
                    type="hidden"
                    id="closed_days"
                    name="closed_days"
                    value="{{ old('closed_days') }}">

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
                        value="{{ old('price_min') }}"
                        min="0">

                    <span class="text-stone-600">～</span>

                    <label for="price_max" class="text-sm font-medium text-stone-700">￥</label>
                    <input
                        type="number"
                        id="price_max"
                        aria-label="最高価格"
                        class="block min-h-11 w-full min-w-0 rounded-md border border-stone-400 bg-white px-3 py-2 text-base text-stone-900 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                        name="price_max"
                        value="{{ old('price_max') }}"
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

                <!-- ジャンル選択ボタン -->
                <div>
                    <x-ui.button variant="secondary" onclick="toggleGenreList()">ジャンルを選択</x-ui.button>
                </div>
                <!-- ジャンル一覧 -->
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

                <!-- Laravelに送信する値 -->
                @for ($i = 1; $i <= 5; $i++)
                    <input
                    type="hidden"
                    id="genre_id_{{ $i }}"
                    name="genre_id_{{ $i }}"
                    value="{{ old('genre_id_' . $i) }}">

                    @error('genre_id_' . $i)
                    <p class="text-sm text-red-800" role="alert">{{ $message }}</p>
                    @enderror
                    @endfor

                    <p id="genreError" class="text-sm text-red-800" role="alert"></p>
            </div>

            <!-- 店舗写真 -->
            <div class="space-y-1.5 border-t border-stone-200 pt-5">
                <label class="block text-sm font-semibold text-stone-800">店舗写真</label>

                <div class="rounded-md border border-stone-200 bg-stone-50 p-3 space-y-2">
                    <div id="storeFileList"></div>

                    <x-ui.button variant="secondary" onclick="openPhotoDialog('store')">ファイルを選択</x-ui.button>

                    <!-- 実際に送信する入力欄 -->
                    <input
                        type="file"
                        id="store_image"
                        name="store_image"
                        accept="image/jpeg,image/png,image/webp"
                        hidden>

                    <!-- 写真選択用 -->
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
                    <div id="foodFileList"></div>

                    <x-ui.button variant="secondary" onclick="openPhotoDialog('food')">ファイルを選択</x-ui.button>

                    <!-- 実際に送信する入力欄 -->
                    <input
                        type="file"
                        id="food_images"
                        name="food_images[]"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        hidden>

                    <!-- 写真選択用 -->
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

            <!-- 登録・キャンセルボタン -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-5">
                <x-ui.button variant="secondary" :href="route('home')">キャンセル</x-ui.button>
                <x-ui.button type="submit">登録</x-ui.button>
            </div>

            <!-- 写真確認ポップアップ -->
            <div id="photoModal" class="modal" hidden>
                <div class="modal-content">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 id="modalTitle" class="text-xl font-semibold">写真</h3>
                        <x-ui.button variant="secondary" class="size-11" onclick="closePhotoDialog()" aria-label="写真確認を閉じる">×</x-ui.button>
                    </div>

                    <!-- 写真プレビュー -->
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

        // 確定済みの写真
        let storeFile = null;
        let foodFiles = [];

        // ポップアップ内で選択中の写真
        let pendingStore = null;
        let pendingFood = [];

        let currentType = null;
        let previewUrls = [];
        let photoSelectionSeq = 0;

        // 写真選択画面を開く
        function openPhotoDialog(type) {
            photoSelectionSeq++;
            cancelRestaurantPhotoPreparation();
            showRestaurantPhotoError();
            currentType = type;

            // 料理写真が5枚登録済みなら追加できない
            if (type === 'food' && foodFiles.length >= 5) {
                showRestaurantPhotoError('料理写真は最大5枚までです。');
                return;
            }

            document.getElementById('modalTitle').textContent =
                type === 'store' ? '店舗写真' : '料理写真';

            // 選択中の写真を初期化
            if (type === 'store') {
                pendingStore = storeFile;
            } else {
                pendingFood = null;
            }

            // 写真選択画面を開く
            reselectPhoto();
        }

        // ファイルを選択する
        function reselectPhoto() {
            const picker = currentType === 'store' ?
                storePicker :
                foodPicker;

            // 同じファイルを再選択できるようにする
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

        // 写真プレビューを表示
        function showPreview() {
            clearPreviewUrls();

            const previewImage = document.getElementById('previewImage');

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

                // 最大5枚まで追加
                if (foodFiles.length >= 5) {
                    showRestaurantPhotoError('料理写真は最大5枚までです。');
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

            if (!storeFile) return;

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

        // ポップアップを閉じる（未確定の変更は破棄）
        function closePhotoDialog() {
            closeModal();
        }

        // ポップアップを閉じる共通処理
        function closeModal() {
            photoSelectionSeq++;
            cancelRestaurantPhotoPreparation();
            showRestaurantPhotoError();
            document.getElementById('photoModal').hidden = true;

            clearPreviewUrls();

            document.getElementById('previewImage').src = '';
            const foodPreview = document.getElementById('foodPreview');
            if (foodPreview) {
                foodPreview.innerHTML = '';
            }

            pendingStore = null;
            pendingFood = [];
            currentType = null;
        }

        // プレビュー画像のURLを解放
        function clearPreviewUrls() {
            previewUrls.forEach(url => {
                URL.revokeObjectURL(url);
            });

            previewUrls = [];
        }

        // 最初の表示
        renderStoreFile();
        renderFoodFiles();

        // 選択中のジャンル
        let selectedGenreIds = [];

        // ジャンル一覧の開閉
        function toggleGenreList() {
            document.getElementById('genreList')
                .classList.toggle('open');
        }

        // ジャンルの選択・解除
        function toggleGenre(button) {
            const id = button.dataset.id;

            if (selectedGenreIds.includes(id)) {
                // 選択解除
                selectedGenreIds = selectedGenreIds.filter(
                    genreId => genreId !== id
                );

                button.classList.remove('selected');

            } else {
                // 最大5つまで
                if (selectedGenreIds.length >= 5) {
                    alert('ジャンルは最大5つまで選択できます。');
                    return;
                }

                selectedGenreIds.push(id);
                button.classList.add('selected');
            }

            updateSelectedGenres();
        }

        // 選択内容を送信欄に反映
        function updateSelectedGenres() {

            // Laravelに送信する値
            for (let i = 1; i <= 5; i++) {
                document.getElementById(
                    `genre_id_${i}`
                ).value = selectedGenreIds[i - 1] || '';
            }

            document.getElementById('genreError').textContent = '';
        }

        // 前回入力したジャンルを復元
        function initializeGenres() {
            for (let i = 1; i <= 5; i++) {
                const id = document.getElementById(`genre_id_${i}`).value;

                if (id && !selectedGenreIds.includes(id)) {
                    selectedGenreIds.push(id);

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

        // ジャンル未選択での送信を防ぐ
        document.getElementById('createForm').addEventListener('submit', function(event) {
            if (selectedGenreIds.length === 0) {
                event.preventDefault();
                document.getElementById('genreError').textContent =
                    'ジャンルを1つ以上選択してください。';
            }
        });

        // 選択中の店休日
        let selectedClosedDays = [];

        // 店休日の選択・解除
        function toggleClosedDay(button) {
            const day = button.dataset.day;

            if (selectedClosedDays.includes(day)) {
                // 選択解除
                selectedClosedDays = selectedClosedDays.filter(
                    selectedDay => selectedDay !== day
                );

                button.classList.remove('selected');

            } else {
                // 選択
                selectedClosedDays.push(day);
                button.classList.add('selected');
            }

            updateClosedDays();
        }

        // 選択内容を送信欄に反映
        function updateClosedDays() {
            document.getElementById('closed_days').value =
                selectedClosedDays.join('、');
        }

        // 前回入力した店休日を復元
        function initializeClosedDays() {
            const oldValue = document.getElementById('closed_days').value;

            if (oldValue) {
                selectedClosedDays = oldValue.split('、');
            }

            document.querySelectorAll('.closed-day-button').forEach(button => {
                if (selectedClosedDays.includes(button.dataset.day)) {
                    button.classList.add('selected');
                }
            });
        }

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
